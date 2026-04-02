<?php
/**
 * Upgrade v1.1 - Aggiunge supporto editing collaborativo.
 * Esegui una sola volta, poi ELIMINA questo file.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$messages = [];

try {
    $db = getDb();

    // 1. Aggiungi campo version alla tabella notes
    try {
        $db->exec("ALTER TABLE notes ADD COLUMN version INT NOT NULL DEFAULT 1 AFTER editor_type");
        $messages[] = ['success', 'Campo "version" aggiunto alla tabella notes.'];
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            $messages[] = ['info', 'Campo "version" gia\' presente.'];
        } else {
            throw $e;
        }
    }

    // 2. Crea tabella note_presence
    $db->exec("
        CREATE TABLE IF NOT EXISTS note_presence (
            id INT AUTO_INCREMENT PRIMARY KEY,
            note_hash VARCHAR(64) NOT NULL,
            session_id VARCHAR(64) NOT NULL,
            user_label VARCHAR(100) NOT NULL DEFAULT 'Anonimo',
            last_seen DATETIME NOT NULL,
            UNIQUE KEY uk_presence (note_hash, session_id),
            INDEX idx_presence_hash (note_hash),
            INDEX idx_presence_seen (last_seen)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $messages[] = ['success', 'Tabella "note_presence" creata.'];

    // 3. Evento pulizia presenza (rimuovi sessioni inattive da piu' di 30 secondi)
    $db->exec("DROP EVENT IF EXISTS cleanup_stale_presence");
    $db->exec("
        CREATE EVENT IF NOT EXISTS cleanup_stale_presence
        ON SCHEDULE EVERY 30 SECOND
        DO DELETE FROM note_presence WHERE last_seen < DATE_SUB(NOW(), INTERVAL 30 SECOND)
    ");
    $messages[] = ['success', 'Evento pulizia presenza creato.'];

    $messages[] = ['success', 'UPGRADE COMPLETATO! Elimina questo file (upgrade_v1.1.php) per sicurezza.'];

} catch (Exception $e) {
    $messages[] = ['error', 'Errore: ' . $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Upgrade v1.1 - Note di Udienza</title>
  <style>
    body { font-family: 'Inter', sans-serif; max-width: 700px; margin: 2rem auto; padding: 1rem; background: #f1f5f9; }
    h1 { color: #1e3a5f; margin-bottom: 1rem; }
    .msg { padding: 0.8rem 1rem; margin: 0.5rem 0; border-radius: 6px; font-size: 0.9rem; }
    .success { background: #dcfce7; color: #166534; border-left: 4px solid #16a34a; }
    .error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
    .info { background: #dbeafe; color: #1e40af; border-left: 4px solid #2563eb; }
  </style>
</head>
<body>
  <h1>Upgrade v1.1 &mdash; Editing Collaborativo</h1>
  <?php foreach ($messages as [$type, $text]): ?>
    <div class="msg <?= $type ?>"><?= htmlspecialchars($text) ?></div>
  <?php endforeach; ?>
</body>
</html>
