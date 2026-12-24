<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

require_once __DIR__ . '/db.php';
try {
    $stmt = $pdo->prepare('INSERT INTO player_presence (user_id, last_seen) VALUES (:user_id, CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE last_seen = CURRENT_TIMESTAMP');
    $stmt->execute([':user_id' => (int)$_SESSION['id']]);
    echo json_encode(['ok' => true]);
} catch (PDOException $e) {
    error_log('Project Vapor presence error: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['ok' => false, 'message' => 'Presence storage is not ready.']);
}
