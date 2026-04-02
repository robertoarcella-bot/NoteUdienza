<?php
require_once 'config.php';
require_once 'includes/db.php';

// --- CONFIGURAZIONE ADMIN ---
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'NoteUdienza2024!');

session_start();

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Login
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if ($_POST['username'] === ADMIN_USER && $_POST['password'] === ADMIN_PASS) {
        $_SESSION['admin_logged'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $loginError = 'Credenziali non valide.';
    }
}

$isLogged = !empty($_SESSION['admin_logged']);

// API actions (solo se loggato)
if ($isLogged && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $db = getDb();
    $action = $_POST['action'];
    $message = '';

    try {
        switch ($action) {
            case 'purge_expired':
                // Le FK con ON DELETE CASCADE eliminano automaticamente history e chat
                $stmt = $db->prepare("DELETE FROM notes WHERE expires_at < NOW()");
                $stmt->execute();
                $message = 'Note scadute eliminate: ' . $stmt->rowCount();
                break;

            case 'purge_all':
                $stmt = $db->prepare("DELETE FROM notes");
                $stmt->execute();
                $message = 'Tutte le note eliminate: ' . $stmt->rowCount();
                break;

            case 'purge_closed':
                $stmt = $db->prepare("DELETE FROM notes WHERE is_closed = 1");
                $stmt->execute();
                $message = 'Note chiuse eliminate: ' . $stmt->rowCount();
                break;

            case 'purge_old':
                $days = max(1, intval($_POST['days'] ?? 7));
                $stmt = $db->prepare("DELETE FROM notes WHERE updated_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
                $stmt->execute([$days]);
                $message = "Note piu' vecchie di $days giorni eliminate: " . $stmt->rowCount();
                break;

            case 'delete_note':
                $hash = trim($_POST['note_hash'] ?? '');
                if ($hash) {
                    $stmt = $db->prepare("DELETE FROM notes WHERE code_hash = ?");
                    $stmt->execute([$hash]);
                    $message = $stmt->rowCount() ? 'Nota eliminata.' : 'Nota non trovata.';
                }
                break;

            case 'reset_stats':
                $db->exec("SET FOREIGN_KEY_CHECKS = 0");
                $db->exec("TRUNCATE TABLE chat_messages");
                $db->exec("TRUNCATE TABLE note_history");
                $db->exec("TRUNCATE TABLE notes");
                try { $db->exec("TRUNCATE TABLE note_presence"); } catch (Exception $e) {}
                $db->exec("SET FOREIGN_KEY_CHECKS = 1");
                $message = 'Database resettato. Contatori azzerati.';
                break;
        }
    } catch (Exception $e) {
        $message = 'Errore: ' . $e->getMessage();
    }

    $_SESSION['admin_message'] = $message;
    header('Location: admin.php');
    exit;
}

// Load stats
$stats = [];
if ($isLogged) {
    $db = getDb();
    $stats['total'] = $db->query("SELECT COUNT(*) FROM notes")->fetchColumn();
    $stats['active'] = $db->query("SELECT COUNT(*) FROM notes WHERE expires_at > NOW() AND is_closed = 0")->fetchColumn();
    $stats['closed'] = $db->query("SELECT COUNT(*) FROM notes WHERE is_closed = 1")->fetchColumn();
    $stats['expired'] = $db->query("SELECT COUNT(*) FROM notes WHERE expires_at < NOW()")->fetchColumn();
    $stats['chats'] = $db->query("SELECT COUNT(*) FROM chat_messages")->fetchColumn();
    $stats['history'] = $db->query("SELECT COUNT(*) FROM note_history")->fetchColumn();
    $stats['formulas'] = $db->query("SELECT COUNT(*) FROM formulas")->fetchColumn();

    $recentNotes = $db->query("SELECT code_hash, created_at, updated_at, expires_at, is_closed,
        CASE WHEN is_closed = 1 THEN 'Chiusa' WHEN expires_at < NOW() THEN 'Scaduta' ELSE 'Attiva' END as stato
        FROM notes ORDER BY updated_at DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
}

$adminMessage = $_SESSION['admin_message'] ?? '';
unset($_SESSION['admin_message']);
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin - Note di Udienza</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      background: #f1f5f9; color: #1e293b; line-height: 1.6;
      -webkit-font-smoothing: antialiased;
    }

    .header {
      background: #1e293b; position: sticky; top: 0; z-index: 100;
      box-shadow: 0 1px 8px rgba(0,0,0,0.2);
    }
    .header-inner {
      max-width: 1000px; margin: 0 auto;
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 24px; height: 54px;
    }
    .header-brand { color: #fff; font-weight: 700; font-size: 1.05rem; text-decoration: none; }
    .header-brand small { font-weight: 400; opacity: 0.5; font-size: 0.8rem; }
    .header-nav { display: flex; gap: 6px; }
    .header-nav a {
      color: rgba(255,255,255,0.7); text-decoration: none; padding: 6px 12px;
      border-radius: 6px; font-size: 0.85rem; font-weight: 500;
    }
    .header-nav a:hover { color: #fff; background: rgba(255,255,255,0.1); }

    .wrap { max-width: 1000px; margin: 0 auto; padding: 24px; }

    .login-box {
      max-width: 380px; margin: 80px auto; background: #fff; border-radius: 12px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.1); padding: 32px;
    }
    .login-box h2 { font-size: 1.2rem; font-weight: 700; color: #1e293b; margin-bottom: 20px; text-align: center; }
    .login-box label { display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 6px; }
    .login-box input[type="text"], .login-box input[type="password"] {
      display: block; width: 100%; padding: 12px 14px; border: 2px solid #e2e8f0;
      border-radius: 8px; font-size: 0.95rem; font-family: inherit; margin-bottom: 14px;
    }
    .login-box input:focus { outline: none; border-color: #1e293b; box-shadow: 0 0 0 3px rgba(30,41,59,0.08); }

    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 5px;
      padding: 10px 18px; border: none; border-radius: 8px; font-size: 0.85rem;
      font-family: inherit; font-weight: 600; cursor: pointer; transition: all 0.15s;
      text-decoration: none; white-space: nowrap;
    }
    .btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,0.12); }
    .btn-dark { background: #1e293b; color: #fff; width: 100%; }
    .btn-dark:hover { background: #0f172a; }
    .btn-red { background: #dc2626; color: #fff; }
    .btn-red:hover { background: #b91c1c; }
    .btn-orange { background: #ea580c; color: #fff; }
    .btn-orange:hover { background: #c2410c; }
    .btn-out { background: #fff; border: 1px solid #e2e8f0; color: #475569; }
    .btn-out:hover { border-color: #94a3b8; }
    .btn-sm { padding: 6px 12px; font-size: 0.78rem; border-radius: 6px; }
    .btn-xs { padding: 4px 8px; font-size: 0.72rem; border-radius: 5px; }

    .error { color: #dc2626; font-size: 0.85rem; margin-bottom: 12px; text-align: center; font-weight: 600; }

    .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 24px; }
    .stat-card {
      background: #fff; border-radius: 10px; padding: 16px 18px;
      border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .stat-card .num { font-size: 1.6rem; font-weight: 800; color: #1e293b; line-height: 1.1; }
    .stat-card .lbl { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; font-weight: 600; }
    .stat-card.hl { background: #1e3a5f; border-color: #1e3a5f; }
    .stat-card.hl .num { color: #fff; }
    .stat-card.hl .lbl { color: rgba(255,255,255,0.5); }

    .section {
      background: #fff; border-radius: 10px; padding: 20px; margin-bottom: 16px;
      border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .section h3 {
      font-size: 0.95rem; font-weight: 700; color: #1e293b; margin-bottom: 14px;
      padding-bottom: 8px; border-bottom: 2px solid #f1f5f9;
    }
    .section p { font-size: 0.85rem; color: #64748b; margin-bottom: 10px; }

    .action-row { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .action-row input[type="number"] {
      padding: 8px 10px; border: 2px solid #e2e8f0; border-radius: 6px;
      font-size: 0.85rem; font-family: inherit; width: 80px;
    }

    .alert {
      padding: 10px 16px; border-radius: 8px; font-size: 0.88rem; font-weight: 600;
      margin-bottom: 16px; animation: fadeIn 0.3s;
    }
    .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
    .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }

    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
    th { text-align: left; padding: 8px 10px; background: #f8fafc; color: #64748b; font-weight: 600; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e2e8f0; }
    td { padding: 8px 10px; border-bottom: 1px solid #f1f5f9; color: #334155; }
    tr:hover td { background: #f8fafc; }
    .hash-cell { font-family: 'Consolas', monospace; font-size: 0.72rem; color: #94a3b8; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .stato-attiva { color: #16a34a; font-weight: 700; }
    .stato-chiusa { color: #dc2626; font-weight: 700; }
    .stato-scaduta { color: #94a3b8; font-weight: 700; }

    .confirm-overlay { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); z-index: 1000; justify-content: center; align-items: center; }
    .confirm-overlay.active { display: flex; }
    .confirm-box {
      background: #fff; border-radius: 12px; padding: 24px; max-width: 400px; width: 92%;
      box-shadow: 0 20px 60px rgba(0,0,0,0.25); text-align: center;
    }
    .confirm-box h4 { font-size: 1rem; margin-bottom: 8px; }
    .confirm-box p { font-size: 0.88rem; color: #64748b; margin-bottom: 16px; }
    .confirm-actions { display: flex; gap: 8px; justify-content: center; }

    @media (max-width: 768px) { .stats-grid { grid-template-columns: 1fr 1fr; } .wrap { padding: 16px; } }
    @media (max-width: 480px) { .stats-grid { grid-template-columns: 1fr; } }
  </style>
</head>
<body>

<?php if (!$isLogged): ?>
<div class="wrap">
  <div class="login-box">
    <h2>Admin - Note di Udienza</h2>
    <?php if ($loginError): ?>
      <div class="error"><?= htmlspecialchars($loginError) ?></div>
    <?php endif; ?>
    <form method="POST">
      <input type="hidden" name="login" value="1">
      <label>Username</label>
      <input type="text" name="username" autocomplete="username" required autofocus>
      <label>Password</label>
      <input type="password" name="password" autocomplete="current-password" required>
      <button type="submit" class="btn btn-dark">Accedi</button>
    </form>
  </div>
</div>

<?php else: ?>
<header class="header">
  <div class="header-inner">
    <a href="admin.php" class="header-brand">Note di Udienza <small>Admin</small></a>
    <nav class="header-nav">
      <a href="index.php">Vai al sito</a>
      <a href="admin.php?logout=1">Esci</a>
    </nav>
  </div>
</header>

<div class="wrap">

  <?php if ($adminMessage): ?>
    <div class="alert <?= strpos($adminMessage, 'Errore') === 0 ? 'alert-error' : 'alert-success' ?>"><?= htmlspecialchars($adminMessage) ?></div>
  <?php endif; ?>

  <div class="stats-grid">
    <div class="stat-card hl"><div class="num"><?= $stats['active'] ?></div><div class="lbl">Note attive</div></div>
    <div class="stat-card"><div class="num"><?= $stats['total'] ?></div><div class="lbl">Note totali</div></div>
    <div class="stat-card"><div class="num"><?= $stats['closed'] ?></div><div class="lbl">Note chiuse</div></div>
    <div class="stat-card"><div class="num"><?= $stats['expired'] ?></div><div class="lbl">Note scadute</div></div>
    <div class="stat-card"><div class="num"><?= $stats['chats'] ?></div><div class="lbl">Messaggi chat</div></div>
    <div class="stat-card"><div class="num"><?= $stats['history'] ?></div><div class="lbl">Versioni cronologia</div></div>
    <div class="stat-card"><div class="num"><?= $stats['formulas'] ?></div><div class="lbl">Formule</div></div>
    <div class="stat-card"><div class="num"><?= $stats['active'] + $stats['closed'] ?></div><div class="lbl">Non scadute</div></div>
  </div>

  <div class="section">
    <h3>Pulizia note</h3>
    <p>Le note associate (cronologia, chat) vengono eliminate automaticamente grazie alle foreign key.</p>
    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 12px;">

      <div style="padding:12px; background:#f8fafc; border-radius:8px;">
        <strong style="font-size:0.85rem;">Note scadute</strong>
        <p style="font-size:0.78rem; color:#94a3b8; margin:4px 0 8px;">Timer esaurito (<?= $stats['expired'] ?>)</p>
        <form method="POST" onsubmit="return confirmAction(this, 'Eliminare tutte le note scadute?')">
          <input type="hidden" name="action" value="purge_expired">
          <button type="submit" class="btn btn-orange btn-sm">Elimina scadute</button>
        </form>
      </div>

      <div style="padding:12px; background:#f8fafc; border-radius:8px;">
        <strong style="font-size:0.85rem;">Note chiuse</strong>
        <p style="font-size:0.78rem; color:#94a3b8; margin:4px 0 8px;">Chiuse manualmente (<?= $stats['closed'] ?>)</p>
        <form method="POST" onsubmit="return confirmAction(this, 'Eliminare tutte le note chiuse?')">
          <input type="hidden" name="action" value="purge_closed">
          <button type="submit" class="btn btn-orange btn-sm">Elimina chiuse</button>
        </form>
      </div>

      <div style="padding:12px; background:#f8fafc; border-radius:8px;">
        <strong style="font-size:0.85rem;">Note vecchie</strong>
        <p style="font-size:0.78rem; color:#94a3b8; margin:4px 0 8px;">Non modificate da X giorni</p>
        <form method="POST" onsubmit="return confirmAction(this, 'Eliminare le note non modificate?')">
          <input type="hidden" name="action" value="purge_old">
          <div class="action-row">
            <span style="font-size:0.82rem;">Piu' vecchie di</span>
            <input type="number" name="days" value="7" min="1" max="365">
            <span style="font-size:0.82rem;">giorni</span>
            <button type="submit" class="btn btn-orange btn-sm">Elimina</button>
          </div>
        </form>
      </div>

      <div style="padding:12px; background:#fef2f2; border-radius:8px; border:1px solid #fecaca;">
        <strong style="font-size:0.85rem; color:#dc2626;">Reset completo</strong>
        <p style="font-size:0.78rem; color:#94a3b8; margin:4px 0 8px;">Elimina TUTTO e azzera contatori</p>
        <form method="POST" onsubmit="return confirmAction(this, 'ATTENZIONE: Eliminare TUTTE le note? Azione IRREVERSIBILE!')">
          <input type="hidden" name="action" value="reset_stats">
          <button type="submit" class="btn btn-red btn-sm">Reset completo</button>
        </form>
      </div>

    </div>
  </div>

  <div class="section">
    <h3>Elimina nota singola</h3>
    <p>Inserisci l'hash dalla tabella qui sotto.</p>
    <form method="POST" onsubmit="return confirmAction(this, 'Eliminare questa nota?')">
      <input type="hidden" name="action" value="delete_note">
      <div class="action-row">
        <input type="text" name="note_hash" placeholder="Hash della nota..." style="flex:1; padding:8px 12px; border:2px solid #e2e8f0; border-radius:6px; font-size:0.85rem; font-family:'Consolas',monospace;">
        <button type="submit" class="btn btn-red btn-sm">Elimina</button>
      </div>
    </form>
  </div>

  <div class="section">
    <h3>Ultime 20 note</h3>
    <p>Le note sono crittografate: il contenuto non e' visibile.</p>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Hash</th><th>Stato</th><th>Creata</th><th>Ultimo salv.</th><th>Scadenza</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentNotes)): ?>
            <tr><td colspan="6" style="text-align:center; color:#94a3b8; padding:24px;">Nessuna nota.</td></tr>
          <?php else: ?>
            <?php foreach ($recentNotes as $note): ?>
            <tr>
              <td class="hash-cell" title="<?= htmlspecialchars($note['code_hash']) ?>"><?= htmlspecialchars(substr($note['code_hash'], 0, 16)) ?>...</td>
              <td><span class="stato-<?= strtolower($note['stato']) ?>"><?= $note['stato'] ?></span></td>
              <td><?= date('d/m/Y H:i', strtotime($note['created_at'])) ?></td>
              <td><?= date('d/m/Y H:i', strtotime($note['updated_at'])) ?></td>
              <td><?= date('d/m/Y H:i', strtotime($note['expires_at'])) ?></td>
              <td>
                <form method="POST" style="display:inline;" onsubmit="return confirmAction(this, 'Eliminare questa nota?')">
                  <input type="hidden" name="action" value="delete_note">
                  <input type="hidden" name="note_hash" value="<?= htmlspecialchars($note['code_hash']) ?>">
                  <button type="submit" class="btn btn-red btn-xs">Elimina</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<div class="confirm-overlay" id="confirm-overlay">
  <div class="confirm-box">
    <h4>Conferma</h4>
    <p id="confirm-text"></p>
    <div class="confirm-actions">
      <button class="btn btn-out btn-sm" onclick="cancelConfirm()">Annulla</button>
      <button class="btn btn-red btn-sm" onclick="proceedConfirm()">Conferma</button>
    </div>
  </div>
</div>

<script>
  var pendingForm = null;
  function confirmAction(form, msg) {
    pendingForm = form;
    document.getElementById('confirm-text').textContent = msg;
    document.getElementById('confirm-overlay').classList.add('active');
    return false;
  }
  function cancelConfirm() { pendingForm = null; document.getElementById('confirm-overlay').classList.remove('active'); }
  function proceedConfirm() {
    document.getElementById('confirm-overlay').classList.remove('active');
    if (pendingForm) { pendingForm.onsubmit = null; pendingForm.submit(); }
  }
  document.getElementById('confirm-overlay').addEventListener('click', function(e) { if (e.target === this) cancelConfirm(); });
</script>

<?php endif; ?>

</body>
</html>
