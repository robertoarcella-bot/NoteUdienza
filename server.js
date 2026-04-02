const express = require('express');
const path = require('path');
const { getDb } = require('./db/database');

const app = express();
const PORT = process.env.PORT || 3000;

// Middleware
app.use(express.json({ limit: '5mb' }));
app.use(express.urlencoded({ extended: true }));
app.use(express.static(path.join(__dirname, 'public')));

// Routes
app.use('/api/notes', require('./routes/notes'));
app.use('/api/formulas', require('./routes/formulas'));

// Cleanup expired notes every 10 minutes
function cleanupExpiredNotes() {
  try {
    const db = getDb();
    const now = new Date().toISOString();
    const deleted = db.prepare('DELETE FROM notes WHERE expires_at < ?').run(now);
    if (deleted.changes > 0) {
      console.log(`[Cleanup] Eliminate ${deleted.changes} note scadute.`);
    }
  } catch (err) {
    console.error('[Cleanup] Errore:', err.message);
  }
}

setInterval(cleanupExpiredNotes, 10 * 60 * 1000);

// Initialize DB and start server
getDb();
cleanupExpiredNotes();

app.listen(PORT, () => {
  console.log(`Note di Udienza avviato su http://localhost:${PORT}`);
});
