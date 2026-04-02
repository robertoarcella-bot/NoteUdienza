const express = require('express');
const router = express.Router();
const { getDb } = require('../db/database');

// Get all formulas
router.get('/', (req, res) => {
  const db = getDb();
  const formulas = db.prepare('SELECT * FROM formulas ORDER BY category, name').all();
  res.json({ formulas });
});

// Get formulas by category
router.get('/category/:category', (req, res) => {
  const db = getDb();
  const formulas = db.prepare('SELECT * FROM formulas WHERE category = ? ORDER BY name').all(req.params.category);
  res.json({ formulas });
});

// Get categories
router.get('/categories', (req, res) => {
  const db = getDb();
  const categories = db.prepare('SELECT DISTINCT category FROM formulas ORDER BY category').all();
  res.json({ categories: categories.map(c => c.category) });
});

// Create formula
router.post('/', (req, res) => {
  const { name, category, content } = req.body;
  if (!name || !content) return res.status(400).json({ error: 'Nome e contenuto sono obbligatori.' });

  const db = getDb();
  const now = new Date().toISOString();
  const result = db.prepare(
    'INSERT INTO formulas (name, category, content, created_at, updated_at) VALUES (?, ?, ?, ?, ?)'
  ).run(name, category || 'Generale', content, now, now);

  res.json({ success: true, id: result.lastInsertRowid });
});

// Update formula
router.put('/:id', (req, res) => {
  const { name, category, content } = req.body;
  const db = getDb();
  const now = new Date().toISOString();

  db.prepare(
    'UPDATE formulas SET name = ?, category = ?, content = ?, updated_at = ? WHERE id = ?'
  ).run(name, category, content, now, req.params.id);

  res.json({ success: true });
});

// Delete formula
router.delete('/:id', (req, res) => {
  const db = getDb();
  db.prepare('DELETE FROM formulas WHERE id = ?').run(req.params.id);
  res.json({ success: true });
});

module.exports = router;
