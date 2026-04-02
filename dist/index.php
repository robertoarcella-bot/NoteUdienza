<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Note di Udienza - Studio Legale Arcella</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      background: #f1f5f9;
      color: #1e293b;
      line-height: 1.6;
      -webkit-font-smoothing: antialiased;
    }
    code {
      background: #e2e8f0; padding: 2px 6px; border-radius: 4px;
      font-size: 0.82em; font-family: 'Consolas', monospace; color: #334155;
    }

    /* HEADER */
    .header {
      background: #1e3a5f;
      position: sticky; top: 0; z-index: 100;
      box-shadow: 0 1px 8px rgba(0,0,0,0.2);
    }
    .header-inner {
      max-width: 1100px; margin: 0 auto;
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 24px; height: 54px;
    }
    .header-brand { color: #fff; font-weight: 700; font-size: 1.05rem; text-decoration: none; }
    .header-brand small { font-weight: 300; opacity: 0.45; font-size: 0.7rem; }
    .header-nav { display: flex; gap: 2px; }
    .header-nav a {
      color: rgba(255,255,255,0.7); text-decoration: none;
      padding: 6px 14px; border-radius: 6px; font-size: 0.87rem; font-weight: 500;
    }
    .header-nav a:hover, .header-nav a.active { color: #fff; background: rgba(255,255,255,0.1); }
    .nav-toggle { display: none; background: none; border: none; color: #fff; font-size: 1.4rem; cursor: pointer; }

    /* HERO */
    .hero {
      background: linear-gradient(135deg, #1e3a5f 0%, #2d5f8a 60%, #3b82b8 100%);
      color: #fff; text-align: center; padding: 48px 24px 56px;
    }
    .hero h1 { font-size: 2rem; font-weight: 800; margin-bottom: 10px; }
    .hero-sub { font-size: 1rem; opacity: 0.85; max-width: 520px; margin: 0 auto; line-height: 1.7; }
    .hero-stats {
      display: inline-flex; align-items: center; gap: 32px;
      margin-top: 32px; background: rgba(255,255,255,0.1);
      border-radius: 12px; padding: 16px 40px;
    }
    .hero-stat { text-align: center; }
    .hero-stat-num { display: block; font-size: 1.8rem; font-weight: 800; line-height: 1.1; }
    .hero-stat-lbl { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 1.5px; opacity: 0.6; }
    .hero-divider { width: 1px; height: 36px; background: rgba(255,255,255,0.2); }

    /* CONTAINER */
    .wrap { max-width: 1100px; margin: 0 auto; padding: 28px 24px; }

    /* ACCESS BOX */
    .access-box {
      max-width: 580px; margin: -32px auto 0;
      background: #fff; border-radius: 12px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.12), 0 2px 8px rgba(0,0,0,0.08);
      padding: 32px; position: relative; z-index: 10;
    }
    .access-box h2 { font-size: 1.15rem; font-weight: 700; margin-bottom: 20px; color: #1e3a5f; }
    .access-box label { display: block; font-size: 0.88rem; font-weight: 600; margin-bottom: 8px; color: #334155; }
    .access-box label span { font-weight: 400; color: #94a3b8; font-size: 0.82rem; }
    .access-input {
      display: block; width: 100%; padding: 14px 16px;
      border: 2px solid #e2e8f0; border-radius: 8px;
      font-size: 1rem; font-family: inherit; color: #1e293b;
      margin-bottom: 12px;
    }
    .access-input:focus { outline: none; border-color: #2d5f8a; box-shadow: 0 0 0 3px rgba(45,95,138,0.1); }
    .access-btn {
      display: block; width: 100%; padding: 14px;
      background: #1e3a5f; color: #fff; border: none; border-radius: 8px;
      font-size: 1rem; font-weight: 700; font-family: inherit; cursor: pointer;
    }
    .access-btn:hover { background: #163050; }
    .access-tip {
      margin-top: 12px; font-size: 0.82rem; color: #94a3b8;
      padding-top: 12px; border-top: 1px solid #f1f5f9;
    }

    /* SECTION TITLE */
    .sec-title { text-align: center; margin-bottom: 32px; }
    .sec-title h2 { font-size: 1.4rem; font-weight: 700; color: #1e3a5f; margin-bottom: 4px; }
    .sec-title p { color: #64748b; font-size: 0.92rem; }

    /* STEPS GRID */
    .steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
    .step-card {
      background: #fff; border-radius: 10px; padding: 24px 20px; text-align: center;
      box-shadow: 0 1px 4px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .step-card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,0.1); }
    .step-num {
      width: 42px; height: 42px; border-radius: 50%;
      background: #1e3a5f; color: #fff;
      display: inline-flex; align-items: center; justify-content: center;
      font-weight: 800; font-size: 1.1rem; margin-bottom: 12px;
    }
    .step-card h3 { font-size: 0.95rem; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
    .step-card p { font-size: 0.84rem; color: #64748b; line-height: 1.55; }

    /* TWO COLUMN GRID */
    .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

    /* CARD */
    .card {
      background: #fff; border-radius: 10px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.06); padding: 24px; border: 1px solid #e2e8f0;
    }
    .card h3 {
      font-size: 1.05rem; font-weight: 700; color: #1e3a5f;
      margin-bottom: 12px; padding-bottom: 8px; border-bottom: 2px solid #f1f5f9;
    }
    .card p { color: #475569; font-size: 0.88rem; margin-bottom: 6px; line-height: 1.65; }
    .card strong { color: #1e293b; }

    /* LIST */
    .feat-list { list-style: none; padding: 0; }
    .feat-list li {
      padding: 5px 0 5px 12px; font-size: 0.88rem; color: #475569;
      border-left: 3px solid #e2e8f0; margin-bottom: 4px;
    }
    .feat-list li:hover { border-left-color: #2d5f8a; }

    /* FAQ */
    .faq { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
    .faq strong { display: block; margin-bottom: 2px; font-size: 0.88rem; }
    .faq p { font-size: 0.85rem; margin-bottom: 0; }

    /* FOOTER */
    .footer {
      background: #1e3a5f; color: rgba(255,255,255,0.6);
      padding: 20px 24px; text-align: center; font-size: 0.82rem; margin-top: 16px;
    }
    .footer small { display: block; opacity: 0.5; font-size: 0.75rem; margin-top: 4px; }

    /* TOAST */
    .toast {
      position: fixed; bottom: 24px; right: 24px; padding: 10px 20px;
      border-radius: 8px; color: #fff; font-weight: 600; font-size: 0.88rem;
      z-index: 2000; transform: translateY(100px); opacity: 0;
      transition: all 0.3s ease; box-shadow: 0 4px 16px rgba(0,0,0,0.15);
    }
    .toast.show { transform: translateY(0); opacity: 1; }
    .toast-success { background: #16a34a; }
    .toast-error { background: #dc2626; }
    .toast-info { background: #2563eb; }

    /* RESPONSIVE */
    @media (max-width: 968px) { .steps { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 768px) {
      .header-inner { height: auto; padding: 10px 16px; flex-wrap: wrap; }
      .header-nav { display: none; width: 100%; flex-direction: column; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: 6px; }
      .header-nav.open { display: flex; }
      .nav-toggle { display: block; }
      .hero { padding: 32px 16px 40px; }
      .hero h1 { font-size: 1.5rem; }
      .wrap { padding: 20px 16px; }
      .access-box { margin-top: -24px; padding: 24px; }
      .steps { grid-template-columns: 1fr 1fr; }
      .cols { grid-template-columns: 1fr; }
      .faq { grid-template-columns: 1fr; }
    }
    @media (max-width: 480px) {
      .hero h1 { font-size: 1.3rem; }
      .hero-sub { font-size: 0.88rem; }
      .hero-stat-num { font-size: 1.5rem; }
      .steps { grid-template-columns: 1fr; }
      .hero-stats { gap: 16px; padding: 12px 20px; }
    }
  </style>
</head>
<body>

<header class="header">
  <div class="header-inner">
    <a href="index.php" class="header-brand">Note di Udienza <small>v1.0</small></a>
    <nav class="header-nav" id="main-nav">
      <a href="index.php" class="active">Home</a>
      <a href="formule.php">Formule</a>
      <a href="#info">Info</a>
    </nav>
    <button class="nav-toggle" onclick="document.getElementById('main-nav').classList.toggle('open')">&#9776;</button>
  </div>
</header>

<div class="hero">
  <h1>Note di Udienza</h1>
  <p class="hero-sub">Redigi le deduzioni difensive online. Nessuna registrazione, note crittografate, cancellazione automatica dopo 24 ore.</p>
  <div class="hero-stats">
    <div class="hero-stat">
      <span class="hero-stat-num" id="active-notes">&ndash;</span>
      <span class="hero-stat-lbl">Note attive</span>
    </div>
    <div class="hero-divider"></div>
    <div class="hero-stat">
      <span class="hero-stat-num" id="total-notes">&ndash;</span>
      <span class="hero-stat-lbl">Note gestite</span>
    </div>
  </div>
</div>

<div class="wrap">
  <div class="access-box">
    <h2>Accedi o Crea una Nota</h2>
    <form id="access-form">
      <label>Codice nota <span>(max 20 caratteri, case-sensitive)</span></label>
      <input type="text" id="note-code" class="access-input" maxlength="20"
             placeholder="Inserisci il codice o lascia vuoto per generarne uno" autocomplete="off">
      <button type="submit" class="access-btn">Visualizza / Crea</button>
      <p class="access-tip">Per <strong>fondere</strong> piu' note, inserisci i codici separati da virgola.</p>
    </form>
  </div>
</div>

<div class="wrap" id="info">
  <div class="sec-title">
    <h2>Come funziona</h2>
    <p>Privacy by design: nessuna registrazione, nessun indirizzo mail, nessun captcha.</p>
  </div>

  <div class="steps">
    <div class="step-card">
      <div class="step-num">1</div>
      <h3>Crea la nota</h3>
      <p>Scegli un codice o lascia che il sistema ne generi uno automaticamente.</p>
    </div>
    <div class="step-card">
      <div class="step-num">2</div>
      <h3>Condividi il codice</h3>
      <p>Comunica il codice alle controparti o al Giudice per l'accesso.</p>
    </div>
    <div class="step-card">
      <div class="step-num">3</div>
      <h3>Importa nel verbale</h3>
      <p>Il Giudice preleva la verbalizzazione e la incolla nella consolle.</p>
    </div>
    <div class="step-card">
      <div class="step-num">4</div>
      <h3>Auto-cancellazione</h3>
      <p>Dopo 24h la nota viene eliminata. Con <code>#set</code> estendi a 8 giorni.</p>
    </div>
  </div>
</div>

<div class="wrap">
  <div class="cols">
    <div class="card">
      <h3>A cosa serve?</h3>
      <p>L'avvocato redige le deduzioni da smartphone o tablet e comunica il codice al collega per replicare.</p>
      <p>Il Giudice preleva dal browser la verbalizzazione e la incolla nella "consolle magistrato". Senza chiavette USB.</p>
    </div>
    <div class="card">
      <h3>Funzionalita'</h3>
      <ul class="feat-list">
        <li><strong>Editor base e avanzato</strong> con formattazione</li>
        <li><strong>Fusione note</strong> &mdash; codici separati da virgola</li>
        <li><strong>Incorporamento</strong> con <code>#+codicenota#</code></li>
        <li><strong>Chat riservata</strong> per ogni nota</li>
        <li><strong>Cronologia</strong> delle modifiche</li>
        <li><strong>QR Code</strong> per condivisione rapida</li>
        <li><strong>Formule ricorrenti</strong> personalizzabili</li>
        <li><strong>Stampa e download</strong></li>
      </ul>
    </div>
  </div>

  <div class="card" style="margin-top:20px;">
    <h3>Domande frequenti</h3>
    <div class="faq">
      <div>
        <strong>Le note si cancellano?</strong>
        <p>Si', dopo 24 ore. Con <code>#set</code> nel testo estendi a 8 giorni.</p>
      </div>
      <div>
        <strong>Se perdo il codice?</strong>
        <p>Non e' possibile recuperare la nota. Il codice e' la chiave crittografica.</p>
      </div>
      <div>
        <strong>Posso chiudere una nota?</strong>
        <p>Si', impedisce ulteriori modifiche. Puoi duplicarla per riutilizzarla.</p>
      </div>
      <div>
        <strong>E' sicuro?</strong>
        <p>Crittografia AES-256-GCM. Il sistema registra solo l'hash del codice.</p>
      </div>
    </div>
  </div>
</div>

<footer class="footer">
  <p>Privacy by design &mdash; Crittografia AES-256-GCM &mdash; Nessun dato personale</p>
  <small>Note di Udienza v1.0 &mdash; Studio Legale Arcella</small>
</footer>

<div class="toast" id="toast"></div>

<script src="js/app.js"></script>
<script>
  fetch('api/notes.php?action=stats')
    .then(function(r) { return r.json(); })
    .then(function(data) {
      document.getElementById('active-notes').textContent = data.activeNotes;
      document.getElementById('total-notes').textContent = data.totalNotes;
    }).catch(function() {});

  document.getElementById('access-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    var codeInput = document.getElementById('note-code').value.trim();

    if (codeInput.indexOf(',') !== -1) {
      var codes = codeInput.split(',').map(function(c) { return c.trim(); }).filter(function(c) { return c; });
      if (codes.length >= 2) {
        try {
          var res = await fetch('api/notes.php?action=merge', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ codes: codes })
          });
          var data = await res.json();
          if (data.success) {
            showToast('Note fuse! Codice: ' + data.newCode, 'success');
            setTimeout(function() { window.location.href = 'nota.php?code=' + encodeURIComponent(data.newCode); }, 1000);
          } else { showToast(data.error || 'Errore fusione', 'error'); }
        } catch(ex) { showToast('Errore di connessione', 'error'); }
        return;
      }
    }

    try {
      var res = await fetch('api/notes.php?action=access', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ code: codeInput || '' })
      });
      var data = await res.json();
      if (data.error) { showToast(data.error, 'error'); }
      else { window.location.href = 'nota.php?code=' + encodeURIComponent(data.code); }
    } catch(ex) { showToast('Errore di connessione', 'error'); }
  });
</script>

</body>
</html>
