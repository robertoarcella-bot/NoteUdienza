<?php
/**
 * API Chat - Messaggi per nota.
 * Endpoint: api/chat.php?action=...
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/crypto.php';
require_once __DIR__ . '/../includes/helpers.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {

    case 'list':
        if ($method !== 'GET') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleList();
        break;

    case 'send':
        if ($method !== 'POST') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleSend();
        break;

    default:
        jsonResponse(['error' => 'Azione non valida'], 400);
}

function handleList(): void {
    $code = $_GET['code'] ?? '';
    if (empty($code)) jsonResponse(['error' => 'Codice mancante.'], 400);

    $db = getDb();
    $codeHash = hashCode($code);

    $stmt = $db->prepare('SELECT id FROM notes WHERE code_hash = ?');
    $stmt->execute([$codeHash]);
    $note = $stmt->fetch();
    if (!$note) jsonResponse(['error' => 'Nota non trovata.'], 404);

    $stmt = $db->prepare('SELECT * FROM chat_messages WHERE note_id = ? ORDER BY sent_at ASC');
    $stmt->execute([$note['id']]);
    $messages = $stmt->fetchAll();

    $result = [];
    foreach ($messages as $m) {
        $result[] = [
            'id' => (int)$m['id'],
            'author' => decryptContent($m['encrypted_author'], $code),
            'message' => decryptContent($m['encrypted_message'], $code),
            'sentAt' => $m['sent_at'],
        ];
    }

    jsonResponse(['messages' => $result]);
}

function handleSend(): void {
    $input = getJsonInput();
    $code = $input['code'] ?? '';
    $author = $input['author'] ?? 'Anonimo';
    $message = $input['message'] ?? '';

    if (empty($code) || empty($message)) {
        jsonResponse(['error' => 'Parametri mancanti.'], 400);
    }

    $db = getDb();
    $codeHash = hashCode($code);

    $stmt = $db->prepare('SELECT id FROM notes WHERE code_hash = ?');
    $stmt->execute([$codeHash]);
    $note = $stmt->fetch();
    if (!$note) jsonResponse(['error' => 'Nota non trovata.'], 404);

    $encAuthor = encryptContent($author, $code);
    $encMessage = encryptContent($message, $code);

    $stmt = $db->prepare('INSERT INTO chat_messages (note_id, encrypted_author, encrypted_message, sent_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([$note['id'], $encAuthor, $encMessage, now()]);

    jsonResponse(['success' => true]);
}
