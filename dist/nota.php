<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nota - Note di Udienza</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      background: #f1f5f9; color: #1e293b; line-height: 1.6;
      -webkit-font-smoothing: antialiased;
    }
    code {
      background: #e2e8f0; padding: 2px 6px; border-radius: 4px;
      font-size: 0.82em; font-family: 'Consolas', monospace; color: #334155;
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
    .wrap { max-width: 1100px; margin: 0 auto; padding: 20px 24px; }

    /* STATUS CARD */
    .status-card {
      background: #fff; border-radius: 10px; padding: 14px 20px; margin-bottom: 12px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;
    }
    .status-row {
      display: flex; align-items: center; gap: 20px; flex-wrap: wrap; font-size: 0.85rem;
    }
    .status-item { display: flex; align-items: center; gap: 6px; }
    .status-item strong { color: #475569; }
    .badge {
      display: inline-block; padding: 2px 10px; border-radius: 99px;
      font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
    }
    .badge-open { background: #dcfce7; color: #166534; }
    .badge-closed { background: #fee2e2; color: #991b1b; }
    .countdown {
      font-family: 'Consolas', monospace; font-size: 0.82rem; color: #dc2626;
      font-weight: 700; background: #fee2e2; padding: 2px 8px; border-radius: 4px;
    }
    .code-display {
      font-family: 'Consolas', monospace; font-weight: 700; font-size: 0.95rem;
      background: #f1f5f9; padding: 2px 8px; border-radius: 4px;
    }

    /* TOOLBAR */
    .toolbar {
      display: flex; gap: 6px; padding: 10px 14px; background: #fff; border-radius: 10px;
      margin-bottom: 12px; flex-wrap: wrap; align-items: center;
      box-shadow: 0 1px 3px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;
    }
    .tb-sep { width: 1px; height: 22px; background: #e2e8f0; margin: 0 4px; }

    /* BUTTONS */
    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 5px;
      padding: 8px 16px; border: none; border-radius: 7px; font-size: 0.85rem;
      font-family: inherit; font-weight: 600; cursor: pointer; transition: all 0.15s;
      text-decoration: none; white-space: nowrap;
    }
    .btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,0.12); }
    .btn:active { transform: translateY(0); }
    .btn-save { background: #16a34a; color: #fff; }
    .btn-save:hover { background: #15803d; }
    .btn-out { background: #fff; border: 1px solid #e2e8f0; color: #475569; }
    .btn-out:hover { border-color: #94a3b8; background: #f8fafc; }
    .btn-warn { background: #ca8a04; color: #fff; }
    .btn-warn:hover { background: #a16207; }
    .btn-pri { background: #1e3a5f; color: #fff; }
    .btn-pri:hover { background: #163050; }
    .btn-danger { background: #dc2626; color: #fff; }
    .btn-sm { padding: 5px 10px; font-size: 0.78rem; border-radius: 6px; }

    /* EDITOR CARD */
    .editor-card {
      background: #fff; border-radius: 10px; padding: 24px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;
    }
    .editor-tabs { display: flex; border-bottom: 2px solid #e2e8f0; margin-bottom: 16px; }
    .editor-tab {
      padding: 8px 18px; cursor: pointer; border: none;
      border-bottom: 3px solid transparent; margin-bottom: -2px;
      font-weight: 600; color: #94a3b8; background: none;
      font-size: 0.88rem; font-family: inherit; transition: 0.15s;
    }
    .editor-tab.active { color: #1e3a5f; border-bottom-color: #1e3a5f; }
    .editor-tab:hover { color: #2d5f8a; }

    #basic-editor {
      width: 100%; min-height: 380px; padding: 16px;
      border: 2px solid #e2e8f0; border-radius: 8px;
      font-family: 'Consolas', 'Courier New', monospace;
      font-size: 0.92rem; line-height: 1.7; resize: vertical; color: #1e293b;
    }
    #basic-editor:focus { outline: none; border-color: #2d5f8a; box-shadow: 0 0 0 3px rgba(45,95,138,0.08); }
    .ql-editor { min-height: 300px; font-size: 0.95rem; line-height: 1.7; }

    /* MODALS */
    .modal-bg {
      display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5);
      z-index: 1000; justify-content: center; align-items: center;
    }
    .modal-bg.active { display: flex; }
    .modal {
      background: #fff; border-radius: 12px; padding: 24px;
      max-width: 500px; width: 92%; max-height: 85vh; overflow-y: auto;
      position: relative; box-shadow: 0 20px 60px rgba(0,0,0,0.25);
      animation: modalIn 0.15s ease;
    }
    @keyframes modalIn { from { opacity: 0; transform: scale(0.96); } to { opacity: 1; transform: scale(1); } }
    .modal-x {
      position: absolute; top: 8px; right: 12px; background: none; border: none;
      font-size: 1.5rem; cursor: pointer; color: #94a3b8; width: 32px; height: 32px;
      border-radius: 50%; display: flex; align-items: center; justify-content: center;
    }
    .modal-x:hover { color: #dc2626; background: #fee2e2; }
    .modal-title {
      font-size: 1.05rem; font-weight: 700; color: #1e3a5f;
      margin-bottom: 16px; padding-bottom: 8px; border-bottom: 2px solid #f1f5f9;
    }

    /* QR */
    .qr-center { text-align: center; padding: 16px 0; }
    .qr-center img { border: 2px solid #e2e8f0; border-radius: 8px; padding: 8px; background: #fff; }
    .qr-link {
      margin-top: 12px; font-size: 0.78rem; word-break: break-all; color: #64748b;
      background: #f8fafc; padding: 8px 10px; border-radius: 6px;
    }
    .qr-actions { text-align: center; margin-top: 12px; display: flex; gap: 8px; justify-content: center; }

    /* HISTORY */
    .hist-list { max-height: 400px; overflow-y: auto; }
    .hist-item {
      padding: 10px; border-bottom: 1px solid #f1f5f9; cursor: pointer;
      border-radius: 4px; transition: background 0.15s;
    }
    .hist-item:hover { background: #f8fafc; }
    .hist-item .date { font-size: 0.78rem; color: #94a3b8; margin-bottom: 3px; }
    .hist-item .preview {
      font-size: 0.85rem; color: #334155; white-space: nowrap;
      overflow: hidden; text-overflow: ellipsis;
    }

    /* CHAT */
    .chat-box {
      border: 2px solid #e2e8f0; border-radius: 8px; height: 350px;
      display: flex; flex-direction: column;
    }
    .chat-msgs { flex: 1; overflow-y: auto; padding: 16px; }
    .chat-msg {
      margin-bottom: 10px; padding: 8px 12px; background: #f8fafc;
      border-radius: 8px; font-size: 0.88rem;
    }
    .chat-msg .author { font-weight: 700; color: #1e3a5f; font-size: 0.8rem; }
    .chat-msg .time { font-size: 0.72rem; color: #94a3b8; margin-left: 6px; }
    .chat-msg .text { margin-top: 3px; }
    .chat-input-row {
      display: flex; gap: 6px; padding: 8px;
      border-top: 2px solid #e2e8f0; background: #f8fafc; border-radius: 0 0 8px 8px;
    }
    .chat-input-row input {
      flex: 1; padding: 8px 10px; border: 2px solid #e2e8f0; border-radius: 6px;
      font-size: 0.88rem; font-family: inherit;
    }
    .chat-input-row input:focus { outline: none; border-color: #2d5f8a; }

    /* FORMULAS */
    .formula-list { display: grid; gap: 4px; }
    .formula-item {
      display: flex; align-items: center; justify-content: space-between;
      padding: 8px 12px; background: #f8fafc; border-radius: 6px;
      cursor: pointer; border: 1px solid transparent; transition: 0.15s;
    }
    .formula-item:hover { background: #fff; border-color: #2d5f8a; }
    .formula-name { font-weight: 600; font-size: 0.88rem; }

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

    /* SPINNER */
    .spinner {
      display: inline-block; width: 16px; height: 16px;
      border: 2px solid rgba(255,255,255,0.3); border-radius: 50%;
      border-top-color: #fff; animation: spin 0.6s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* PRINT */
    .print-header { display: none; }
    @media print {
      .header, .toolbar, .no-print { display: none !important; }
      .editor-card { box-shadow: none; border: 1px solid #ccc; }
      .print-header { display: block !important; text-align: right; margin-bottom: 16px; }
      body { background: #fff; }
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
      .header-inner { height: auto; padding: 10px 16px; flex-wrap: wrap; }
      .header-nav { display: none; width: 100%; flex-direction: column; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: 6px; }
      .header-nav.open { display: flex; }
      .nav-toggle { display: block; }
      .wrap { padding: 12px 16px; }
      .status-row { flex-direction: column; align-items: flex-start; gap: 6px; }
      .toolbar { justify-content: center; }
      .tb-sep { display: none; }
    }
  </style>
</head>
<body>

<header class="header">
  <div class="header-inner">
    <a href="index.php" class="header-brand">Note di Udienza <small>v1.0</small></a>
    <nav class="header-nav" id="main-nav">
      <a href="index.php">Home</a>
      <a href="formule.php">Formule</a>
    </nav>
    <button class="nav-toggle" onclick="document.getElementById('main-nav').classList.toggle('open')">&#9776;</button>
  </div>
</header>

<div class="wrap">

  <!-- Status -->
  <div class="status-card">
    <div class="status-row">
      <div class="status-item">
        <strong>Codice:</strong>
        <span class="code-display" id="note-code"></span>
        <button class="btn btn-out btn-sm" onclick="copyCode()">Copia</button>
      </div>
      <div class="status-item">
        <strong>Stato:</strong>
        <span id="note-status"></span>
      </div>
      <div class="status-item">
        <strong>Scadenza:</strong>
        <span id="note-expiry" class="countdown"></span>
      </div>
      <div class="status-item">
        <strong>Salvato:</strong>
        <span id="note-updated" style="font-size:0.82rem;color:#64748b;"></span>
      </div>
      <div class="status-item" style="margin-left:auto;">
        <button class="btn btn-out btn-sm" onclick="showQR()">QR Code</button>
        <button class="btn btn-out btn-sm" onclick="shareNote()">Condividi</button>
      </div>
    </div>
  </div>

  <!-- Toolbar -->
  <div class="toolbar no-print">
    <button class="btn btn-save" id="btn-save" onclick="saveNote()">Salva modifiche</button>
    <div class="tb-sep"></div>
    <button class="btn btn-out" onclick="copyContent()">Copia testo</button>
    <button class="btn btn-out" onclick="downloadNote()">Scarica</button>
    <button class="btn btn-out" onclick="printNote()">Stampa</button>
    <div class="tb-sep"></div>
    <button class="btn btn-out" onclick="showHistory()">Cronologia</button>
    <button class="btn btn-out" onclick="showChat()">Chat</button>
    <button class="btn btn-out" onclick="showFormulas()">Formule</button>
    <div style="flex:1;"></div>
    <button class="btn btn-warn btn-sm" id="btn-close" onclick="closeNote()">Chiudi nota</button>
    <button class="btn btn-out btn-sm" id="btn-duplicate" onclick="duplicateNote()" style="display:none;">Duplica</button>
  </div>

  <!-- Editor -->
  <div class="editor-card" id="editor-card">
    <div class="editor-tabs no-print">
      <button class="editor-tab active" data-editor="basic" onclick="switchEditor('basic')">Editor Base</button>
      <button class="editor-tab" data-editor="advanced" onclick="switchEditor('advanced')">Editor+ (Avanzato)</button>
    </div>
    <div id="basic-editor-container">
      <textarea id="basic-editor" placeholder="Scrivi qui le tue deduzioni..."></textarea>
    </div>
    <div id="advanced-editor-container" style="display:none;">
      <div id="quill-editor"></div>
    </div>
  </div>

  <div class="print-header">
    <img id="print-qr" src="" alt="QR Code" style="width:80px;height:80px;">
  </div>

</div>

<!-- QR Modal -->
<div class="modal-bg" id="qr-modal">
  <div class="modal" style="max-width:380px;">
    <button class="modal-x" onclick="closeModal('qr-modal')">&times;</button>
    <h3 class="modal-title">QR Code</h3>
    <div class="qr-center">
      <img id="qr-image" src="" alt="QR Code" style="max-width:200px;width:100%;">
    </div>
    <div class="qr-link" id="qr-url"></div>
    <div class="qr-actions">
      <button class="btn btn-out btn-sm" onclick="downloadQR()">Scarica QR</button>
      <button class="btn btn-out btn-sm" onclick="copyLink()">Copia Link</button>
    </div>
  </div>
</div>

<!-- History Modal -->
<div class="modal-bg" id="history-modal">
  <div class="modal">
    <button class="modal-x" onclick="closeModal('history-modal')">&times;</button>
    <h3 class="modal-title">Cronologia Modifiche</h3>
    <div class="hist-list" id="history-list">
      <p style="color:#94a3b8;">Caricamento...</p>
    </div>
  </div>
</div>

<!-- Chat Modal -->
<div class="modal-bg" id="chat-modal">
  <div class="modal" style="max-width:520px;">
    <button class="modal-x" onclick="closeModal('chat-modal')">&times;</button>
    <h3 class="modal-title">Chat Riservata</h3>
    <div class="chat-box">
      <div class="chat-msgs" id="chat-messages">
        <p style="color:#94a3b8;text-align:center;padding:32px;">Nessun messaggio. Inizia la conversazione!</p>
      </div>
      <div class="chat-input-row">
        <input type="text" id="chat-author" placeholder="Nome" style="max-width:120px;">
        <input type="text" id="chat-message" placeholder="Messaggio..." onkeypress="if(event.key==='Enter') sendMessage()">
        <button class="btn btn-pri btn-sm" onclick="sendMessage()">Invia</button>
      </div>
    </div>
  </div>
</div>

<!-- Formulas Modal -->
<div class="modal-bg" id="formulas-modal">
  <div class="modal">
    <button class="modal-x" onclick="closeModal('formulas-modal')">&times;</button>
    <h3 class="modal-title">Formule Ricorrenti</h3>
    <div id="formulas-list">
      <p style="color:#94a3b8;">Caricamento...</p>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script src="js/app.js"></script>
<script>
  var noteCode = getUrlParam('code');
  var noteData = null;
  var currentEditor = 'basic';
  var quillEditor = null;
  var countdownInterval = null;
  var chatInterval = null;
  var isClosed = false;
  var noteUrl = '';

  quillEditor = new Quill('#quill-editor', {
    theme: 'snow',
    modules: {
      toolbar: [
        [{ 'header': [1, 2, 3, false] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ 'list': 'ordered' }, { 'list': 'bullet' }],
        [{ 'align': [] }],
        ['blockquote'],
        ['clean']
      ]
    },
    placeholder: 'Scrivi qui le tue deduzioni...'
  });

  async function loadNote() {
    if (!noteCode) { window.location.href = 'index.php'; return; }
    try {
      var data = await apiCall('api/notes.php?action=access', {
        method: 'POST', body: JSON.stringify({ code: noteCode })
      });
      if (data.error) { showToast(data.error, 'error'); return; }
      noteData = data;
      isClosed = data.isClosed;
      document.getElementById('note-code').textContent = noteCode;
      document.getElementById('note-updated').textContent = formatDate(data.updatedAt);
      document.title = 'Nota: ' + noteCode + ' - Note di Udienza';

      if (data.isClosed) {
        document.getElementById('note-status').innerHTML = '<span class="badge badge-closed">Chiusa</span>';
        document.getElementById('btn-save').disabled = true;
        document.getElementById('btn-save').textContent = 'Nota chiusa';
        document.getElementById('btn-close').style.display = 'none';
        document.getElementById('btn-duplicate').style.display = '';
        document.getElementById('basic-editor').readOnly = true;
        quillEditor.enable(false);
      } else {
        document.getElementById('note-status').innerHTML = '<span class="badge badge-open">Aperta</span>';
      }

      if (data.editorType === 'advanced' && data.html) {
        switchEditor('advanced');
        quillEditor.root.innerHTML = data.html;
        document.getElementById('basic-editor').value = data.content;
      } else {
        switchEditor('basic');
        document.getElementById('basic-editor').value = data.content;
        if (data.html) quillEditor.root.innerHTML = data.html;
      }
      updateCountdown(data.expiresAt, data.fixedExpiry);
      loadQR();
    } catch (err) { showToast('Errore di connessione', 'error'); }
  }

  function updateCountdown(expiresAt, fixedExpiry) {
    if (countdownInterval) clearInterval(countdownInterval);
    var updateFn = function() {
      var el = document.getElementById('note-expiry');
      if (fixedExpiry) {
        el.textContent = 'Scade il ' + formatDate(expiresAt);
        el.style.color = '#1e3a5f';
        el.style.background = '#dbeafe';
      } else {
        el.textContent = getCountdown(expiresAt);
      }
    };
    updateFn();
    if (!fixedExpiry) { countdownInterval = setInterval(updateFn, 1000); }
  }

  function switchEditor(type) {
    currentEditor = type;
    document.querySelectorAll('.editor-tab').forEach(function(t) { t.classList.remove('active'); });
    document.querySelector('[data-editor="' + type + '"]').classList.add('active');
    if (type === 'basic') {
      document.getElementById('basic-editor-container').style.display = '';
      document.getElementById('advanced-editor-container').style.display = 'none';
    } else {
      document.getElementById('basic-editor-container').style.display = 'none';
      document.getElementById('advanced-editor-container').style.display = '';
      var basicContent = document.getElementById('basic-editor').value;
      if (basicContent && quillEditor.getText().trim() === '') { quillEditor.setText(basicContent); }
    }
  }

  async function saveNote() {
    if (isClosed) { showToast('La nota e\' chiusa.', 'error'); return; }
    var btn = document.getElementById('btn-save');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Salvataggio...';
    var content, html;
    if (currentEditor === 'basic') { content = document.getElementById('basic-editor').value; html = ''; }
    else { content = quillEditor.getText(); html = quillEditor.root.innerHTML; }
    try {
      var data = await apiCall('api/notes.php?action=save', {
        method: 'POST', body: JSON.stringify({ code: noteCode, content: content, html: html, editorType: currentEditor })
      });
      if (data.error) { showToast(data.error, 'error'); }
      else {
        showToast('Nota salvata!', 'success');
        document.getElementById('note-updated').textContent = formatDate(data.updatedAt);
        updateCountdown(data.expiresAt, data.fixedExpiry);
        if (data.content !== content) {
          document.getElementById('basic-editor').value = data.content;
          if (data.html) quillEditor.root.innerHTML = data.html;
        }
      }
    } catch(e) { showToast('Errore di connessione', 'error'); }
    finally { btn.disabled = false; btn.textContent = 'Salva modifiche'; }
  }

  async function closeNote() {
    if (!confirm('Chiudere la nota? Non sara\' piu\' modificabile.')) return;
    try {
      var data = await apiCall('api/notes.php?action=close', { method: 'POST', body: JSON.stringify({ code: noteCode }) });
      if (data.success) { showToast('Nota chiusa.', 'info'); setTimeout(function() { location.reload(); }, 1000); }
      else { showToast(data.error, 'error'); }
    } catch(e) { showToast('Errore', 'error'); }
  }

  async function duplicateNote() {
    try {
      var data = await apiCall('api/notes.php?action=duplicate', { method: 'POST', body: JSON.stringify({ code: noteCode }) });
      if (data.success) {
        showToast('Duplicata! Codice: ' + data.newCode, 'success');
        setTimeout(function() { window.location.href = 'nota.php?code=' + encodeURIComponent(data.newCode); }, 1500);
      } else { showToast(data.error, 'error'); }
    } catch(e) { showToast('Errore', 'error'); }
  }

  function copyCode() { navigator.clipboard.writeText(noteCode).then(function() { showToast('Codice copiato!', 'success'); }); }
  function copyContent() {
    var text = currentEditor === 'basic' ? document.getElementById('basic-editor').value : quillEditor.getText();
    navigator.clipboard.writeText(text).then(function() { showToast('Testo copiato!', 'success'); });
  }

  function downloadNote() {
    var content, filename, type;
    if (currentEditor === 'basic') {
      content = document.getElementById('basic-editor').value;
      filename = 'nota_' + noteCode + '.txt'; type = 'text/plain';
    } else {
      content = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Nota ' + noteCode + '</title></head><body>' + quillEditor.root.innerHTML + '</body></html>';
      filename = 'nota_' + noteCode + '.html'; type = 'text/html';
    }
    var blob = new Blob([content], { type: type + ';charset=utf-8' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a'); a.href = url; a.download = filename; a.click();
    URL.revokeObjectURL(url);
  }

  function printNote() { window.print(); }

  async function loadQR() {
    try {
      var data = await apiCall('api/notes.php?action=qr&code=' + encodeURIComponent(noteCode));
      if (data.qr) {
        document.getElementById('qr-image').src = data.qr;
        document.getElementById('print-qr').src = data.qr;
        document.getElementById('qr-url').textContent = data.url;
        noteUrl = data.url;
      }
    } catch(e) {}
  }

  function showQR() { document.getElementById('qr-modal').classList.add('active'); }
  function downloadQR() {
    var a = document.createElement('a'); a.href = document.getElementById('qr-image').src;
    a.download = 'qr_' + noteCode + '.png'; a.click();
  }
  function copyLink() {
    if (noteUrl) navigator.clipboard.writeText(noteUrl).then(function() { showToast('Link copiato!', 'success'); });
  }
  function shareNote() {
    if (navigator.share && noteUrl) { navigator.share({ title: 'Nota di Udienza', text: 'Codice: ' + noteCode, url: noteUrl }); }
    else if (noteUrl) { copyLink(); }
  }

  async function showHistory() {
    document.getElementById('history-modal').classList.add('active');
    try {
      var data = await apiCall('api/notes.php?action=history&code=' + encodeURIComponent(noteCode));
      var list = document.getElementById('history-list');
      if (!data.history || data.history.length === 0) {
        list.innerHTML = '<p style="color:#94a3b8;text-align:center;padding:16px;">Nessuna versione precedente.</p>'; return;
      }
      list.innerHTML = data.history.map(function(h) {
        return '<div class="hist-item" onclick="restoreHistory(' + h.id + ')">' +
          '<div class="date">' + formatDate(h.savedAt) + '</div>' +
          '<div class="preview">' + ((h.content || '').substring(0, 100)) + (((h.content || '').length > 100) ? '...' : '') + '</div></div>';
      }).join('');
    } catch(e) { document.getElementById('history-list').innerHTML = '<p style="color:#dc2626;">Errore.</p>'; }
  }

  async function restoreHistory(historyId) {
    if (!confirm('Ripristinare questa versione?')) return;
    try {
      var data = await apiCall('api/notes.php?action=restore', { method: 'POST', body: JSON.stringify({ code: noteCode, historyId: historyId }) });
      if (data.success) {
        document.getElementById('basic-editor').value = data.content || '';
        if (data.html) quillEditor.root.innerHTML = data.html;
        closeModal('history-modal'); showToast('Ripristinata!', 'success');
      } else { showToast(data.error, 'error'); }
    } catch(e) { showToast('Errore', 'error'); }
  }

  async function showChat() {
    document.getElementById('chat-modal').classList.add('active');
    loadChat();
    if (chatInterval) clearInterval(chatInterval);
    chatInterval = setInterval(loadChat, 5000);
  }

  async function loadChat() {
    try {
      var data = await apiCall('api/chat.php?action=list&code=' + encodeURIComponent(noteCode));
      var c = document.getElementById('chat-messages');
      if (!data.messages || data.messages.length === 0) {
        c.innerHTML = '<p style="color:#94a3b8;text-align:center;padding:32px;">Nessun messaggio.</p>'; return;
      }
      c.innerHTML = data.messages.map(function(m) {
        return '<div class="chat-msg"><span class="author">' + esc(m.author) + '</span><span class="time">' + formatDate(m.sentAt) + '</span><div class="text">' + esc(m.message) + '</div></div>';
      }).join('');
      c.scrollTop = c.scrollHeight;
    } catch(e) {}
  }

  async function sendMessage() {
    var author = document.getElementById('chat-author').value.trim() || 'Anonimo';
    var message = document.getElementById('chat-message').value.trim();
    if (!message) return;
    try {
      await apiCall('api/chat.php?action=send', { method: 'POST', body: JSON.stringify({ code: noteCode, author: author, message: message }) });
      document.getElementById('chat-message').value = ''; loadChat();
    } catch(e) { showToast('Errore invio', 'error'); }
  }

  async function showFormulas() {
    document.getElementById('formulas-modal').classList.add('active');
    try {
      var data = await apiCall('api/formulas.php?action=list');
      var c = document.getElementById('formulas-list');
      if (!data.formulas || data.formulas.length === 0) { c.innerHTML = '<p style="color:#94a3b8;">Nessuna formula.</p>'; return; }
      var grouped = {};
      data.formulas.forEach(function(f) { if (!grouped[f.category]) grouped[f.category] = []; grouped[f.category].push(f); });
      var html = '';
      for (var cat in grouped) {
        html += '<h4 style="margin:12px 0 6px;color:#1e3a5f;font-size:0.9rem;">' + esc(cat) + '</h4><div class="formula-list">';
        grouped[cat].forEach(function(f) {
          html += '<div class="formula-item" onclick="insertFormula(' + JSON.stringify(f.content).replace(/"/g, '&quot;') + ')"><span class="formula-name">' + esc(f.name) + '</span><span style="color:#16a34a;font-size:0.78rem;">+ inserisci</span></div>';
        });
        html += '</div>';
      }
      c.innerHTML = html;
    } catch(e) { document.getElementById('formulas-list').innerHTML = '<p style="color:#dc2626;">Errore.</p>'; }
  }

  function insertFormula(text) {
    if (currentEditor === 'basic') {
      var ed = document.getElementById('basic-editor');
      var s = ed.selectionStart, e = ed.selectionEnd;
      ed.value = ed.value.substring(0, s) + text + ed.value.substring(e);
      ed.selectionStart = ed.selectionEnd = s + text.length; ed.focus();
    } else {
      var range = quillEditor.getSelection();
      var pos = range ? range.index : quillEditor.getLength();
      quillEditor.insertText(pos, text);
    }
    closeModal('formulas-modal'); showToast('Formula inserita', 'success');
  }

  function closeModal(id) {
    document.getElementById(id).classList.remove('active');
    if (id === 'chat-modal' && chatInterval) { clearInterval(chatInterval); chatInterval = null; }
  }

  document.querySelectorAll('.modal-bg').forEach(function(m) {
    m.addEventListener('click', function(e) {
      if (e.target === m) { m.classList.remove('active'); if (m.id === 'chat-modal' && chatInterval) { clearInterval(chatInterval); chatInterval = null; } }
    });
  });

  function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

  document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); saveNote(); }
  });

  loadNote();
</script>

</body>
</html>
