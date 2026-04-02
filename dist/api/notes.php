<?php
/**
 * API Note di Udienza - Gestione note.
 * Endpoint: api/notes.php?action=...
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/crypto.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/qrcode.php';

// Pulisci note scadute ad ogni richiesta
cleanupExpired();

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {

    case 'access':
        if ($method !== 'POST') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleAccess();
        break;

    case 'save':
        if ($method !== 'POST') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleSave();
        break;

    case 'close':
        if ($method !== 'POST') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleClose();
        break;

    case 'duplicate':
        if ($method !== 'POST') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleDuplicate();
        break;

    case 'merge':
        if ($method !== 'POST') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleMerge();
        break;

    case 'history':
        if ($method !== 'GET') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleHistory();
        break;

    case 'restore':
        if ($method !== 'POST') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleRestore();
        break;

    case 'qr':
        if ($method !== 'GET') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleQR();
        break;

    case 'stats':
        handleStats();
        break;

    default:
        jsonResponse(['error' => 'Azione non valida'], 400);
}

// ============================================================
// Handler functions
// ============================================================

function handleAccess(): void {
    $input = getJsonInput();
    $code = isset($input['code']) ? trim($input['code']) : '';

    if ($code === '') {
        $code = generateCode();
    }

    if (mb_strlen($code) > 20) {
        jsonResponse(['error' => 'Il codice non può superare i 20 caratteri.'], 400);
    }

    $db = getDb();
    $codeHash = hashCode($code);

    $stmt = $db->prepare('SELECT * FROM notes WHERE code_hash = ?');
    $stmt->execute([$codeHash]);
    $note = $stmt->fetch();

    if ($note) {
        $content = decryptContent($note['encrypted_content'], $code);
        $html = decryptContent($note['encrypted_html'], $code);
        jsonResponse([
            'exists' => true,
            'code' => $code,
            'content' => $content,
            'html' => $html,
            'editorType' => $note['editor_type'],
            'isClosed' => (bool)$note['is_closed'],
            'createdAt' => $note['created_at'],
            'updatedAt' => $note['updated_at'],
            'expiresAt' => $note['expires_at'],
            'fixedExpiry' => !empty($note['fixed_expiry']),
        ]);
    }

    // Crea nuova nota
    $nowStr = now();
    $expStr = expiresAt();

    $stmt = $db->prepare('INSERT INTO notes (code_hash, encrypted_content, encrypted_html, editor_type, created_at, updated_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$codeHash, '', '', 'basic', $nowStr, $nowStr, $expStr]);

    jsonResponse([
        'exists' => false,
        'code' => $code,
        'content' => '',
        'html' => '',
        'editorType' => 'basic',
        'isClosed' => false,
        'createdAt' => $nowStr,
        'updatedAt' => $nowStr,
        'expiresAt' => $expStr,
        'fixedExpiry' => false,
    ]);
}

function handleSave(): void {
    $input = getJsonInput();
    $code = $input['code'] ?? '';
    $content = $input['content'] ?? '';
    $html = $input['html'] ?? '';
    $editorType = $input['editorType'] ?? 'basic';

    if (empty($code)) {
        jsonResponse(['error' => 'Codice nota mancante.'], 400);
    }

    $db = getDb();
    $codeHash = hashCode($code);

    $stmt = $db->prepare('SELECT * FROM notes WHERE code_hash = ?');
    $stmt->execute([$codeHash]);
    $note = $stmt->fetch();

    if (!$note) {
        jsonResponse(['error' => 'Nota non trovata.'], 404);
    }

    if ($note['is_closed']) {
        jsonResponse(['error' => 'La nota è chiusa e non può essere modificata.'], 403);
    }

    // Salva versione corrente nella cronologia
    $stmt = $db->prepare('INSERT INTO note_history (note_id, encrypted_content, encrypted_html, saved_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([$note['id'], $note['encrypted_content'], $note['encrypted_html'], now()]);

    // Controlla comando #set per estensione a 8 giorni
    $fixedExpiry = $note['fixed_expiry'];
    if (strpos($content, '#set') !== false) {
        $expiresAt = expiresAtDays(NOTE_EXTENDED_DAYS);
        $fixedExpiry = $expiresAt;
    } elseif (!empty($note['fixed_expiry'])) {
        $expiresAt = $note['expires_at'];
    } else {
        $expiresAt = expiresAt();
    }

    // Processa embedding #+codicenota#
    $processedContent = $content;
    $processedHtml = $html;

    if (preg_match_all('/#\+([^#]+)#/', $content, $matches)) {
        foreach ($matches[1] as $i => $embedCode) {
            $embedHash = hashCode($embedCode);
            $stmtE = $db->prepare('SELECT * FROM notes WHERE code_hash = ?');
            $stmtE->execute([$embedHash]);
            $embedNote = $stmtE->fetch();
            if ($embedNote) {
                $embedContent = decryptContent($embedNote['encrypted_content'], $embedCode);
                $embedHtml = decryptContent($embedNote['encrypted_html'], $embedCode);
                $processedContent = str_replace($matches[0][$i], $embedContent, $processedContent);
                $processedHtml = str_replace($matches[0][$i], $embedHtml ?: $embedContent, $processedHtml);
            }
        }
    }

    $encContent = encryptContent($processedContent, $code);
    $encHtml = encryptContent($processedHtml, $code);
    $nowStr = now();

    $stmt = $db->prepare('UPDATE notes SET encrypted_content = ?, encrypted_html = ?, editor_type = ?, updated_at = ?, expires_at = ?, fixed_expiry = ? WHERE code_hash = ?');
    $stmt->execute([$encContent, $encHtml, $editorType, $nowStr, $expiresAt, $fixedExpiry, $codeHash]);

    jsonResponse([
        'success' => true,
        'content' => $processedContent,
        'html' => $processedHtml,
        'updatedAt' => $nowStr,
        'expiresAt' => $expiresAt,
        'fixedExpiry' => !empty($fixedExpiry),
    ]);
}

function handleClose(): void {
    $input = getJsonInput();
    $code = $input['code'] ?? '';

    if (empty($code)) jsonResponse(['error' => 'Codice nota mancante.'], 400);

    $db = getDb();
    $codeHash = hashCode($code);

    $stmt = $db->prepare('SELECT id FROM notes WHERE code_hash = ?');
    $stmt->execute([$codeHash]);
    if (!$stmt->fetch()) jsonResponse(['error' => 'Nota non trovata.'], 404);

    $expiresAt = expiresAt();
    $stmt = $db->prepare('UPDATE notes SET is_closed = 1, expires_at = ?, fixed_expiry = NULL WHERE code_hash = ?');
    $stmt->execute([$expiresAt, $codeHash]);

    jsonResponse(['success' => true, 'expiresAt' => $expiresAt]);
}

function handleDuplicate(): void {
    $input = getJsonInput();
    $code = $input['code'] ?? '';

    if (empty($code)) jsonResponse(['error' => 'Codice nota mancante.'], 400);

    $db = getDb();
    $codeHash = hashCode($code);

    $stmt = $db->prepare('SELECT * FROM notes WHERE code_hash = ?');
    $stmt->execute([$codeHash]);
    $note = $stmt->fetch();
    if (!$note) jsonResponse(['error' => 'Nota non trovata.'], 404);

    $content = decryptContent($note['encrypted_content'], $code);
    $html = decryptContent($note['encrypted_html'], $code);

    $newCode = generateCode();
    $newHash = hashCode($newCode);
    $nowStr = now();
    $expStr = expiresAt();

    $encContent = encryptContent($content, $newCode);
    $encHtml = encryptContent($html, $newCode);

    $stmt = $db->prepare('INSERT INTO notes (code_hash, encrypted_content, encrypted_html, editor_type, created_at, updated_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$newHash, $encContent, $encHtml, $note['editor_type'], $nowStr, $nowStr, $expStr]);

    jsonResponse(['success' => true, 'newCode' => $newCode, 'content' => $content, 'html' => $html]);
}

function handleMerge(): void {
    $input = getJsonInput();
    $codes = $input['codes'] ?? [];

    if (!is_array($codes) || count($codes) < 2) {
        jsonResponse(['error' => 'Servono almeno due codici per la fusione.'], 400);
    }

    $db = getDb();
    $mergedContent = '';
    $mergedHtml = '';

    foreach ($codes as $c) {
        $c = trim($c);
        if ($c === '') continue;
        $stmt = $db->prepare('SELECT * FROM notes WHERE code_hash = ?');
        $stmt->execute([hashCode($c)]);
        $note = $stmt->fetch();
        if ($note) {
            $content = decryptContent($note['encrypted_content'], $c);
            $html = decryptContent($note['encrypted_html'], $c);
            if ($mergedContent !== '') $mergedContent .= "\n\n---\n\n";
            $mergedContent .= $content;
            if ($mergedHtml !== '') $mergedHtml .= '<hr>';
            $mergedHtml .= $html ?: $content;
        }
    }

    $newCode = generateCode();
    $newHash = hashCode($newCode);
    $nowStr = now();
    $expStr = expiresAt();

    $encContent = encryptContent($mergedContent, $newCode);
    $encHtml = encryptContent($mergedHtml, $newCode);

    $stmt = $db->prepare('INSERT INTO notes (code_hash, encrypted_content, encrypted_html, editor_type, created_at, updated_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$newHash, $encContent, $encHtml, 'advanced', $nowStr, $nowStr, $expStr]);

    jsonResponse(['success' => true, 'newCode' => $newCode, 'content' => $mergedContent, 'html' => $mergedHtml]);
}

function handleHistory(): void {
    $code = $_GET['code'] ?? '';
    if (empty($code)) jsonResponse(['error' => 'Codice mancante.'], 400);

    $db = getDb();
    $codeHash = hashCode($code);

    $stmt = $db->prepare('SELECT id FROM notes WHERE code_hash = ?');
    $stmt->execute([$codeHash]);
    $note = $stmt->fetch();
    if (!$note) jsonResponse(['error' => 'Nota non trovata.'], 404);

    $stmt = $db->prepare('SELECT * FROM note_history WHERE note_id = ? ORDER BY saved_at DESC LIMIT 50');
    $stmt->execute([$note['id']]);
    $history = $stmt->fetchAll();

    $result = [];
    foreach ($history as $h) {
        $result[] = [
            'id' => (int)$h['id'],
            'content' => decryptContent($h['encrypted_content'], $code),
            'html' => decryptContent($h['encrypted_html'], $code),
            'savedAt' => $h['saved_at'],
        ];
    }

    jsonResponse(['history' => $result]);
}

function handleRestore(): void {
    $input = getJsonInput();
    $code = $input['code'] ?? '';
    $historyId = $input['historyId'] ?? 0;

    if (empty($code)) jsonResponse(['error' => 'Codice mancante.'], 400);

    $db = getDb();
    $codeHash = hashCode($code);

    $stmt = $db->prepare('SELECT * FROM notes WHERE code_hash = ?');
    $stmt->execute([$codeHash]);
    $note = $stmt->fetch();
    if (!$note) jsonResponse(['error' => 'Nota non trovata.'], 404);
    if ($note['is_closed']) jsonResponse(['error' => 'La nota è chiusa.'], 403);

    $stmt = $db->prepare('SELECT * FROM note_history WHERE id = ? AND note_id = ?');
    $stmt->execute([$historyId, $note['id']]);
    $entry = $stmt->fetch();
    if (!$entry) jsonResponse(['error' => 'Versione non trovata.'], 404);

    // Salva corrente nella cronologia
    $stmt = $db->prepare('INSERT INTO note_history (note_id, encrypted_content, encrypted_html, saved_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([$note['id'], $note['encrypted_content'], $note['encrypted_html'], now()]);

    $nowStr = now();
    $expiresAt = $note['fixed_expiry'] ?: expiresAt();

    $stmt = $db->prepare('UPDATE notes SET encrypted_content = ?, encrypted_html = ?, updated_at = ?, expires_at = ? WHERE code_hash = ?');
    $stmt->execute([$entry['encrypted_content'], $entry['encrypted_html'], $nowStr, $expiresAt, $codeHash]);

    jsonResponse([
        'success' => true,
        'content' => decryptContent($entry['encrypted_content'], $code),
        'html' => decryptContent($entry['encrypted_html'], $code),
    ]);
}

function handleQR(): void {
    $code = $_GET['code'] ?? '';
    if (empty($code)) jsonResponse(['error' => 'Codice mancante.'], 400);

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $basePath = dirname(dirname($_SERVER['SCRIPT_NAME']));
    $basePath = rtrim($basePath, '/');
    $url = "{$protocol}://{$host}{$basePath}/nota.php?code=" . urlencode($code);

    // Genera QR code lato server come PNG base64
    $qrDataUri = generateQRCode($url, 250);

    jsonResponse(['qr' => $qrDataUri, 'url' => $url, 'type' => 'base64']);
}

function handleStats(): void {
    $db = getDb();
    $active = $db->query('SELECT COUNT(*) as c FROM notes WHERE is_closed = 0')->fetch();
    $total = $db->query('SELECT COUNT(*) as c FROM notes')->fetch();
    jsonResponse(['activeNotes' => (int)$active['c'], 'totalNotes' => (int)$total['c']]);
}
