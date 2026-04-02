<?php
/**
 * Script di installazione - Crea le tabelle e inserisce le formule di default.
 * ELIMINARE QUESTO FILE DOPO L'INSTALLAZIONE!
 */

require_once __DIR__ . '/config.php';

$messages = [];

try {
    $dsn = 'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Crea database se non esiste
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . DB_NAME . '`');
    $messages[] = ['success', 'Database "' . DB_NAME . '" pronto.'];

    // Tabella notes
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code_hash VARCHAR(64) NOT NULL UNIQUE,
            encrypted_content LONGTEXT NOT NULL DEFAULT '',
            encrypted_html LONGTEXT NOT NULL DEFAULT '',
            editor_type VARCHAR(20) NOT NULL DEFAULT 'basic',
            is_closed TINYINT(1) NOT NULL DEFAULT 0,
            fixed_expiry DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            expires_at DATETIME NOT NULL,
            INDEX idx_code_hash (code_hash),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $messages[] = ['success', 'Tabella "notes" creata.'];

    // Tabella note_history
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS note_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            note_id INT NOT NULL,
            encrypted_content LONGTEXT NOT NULL DEFAULT '',
            encrypted_html LONGTEXT NOT NULL DEFAULT '',
            saved_at DATETIME NOT NULL,
            FOREIGN KEY (note_id) REFERENCES notes(id) ON DELETE CASCADE,
            INDEX idx_note_id (note_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $messages[] = ['success', 'Tabella "note_history" creata.'];

    // Tabella chat_messages
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS chat_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            note_id INT NOT NULL,
            encrypted_author TEXT NOT NULL DEFAULT '',
            encrypted_message TEXT NOT NULL,
            sent_at DATETIME NOT NULL,
            FOREIGN KEY (note_id) REFERENCES notes(id) ON DELETE CASCADE,
            INDEX idx_chat_note_id (note_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $messages[] = ['success', 'Tabella "chat_messages" creata.'];

    // Tabella formulas
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS formulas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            category VARCHAR(100) NOT NULL DEFAULT 'Generale',
            content TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $messages[] = ['success', 'Tabella "formulas" creata.'];

    // Inserisci formule di default
    $count = $pdo->query('SELECT COUNT(*) FROM formulas')->fetchColumn();
    if ($count == 0) {
        $stmt = $pdo->prepare('INSERT INTO formulas (name, category, content, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())');

        $formulas = [
            ['Precisazione conclusioni', 'Udienza', "Si precisa e conclude come da foglio che si deposita unitamente alla comparsa conclusionale e alla memoria di replica ex art. 190 c.p.c."],
            ['Richiesta termini ex art. 183', 'Udienza', "Si chiede la concessione dei termini di cui all'art. 183, comma 6, c.p.c."],
            ['Richiesta rinvio', 'Udienza', "Si chiede il rinvio della causa per [motivo] alla prima udienza utile."],
            ['Nulla da osservare', 'Udienza', "Nulla da osservare. Si riporta ai propri atti e scritti difensivi."],
            ['Udienza di verifica stato passivo', 'Fallimentare', "Si chiede l'ammissione al passivo del fallimento in epigrafe del credito di € [importo] come da domanda di insinuazione depositata in data [data]."],
            ['Tentativo di conciliazione', 'Udienza', "Le parti, su invito del Giudice, tentano la conciliazione. Il tentativo [riesce/non riesce]. La causa viene rinviata per [motivo] all'udienza del [data]."],
            ['Giuramento CTU', 'CTU', "Il CTU nominato, [nome], presente in aula, presta il giuramento di rito. Gli viene assegnato termine di giorni [numero] per il deposito della relazione peritale. Termine di giorni [numero] per le osservazioni delle parti."],
            ['Discussione orale', 'Udienza', "La causa viene discussa oralmente ex art. 281-sexies c.p.c. Le parti concludono come in atti."],
        ];

        foreach ($formulas as $f) {
            $stmt->execute($f);
        }
        $messages[] = ['success', count($formulas) . ' formule di default inserite.'];
    } else {
        $messages[] = ['info', 'Formule già presenti (' . $count . '), skip.'];
    }

    // Evento per pulizia automatica note scadute (ogni ora)
    $pdo->exec("DROP EVENT IF EXISTS cleanup_expired_notes");
    $pdo->exec("
        CREATE EVENT IF NOT EXISTS cleanup_expired_notes
        ON SCHEDULE EVERY 1 HOUR
        DO DELETE FROM notes WHERE expires_at < NOW()
    ");
    $messages[] = ['success', 'Evento di pulizia automatica creato.'];

    $messages[] = ['success', 'INSTALLAZIONE COMPLETATA! Elimina questo file (install.php) per sicurezza.'];

} catch (PDOException $e) {
    $messages[] = ['error', 'Errore: ' . $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installazione - Note di Udienza</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; max-width: 700px; margin: 2rem auto; padding: 1rem; background: #f5f7fa; }
        h1 { color: #2c5f8a; }
        .msg { padding: 0.8rem 1rem; margin: 0.5rem 0; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .info { background: #d1ecf1; color: #0c5460; border-left: 4px solid #17a2b8; }
        .warning { background: #fff3cd; color: #856404; border-left: 4px solid #ffc107; padding: 1rem; margin-top: 1.5rem; border-radius: 4px; }
        code { background: #e9ecef; padding: 0.15rem 0.4rem; border-radius: 3px; font-size: 0.9rem; }
    </style>
</head>
<body>
    <h1>Installazione Note di Udienza</h1>

    <?php foreach ($messages as [$type, $text]): ?>
        <div class="msg <?= $type ?>"><?= htmlspecialchars($text) ?></div>
    <?php endforeach; ?>

    <div class="warning">
        <strong>Prossimi passi:</strong>
        <ol>
            <li>Modifica <code>config.php</code> con i dati corretti del tuo database Netsons</li>
            <li>Modifica la <code>ENCRYPTION_KEY</code> in <code>config.php</code> con una stringa casuale</li>
            <li><strong>Elimina questo file <code>install.php</code></strong> dal server</li>
            <li>Accedi alla <a href="index.php">homepage</a></li>
        </ol>
    </div>
</body>
</html>
