<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Formule Ricorrenti - Note di Udienza</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      background: #f1f5f9; color: #1e293b; line-height: 1.6;
      -webkit-font-smoothing: antialiased;
    }

    /* HEADER */
    .header { background: #1e3a5f; position: sticky; top: 0; z-index: 100; box-shadow: 0 1px 8px rgba(0,0,0,0.2); }
    .header-inner {
      max-width: 1100px; margin: 0 auto; display: flex; align-items: center;
      justify-content: space-between; padding: 0 24px; height: 54px;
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

    /* CONTAINER */
    .wrap { max-width: 900px; margin: 0 auto; padding: 28px 24px; }

    /* CARD */
    .card {
      background: #fff; border-radius: 10px; padding: 24px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;
    }
    .card h3 {
      font-size: 1.05rem; font-weight: 700; color: #1e3a5f;
      margin-bottom: 0; padding-bottom: 0;
    }

    /* BUTTONS */
    .btn {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 8px 16px; border: none; border-radius: 7px; font-size: 0.85rem;
      font-family: inherit; font-weight: 600; cursor: pointer; transition: all 0.15s;
      white-space: nowrap;
    }
    .btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,0.12); }
    .btn-pri { background: #1e3a5f; color: #fff; }
    .btn-pri:hover { background: #163050; }
    .btn-save { background: #16a34a; color: #fff; }
    .btn-save:hover { background: #15803d; }
    .btn-out { background: #fff; border: 1px solid #e2e8f0; color: #475569; }
    .btn-out:hover { border-color: #94a3b8; }
    .btn-danger { background: #dc2626; color: #fff; }
    .btn-sm { padding: 5px 10px; font-size: 0.78rem; border-radius: 6px; }
    .btn-group { display: flex; gap: 6px; }

    /* FORM */
    .form-group { margin-bottom: 12px; }
    .form-group label { display: block; margin-bottom: 4px; font-weight: 600; font-size: 0.88rem; color: #334155; }
    .form-control {
      display: block; width: 100%; padding: 10px 12px;
      border: 2px solid #e2e8f0; border-radius: 8px; font-size: 0.92rem;
      font-family: inherit; color: #1e293b;
    }
    .form-control:focus { outline: none; border-color: #2d5f8a; box-shadow: 0 0 0 3px rgba(45,95,138,0.1); }
    textarea.form-control { resize: vertical; min-height: 100px; }

    /* EDIT FORM */
    .edit-form {
      display: none; background: #f8fafc; border: 2px solid #2d5f8a;
      border-radius: 10px; padding: 20px; margin-bottom: 20px;
    }
    .edit-form h4 { font-size: 0.95rem; color: #1e3a5f; margin-bottom: 12px; }

    /* FORMULA ITEM */
    .formula-entry {
      padding: 12px 16px; background: #fff; border-radius: 8px;
      margin-bottom: 8px; border: 1px solid #e2e8f0;
      display: flex; justify-content: space-between; align-items: flex-start; gap: 16px;
    }
    .formula-entry:hover { border-color: #cbd5e1; }
    .formula-entry strong { font-size: 0.92rem; color: #1e293b; display: block; margin-bottom: 2px; }
    .formula-entry p { color: #64748b; font-size: 0.85rem; margin: 0; line-height: 1.5; }
    .cat-header {
      margin: 20px 0 8px; font-size: 0.92rem; font-weight: 700; color: #1e3a5f;
      padding-bottom: 6px; border-bottom: 2px solid #e2e8f0;
    }
    .cat-header span { font-weight: 400; color: #94a3b8; font-size: 0.78rem; }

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

    @media (max-width: 768px) {
      .header-inner { height: auto; padding: 10px 16px; flex-wrap: wrap; }
      .header-nav { display: none; width: 100%; flex-direction: column; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: 6px; }
      .header-nav.open { display: flex; }
      .nav-toggle { display: block; }
      .wrap { padding: 16px; }
      .formula-entry { flex-direction: column; gap: 8px; }
    }
  </style>
</head>
<body>

<header class="header">
  <div class="header-inner">
    <a href="index.php" class="header-brand">Note di Udienza <small>v1.0</small></a>
    <nav class="header-nav" id="main-nav">
      <a href="index.php">Home</a>
      <a href="formule.php" class="active">Formule</a>
    </nav>
    <button class="nav-toggle" onclick="document.getElementById('main-nav').classList.toggle('open')">&#9776;</button>
  </div>
</header>

<div class="wrap">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
      <h3>Formule Ricorrenti</h3>
      <button class="btn btn-pri" onclick="showAddForm()">+ Nuova Formula</button>
    </div>
    <p style="color:#64748b;margin-bottom:20px;font-size:0.88rem;">
      Le formule possono essere inserite nel testo della nota durante la redazione.
    </p>

    <div class="edit-form" id="formula-form">
      <h4 id="form-title">Nuova Formula</h4>
      <input type="hidden" id="edit-id">
      <div class="form-group">
        <label>Nome</label>
        <input type="text" id="formula-name" class="form-control" placeholder="Nome della formula">
      </div>
      <div class="form-group">
        <label>Categoria</label>
        <input type="text" id="formula-category" class="form-control" placeholder="es. Udienza, Fallimentare, CTU..." value="Generale">
      </div>
      <div class="form-group">
        <label>Contenuto</label>
        <textarea id="formula-content" class="form-control" rows="5" placeholder="Testo della formula..."></textarea>
      </div>
      <div class="btn-group">
        <button class="btn btn-save" onclick="saveFormula()">Salva</button>
        <button class="btn btn-out" onclick="hideAddForm()">Annulla</button>
      </div>
    </div>

    <div id="formulas-container">
      <p style="color:#94a3b8;">Caricamento...</p>
    </div>
  </div>
</div>

<footer class="footer">
  <p>Privacy by design &mdash; Crittografia AES-256-GCM</p>
  <small>Note di Udienza v1.0 &mdash; Studio Legale Arcella</small>
</footer>

<div class="toast" id="toast"></div>

<script src="js/app.js"></script>
<script>
  var allFormulas = [];

  async function loadFormulas() {
    try {
      var data = await apiCall('api/formulas.php?action=list');
      allFormulas = data.formulas || [];
      renderFormulas();
    } catch(e) {
      document.getElementById('formulas-container').innerHTML = '<p style="color:#dc2626;">Errore caricamento.</p>';
    }
  }

  function renderFormulas() {
    var c = document.getElementById('formulas-container');
    if (allFormulas.length === 0) {
      c.innerHTML = '<p style="color:#94a3b8;text-align:center;padding:32px;">Nessuna formula. Crea la prima!</p>'; return;
    }
    var grouped = {};
    allFormulas.forEach(function(f) { if (!grouped[f.category]) grouped[f.category] = []; grouped[f.category].push(f); });
    var html = '';
    for (var cat in grouped) {
      html += '<div class="cat-header">' + esc(cat) + ' <span>(' + grouped[cat].length + ')</span></div>';
      grouped[cat].forEach(function(f) {
        html += '<div class="formula-entry"><div style="flex:1;min-width:0;"><strong>' + esc(f.name) + '</strong><p>' + esc(f.content).substring(0, 200) + (f.content.length > 200 ? '...' : '') + '</p></div><div class="btn-group" style="flex-shrink:0;"><button class="btn btn-out btn-sm" onclick="editFormula(' + f.id + ')">Modifica</button><button class="btn btn-danger btn-sm" onclick="deleteFormula(' + f.id + ')">Elimina</button></div></div>';
      });
    }
    c.innerHTML = html;
  }

  function showAddForm() {
    document.getElementById('formula-form').style.display = 'block';
    document.getElementById('form-title').textContent = 'Nuova Formula';
    document.getElementById('edit-id').value = '';
    document.getElementById('formula-name').value = '';
    document.getElementById('formula-category').value = 'Generale';
    document.getElementById('formula-content').value = '';
    document.getElementById('formula-name').focus();
  }

  function hideAddForm() { document.getElementById('formula-form').style.display = 'none'; }

  function editFormula(id) {
    var f = allFormulas.find(function(x) { return x.id === id; });
    if (!f) return;
    document.getElementById('formula-form').style.display = 'block';
    document.getElementById('form-title').textContent = 'Modifica Formula';
    document.getElementById('edit-id').value = id;
    document.getElementById('formula-name').value = f.name;
    document.getElementById('formula-category').value = f.category;
    document.getElementById('formula-content').value = f.content;
    document.getElementById('formula-name').focus();
    document.getElementById('formula-form').scrollIntoView({ behavior: 'smooth' });
  }

  async function saveFormula() {
    var id = document.getElementById('edit-id').value;
    var name = document.getElementById('formula-name').value.trim();
    var category = document.getElementById('formula-category').value.trim() || 'Generale';
    var content = document.getElementById('formula-content').value.trim();
    if (!name || !content) { showToast('Nome e contenuto obbligatori.', 'error'); return; }
    try {
      if (id) {
        await apiCall('api/formulas.php?action=update', { method: 'POST', body: JSON.stringify({ id: parseInt(id), name: name, category: category, content: content }) });
      } else {
        await apiCall('api/formulas.php?action=create', { method: 'POST', body: JSON.stringify({ name: name, category: category, content: content }) });
      }
      hideAddForm(); showToast('Formula salvata!', 'success'); loadFormulas();
    } catch(e) { showToast('Errore', 'error'); }
  }

  async function deleteFormula(id) {
    if (!confirm('Eliminare questa formula?')) return;
    try {
      await apiCall('api/formulas.php?action=delete', { method: 'POST', body: JSON.stringify({ id: id }) });
      showToast('Eliminata', 'success'); loadFormulas();
    } catch(e) { showToast('Errore', 'error'); }
  }

  function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

  loadFormulas();
</script>

</body>
</html>
