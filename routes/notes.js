const express = require('express');
const router = express.Router();
const { getDb } = require('../db/database');
const { hashCode, encrypt, decrypt, generateCode } = require('../utils/crypto');
const QRCode = require('qrcode');

// Get or create a note
router.post('/access', (req, res) => {
  const { code } = req.body;
  const noteCode = code && code.trim() ? code.trim() : generateCode();

  if (noteCode.length > 20) {
    return res.status(400).json({ error: 'Il codice non può superare i 20 caratteri.' });
  }

  const db = getDb();
  const codeHash = hashCode(noteCode);

  let note = db.prepare('SELECT * FROM notes WHERE code_hash = ?').get(codeHash);

  if (note) {
    // Note exists - decrypt and return
    const content = decrypt(note.encrypted_content, noteCode);
    const html = decrypt(note.encrypted_html, noteCode);
    return res.json({
      exists: true,
      code: noteCode,
      content,
      html,
      editorType: note.editor_type,
      isClosed: !!note.is_closed,
      createdAt: note.created_at,
      updatedAt: note.updated_at,
      expiresAt: note.expires_at,
      fixedExpiry: !!note.fixed_expiry
    });
  }

  // Create new note
  const now = new Date().toISOString();
  const expiresAt = new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString();

  db.prepare(
    'INSERT INTO notes (code_hash, encrypted_content, encrypted_html, editor_type, created_at, updated_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
  ).run(codeHash, '', '', 'basic', now, now, expiresAt);

  res.json({
    exists: false,
    code: noteCode,
    content: '',
    html: '',
    editorType: 'basic',
    isClosed: false,
    createdAt: now,
    updatedAt: now,
    expiresAt,
    fixedExpiry: false
  });
});

// Save a note
router.post('/save', (req, res) => {
  const { code, content, html, editorType } = req.body;

  if (!code) {
    return res.status(400).json({ error: 'Codice nota mancante.' });
  }

  const db = getDb();
  const codeHash = hashCode(code);

  const note = db.prepare('SELECT * FROM notes WHERE code_hash = ?').get(codeHash);
  if (!note) {
    return res.status(404).json({ error: 'Nota non trovata.' });
  }

  if (note.is_closed) {
    return res.status(403).json({ error: 'La nota è chiusa e non può essere modificata.' });
  }

  // Save current version to history
  db.prepare(
    'INSERT INTO note_history (note_id, encrypted_content, encrypted_html) VALUES (?, ?, ?)'
  ).run(note.id, note.encrypted_content, note.encrypted_html);

  const encryptedContent = encrypt(content || '', code);
  const encryptedHtml = encrypt(html || '', code);
  const now = new Date().toISOString();

  // Check for #set command - extends to 8 days
  let expiresAt;
  let fixedExpiry = note.fixed_expiry;

  if (content && content.includes('#set')) {
    expiresAt = new Date(Date.now() + 8 * 24 * 60 * 60 * 1000).toISOString();
    fixedExpiry = expiresAt;
  } else if (note.fixed_expiry) {
    // If fixed expiry was already set, don't change it
    expiresAt = note.expires_at;
  } else {
    // Reset 24h timer
    expiresAt = new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString();
  }

  // Process #+code# embeddings
  let processedContent = content || '';
  let processedHtml = html || '';
  const embedRegex = /#\+([^#]+)#/g;
  let match;

  while ((match = embedRegex.exec(content || '')) !== null) {
    const embedCode = match[1];
    const embedHash = hashCode(embedCode);
    const embedNote = db.prepare('SELECT * FROM notes WHERE code_hash = ?').get(embedHash);
    if (embedNote) {
      const embedContent = decrypt(embedNote.encrypted_content, embedCode);
      processedContent = processedContent.replace(match[0], embedContent);
      const embedHtml = decrypt(embedNote.encrypted_html, embedCode);
      processedHtml = processedHtml.replace(match[0], embedHtml || embedContent);
    }
  }

  const finalEncryptedContent = encrypt(processedContent, code);
  const finalEncryptedHtml = encrypt(processedHtml, code);

  db.prepare(
    'UPDATE notes SET encrypted_content = ?, encrypted_html = ?, editor_type = ?, updated_at = ?, expires_at = ?, fixed_expiry = ? WHERE code_hash = ?'
  ).run(finalEncryptedContent, finalEncryptedHtml, editorType || 'basic', now, expiresAt, fixedExpiry, codeHash);

  res.json({
    success: true,
    content: processedContent,
    html: processedHtml,
    updatedAt: now,
    expiresAt,
    fixedExpiry: !!fixedExpiry
  });
});

