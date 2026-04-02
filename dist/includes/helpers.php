<?php
/**
 * Funzioni helper condivise.
 */

function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function expiresAt(int $hours = NOTE_EXPIRY_HOURS): string {
    return date('Y-m-d H:i:s', time() + $hours * 3600);
}

function expiresAtDays(int $days): string {
    return date('Y-m-d H:i:s', time() + $days * 86400);
}

function now(): string {
    return date('Y-m-d H:i:s');
}

/**
 * Pulisce le note scadute (chiamata ad ogni richiesta API).
 */
function cleanupExpired(): void {
    try {
        $db = getDb();
        $db->prepare('DELETE FROM notes WHERE expires_at < NOW()')->execute();
    } catch (Exception $e) {
        // Silenzioso
    }
}
