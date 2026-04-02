const Database = require('better-sqlite3');
const path = require('path');

const DB_PATH = path.join(__dirname, 'noteudienza.db');

let db;

function getDb() {
  if (!db) {
    db = new Database(DB_PATH);
    db.pragma('journal_mode = WAL');
    db.pragma('foreign_keys = ON');
    initSchema();
  }
  return db;
}

function initSchema() {
  db.exec(`
    CREATE TABLE IF NOT EXISTS notes (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      code_hash TEXT UNIQUE NOT NULL,
      encrypted_content TEXT NOT NULL DEFAULT '',
      encrypted_html TEXT NOT NULL DEFAULT '',
      editor_type TEXT NOT NULL DEFAULT 'basic',
      is_closed INTEGER NOT NULL DEFAULT 0,
      fixed_expiry TEXT DEFAULT NULL,
      created_at TEXT NOT NULL DEFAULT (datetime('now')),
      updated_at TEXT NOT NULL DEFAULT (datetime('now')),
      expires_at TEXT NOT NULL
    );

    CREATE INDEX IF NOT EXISTS idx_notes_code_hash ON notes(code_hash);
    CREATE INDEX IF NOT EXISTS idx_notes_expires_at ON notes(expires_at);

    CREATE TABLE IF NOT EXISTS note_history (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      note_id INTEGER NOT NULL,
      encrypted_content TEXT NOT NULL,
      encrypted_html TEXT NOT NULL DEFAULT '',
      saved_at TEXT NOT NULL DEFAULT (datetime('now')),
      FOREIGN KEY (note_id) REFERENCES notes(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS chat_messages (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      note_id INTEGER NOT NULL,
      encrypted_author TEXT NOT NULL DEFAULT '',
      encrypted_message TEXT NOT NULL,
      sent_at TEXT NOT NULL DEFAULT (datetime('now')),
      FOREIGN KEY (note_id) REFERENCES notes(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS formulas (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      name TEXT NOT NULL,
      category TEXT NOT NULL DEFAULT 'Generale',
      content TEXT NOT NULL,
      created_at TEXT NOT NULL DEFAULT (datetime('now')),
      updated_at TEXT NOT NULL DEFAULT (datetime('now'))
    );
  `);

  // Insert default formulas if table is empty
  const count = db.prepare('SELECT COUNT(*) as c FROM formulas').get();
  if (count.c === 0) {
    const insertFormula = db.prepare(
      'INSERT INTO formulas (name, category, content) VALUES (?, ?, ?)'
    );
    const defaultFormulas = [
      ['Precisazione conclusioni', 'Udienza', 'Si precisa e conclude come da foglio che si deposita unitamente alla comparsa conclusionale e alla memoria di replica ex art. 190 c.p.c.'],
      ['Richiesta termini ex art. 183', 'Udienza', 'Si chiede la concessione dei termini di cui all\'art. 183, comma 6, c.p.c.'],
      ['Richiesta rinvio', 'Udienza', 'Si chiede il rinvio della causa per [motivo] alla prima udienza utile.'],
      ['Nulla da osservare', 'Udienza', 'Nulla da osservare. Si riporta ai propri atti e scritti difensivi.'],
      ['Udienza di verifica stato passivo', 'Fallimentare', 'Si chiede l\'ammissione al passivo del fallimento in epigrafe del credito di € [importo] come da domanda di insinuazione depositata in data [data].'],
      ['Tentativo di conciliazione', 'Udienza', 'Le parti, su invito del Giudice, tentano la conciliazione. Il tentativo [riesce/non riesce]. La causa viene rinviata per [motivo] all\'udienza del [data].'],
      ['Giuramento CTU', 'CTU', 'Il CTU nominato, [nome], presente in aula, presta il giuramento di rito. Gli viene assegnato termine di giorni [numero] per il deposito della relazione peritale. Termine di giorni [numero] per le osservazioni delle parti.'],
      ['Discussione orale', 'Udienza', 'La causa viene discussa oralmente ex art. 281-sexies c.p.c. Le parti concludono come in atti.'],
    ];

    const insertMany = db.transaction((formulas) => {
      for (const [name, category, content] of formulas) {
        insertFormula.run(name, category, content);
      }
    });
    insertMany(defaultFormulas);
  }
}

module.exports = { getDb };
