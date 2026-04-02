<?php
/**
 * API Formule Ricorrenti.
 * Endpoint: api/formulas.php?action=...
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$action = $_GET['action'] ?? 'list';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {

    case 'list':
        handleList();
        break;

    case 'create':
        if ($method !== 'POST') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleCreate();
        break;

    case 'update':
        if ($method !== 'POST') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleUpdate();
        break;

    case 'delete':
        if ($method !== 'POST') jsonResponse(['error' => 'Metodo non consentito'], 405);
        handleDelete();
        break;

    default:
        jsonResponse(['error' => 'Azione non valida'], 400);
}

function handleList(): void {
    $db = getDb();
    $formulas = $db->query('SELECT * FROM formulas ORDER BY category, name')->fetchAll();
    jsonResponse(['formulas' => $formulas]);
}

function handleCreate(): void {
    $input = getJsonInput();
    $name = trim($input['name'] ?? '');
    $category = trim($input['category'] ?? 'Generale');
    $content = trim($input['content'] ?? '');

    if ($name === '' || $content === '') {
        jsonResponse(['error' => 'Nome e contenuto sono obbligatori.'], 400);
    }

    $db = getDb();
    $nowStr = now();
    $stmt = $db->prepare('INSERT INTO formulas (name, category, content, created_at, updated_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$name, $category, $content, $nowStr, $nowStr]);

    jsonResponse(['success' => true, 'id' => (int)$db->lastInsertId()]);
}

function handleUpdate(): void {
    $input = getJsonInput();
    $id = (int)($input['id'] ?? 0);
    $name = trim($input['name'] ?? '');
    $category = trim($input['category'] ?? 'Generale');
    $content = trim($input['content'] ?? '');

    if ($id <= 0) jsonResponse(['error' => 'ID mancante.'], 400);

    $db = getDb();
    $stmt = $db->prepare('UPDATE formulas SET name = ?, category = ?, content = ?, updated_at = ? WHERE id = ?');
    $stmt->execute([$name, $category, $content, now(), $id]);

    jsonResponse(['success' => true]);
}

function handleDelete(): void {
    $input = getJsonInput();
    $id = (int)($input['id'] ?? 0);

    if ($id <= 0) jsonResponse(['error' => 'ID mancante.'], 400);

    $db = getDb();
    $db->prepare('DELETE FROM formulas WHERE id = ?')->execute([$id]);

    jsonResponse(['success' => true]);
}