// Close a note
router.post('/close', (req, res) => {
  const { code } = req.body;
  if (!code) return res.status(400).json({ error: 'Codice nota mancante.' });

  const db = getDb();
  const codeHash = hashCode(code);
  const note = db.prepare('SELECT * FROM notes WHERE code_hash = ?').get(codeHash);

  if (!note) return res.status(404).json({ error: 'Nota non trovata.' });

  const expiresAt = new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString();
  db.prepare('UPDATE notes SET is_closed = 1, expires_at = ?, fixed_expiry = NULL WHERE code_hash = ?').run(expiresAt, codeHash);

  res.json({ success: true, expiresAt });
});

// Duplicate a closed note into a new one
router.post('/duplicate', (req, res) => {
  const { code } = req.body;
  if (!code) return res.status(400).json({ error: 'Codice nota mancante.' });

  const db = getDb();
  const codeHash = hashCode(code);
  const note = db.prepare('SELECT * FROM notes WHERE code_hash = ?').get(codeHash);

  if (!note) return res.status(404).json({ error: 'Nota non trovata.' });

  const content = decrypt(note.encrypted_content, code);
  const html = decrypt(note.encrypted_html, code);

  const newCode = generateCode();
  const newHash = hashCode(newCode);
  const now = new Date().toISOString();
  const expiresAt = new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString();

  const encContent = encrypt(content, newCode);
  const encHtml = encrypt(html, newCode);

  db.prepare(
    'INSERT INTO notes (code_hash, encrypted_content, encrypted_html, editor_type, created_at, updated_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
  ).run(newHash, encContent, encHtml, note.editor_type, now, now, expiresAt);

  res.json({ success: true, newCode, content, html });
});

// Merge multiple notes
router.post('/merge', (req, res) => {
  const { codes } = req.body; // array of codes
  if (!codes || !Array.isArray(codes) || codes.length < 2) {
    return res.status(400).json({ error: 'Servono almeno due codici per la fusione.' });
  }

  const db = getDb();
  let mergedContent = '';
  let mergedHtml = '';

  for (const code of codes) {
    const trimmed = code.trim();
    if (!trimmed) continue;
    const codeHash = hashCode(trimmed);
    const note = db.prepare('SELECT * FROM notes WHERE code_hash = ?').get(codeHash);
    if (note) {
      const content = decrypt(note.encrypted_content, trimmed);
      const html = decrypt(note.encrypted_html, trimmed);
      if (mergedContent) mergedContent += '\n\n---\n\n';
      mergedContent += content;
      if (mergedHtml) mergedHtml += '<hr>';
      mergedHtml += html || content;
    }
  }

  // Create new merged note
  const newCode = generateCode();
  const newHash = hashCode(newCode);
  const now = new Date().toISOString();
  const expiresAt = new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString();

  const encContent = encrypt(mergedContent, newCode);
  const encHtml = encrypt(mergedHtml, newCode);

  db.prepare(
    'INSERT INTO notes (code_hash, encrypted_content, encrypted_html, editor_type, created_at, updated_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
  ).run(newHash, encContent, encHtml, 'advanced', now, now, expiresAt);

  res.json({ success: true, newCode, content: mergedContent, html: mergedHtml });
});

// Get note history
router.get('/history/:code', (req, res) => {
  const { code } = req.params;
  const db = getDb();
  const codeHash = hashCode(code);
  const note = db.prepare('SELECT * FROM notes WHERE code_hash = ?').get(codeHash);

  if (!note) return res.status(404).json({ error: 'Nota non trovata.' });

  const history = db.prepare(
    'SELECT * FROM note_history WHERE note_id = ? ORDER BY saved_at DESC'
  ).all(note.id);

  const decryptedHistory = history.map(h => ({
    id: h.id,
    content: decrypt(h.encrypted_content, code),
    html: decrypt(h.encrypted_html, code),
    savedAt: h.saved_at
  }));

  res.json({ history: decryptedHistory });
});

