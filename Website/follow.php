<?php
session_start();
require_once __DIR__ . '/db.php';
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) { header('Location: /login/'); exit; }
$myId = (int)$_SESSION['id'];
$targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
$action = (string)($_POST['action'] ?? '');
$token = (string)($_POST['csrf_token'] ?? '');
if (empty($_SESSION['follow_csrf']) || !hash_equals($_SESSION['follow_csrf'], $token) || !$targetId || $targetId < 1 || $targetId === $myId || !in_array($action, ['follow','unfollow'], true)) {
    header('Location: /profile.php'); exit;
}
try {
    $blocked = $pdo->prepare('SELECT id FROM user_blocks WHERE (blocker_id = :me AND blocked_id = :them) OR (blocker_id = :them2 AND blocked_id = :me2) LIMIT 1');
    $blocked->execute([':me'=>$myId, ':them'=>$targetId, ':them2'=>$targetId, ':me2'=>$myId]);
    if (!$blocked->fetchColumn()) {
        if ($action === 'follow') {
            $exists = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
            $exists->execute([':id'=>$targetId]);
            if ($exists->fetchColumn()) {
                $insert = $pdo->prepare('INSERT IGNORE INTO follows (follower_id, followed_id, created_at) VALUES (:me, :them, NOW())');
                $insert->execute([':me'=>$myId, ':them'=>$targetId]);
            }
        } else {
            $delete = $pdo->prepare('DELETE FROM follows WHERE follower_id = :me AND followed_id = :them');
            $delete->execute([':me'=>$myId, ':them'=>$targetId]);
        }
    }
} catch (PDOException $e) {
    error_log('Project Vapor follow action error: ' . $e->getMessage());
}
$target = '';
try { $name = $pdo->prepare('SELECT username FROM users WHERE id = :id LIMIT 1'); $name->execute([':id'=>$targetId]); $target = (string)$name->fetchColumn(); } catch (PDOException $e) {}
header('Location: ' . ($target !== '' ? '/profile.php?user=' . rawurlencode($target) : '/browse/'));
exit;