// Restore from history
router.post('/history/restore', (req, res) => {
  const { code, historyId } = req.body;
  const db = getDb();
  const codeHash = hashCode(code);
  const note = db.prepare('SELECT * FROM notes WHERE code_hash = ?').get(codeHash);

  if (!note) return res.status(404).json({ error: 'Nota non trovata.' });
  if (note.is_closed) return res.status(403).json({ error: 'La nota è chiusa.' });

  const historyEntry = db.prepare(
    'SELECT * FROM note_history WHERE id = ? AND note_id = ?'
  ).get(historyId, note.id);

  if (!historyEntry) return res.status(404).json({ error: 'Versione non trovata.' });

  // Save current to history first
  db.prepare(
    'INSERT INTO note_history (note_id, encrypted_content, encrypted_html) VALUES (?, ?, ?)'
  ).run(note.id, note.encrypted_content, note.encrypted_html);

  const now = new Date().toISOString();
  const expiresAt = note.fixed_expiry || new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString();

  db.prepare(
    'UPDATE notes SET encrypted_content = ?, encrypted_html = ?, updated_at = ?, expires_at = ? WHERE code_hash = ?'
  ).run(historyEntry.encrypted_content, historyEntry.encrypted_html, now, expiresAt, codeHash);

  res.json({
    success: true,
    content: decrypt(historyEntry.encrypted_content, code),
    html: decrypt(historyEntry.encrypted_html, code)
  });
});

// QR Code generation
router.get('/qr/:code', async (req, res) => {
  const { code } = req.params;
  const baseUrl = `${req.protocol}://${req.get('host')}`;
  const url = `${baseUrl}/nota.html?code=${encodeURIComponent(code)}`;

  try {
    const qrDataUrl = await QRCode.toDataURL(url, { width: 200, margin: 1 });
    res.json({ qr: qrDataUrl, url });
  } catch (err) {
    res.status(500).json({ error: 'Errore generazione QR code.' });
  }
});

// Chat messages
router.get('/chat/:code', (req, res) => {
  const { code } = req.params;
  const db = getDb();
  const codeHash = hashCode(code);
  const note = db.prepare('SELECT * FROM notes WHERE code_hash = ?').get(codeHash);

  if (!note) return res.status(404).json({ error: 'Nota non trovata.' });

  const messages = db.prepare(
    'SELECT * FROM chat_messages WHERE note_id = ? ORDER BY sent_at ASC'
  ).all(note.id);

  const decryptedMessages = messages.map(m => ({
    id: m.id,
    author: decrypt(m.encrypted_author, code),
    message: decrypt(m.encrypted_message, code),
    sentAt: m.sent_at
  }));

  res.json({ messages: decryptedMessages });
});

router.post('/chat/send', (req, res) => {
  const { code, author, message } = req.body;
  if (!code || !message) return res.status(400).json({ error: 'Parametri mancanti.' });

  const db = getDb();
  const codeHash = hashCode(code);
  const note = db.prepare('SELECT * FROM notes WHERE code_hash = ?').get(codeHash);

  if (!note) return res.status(404).json({ error: 'Nota non trovata.' });

  const encAuthor = encrypt(author || 'Anonimo', code);
  const encMessage = encrypt(message, code);

  db.prepare(
    'INSERT INTO chat_messages (note_id, encrypted_author, encrypted_message) VALUES (?, ?, ?)'
  ).run(note.id, encAuthor, encMessage);

  res.json({ success: true });
});

// Get note stats
router.get('/stats', (req, res) => {
  const db = getDb();
  const active = db.prepare('SELECT COUNT(*) as count FROM notes WHERE is_closed = 0').get();
  const total = db.prepare('SELECT COUNT(*) as count FROM notes').get();
  res.json({ activeNotes: active.count, totalNotes: total.count });
});

module.exports = router;
