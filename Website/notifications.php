<?php
session_start();
require_once __DIR__ . '/db.php';
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}
function vapor_notifications_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$myId = (int)$_SESSION['id'];
$error = '';
if (empty($_SESSION['notifications_csrf'])) $_SESSION['notifications_csrf'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['notifications_csrf'], $token)) {
        $error = 'Your session check expired. Reload and try again.';
    } else {
        try {
            $mark = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE recipient_id = :id AND is_read = 0');
            $mark->execute([':id' => $myId]);
            header('Location: /notifications.php?read=1');
            exit;
        } catch (PDOException $e) {
            error_log('Project Vapor notifications update error: ' . $e->getMessage());
            $error = 'Notifications are not ready yet. Apply SQL/notifications_system.sql after the site build is complete.';
        }
    }
    $_SESSION['notifications_csrf'] = bin2hex(random_bytes(32));
}
$notifications = [];
try {
    $stmt = $pdo->prepare('SELECT n.id, n.type, n.message, n.target_url, n.created_at, n.is_read, u.username FROM notifications n LEFT JOIN users u ON u.id = n.actor_id WHERE n.recipient_id = :id ORDER BY n.created_at DESC, n.id DESC LIMIT 100');
    $stmt->execute([':id' => $myId]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Project Vapor notifications list error: ' . $e->getMessage());
    $error = 'Notifications are not ready yet. Apply SQL/notifications_system.sql after the site build is complete.';
}
$csrf = vapor_notifications_escape($_SESSION['notifications_csrf']);
include __DIR__ . '/global.php';
?>
<main class="page-shell">
  <section class="notifications-heading"><div><p class="eyebrow">COMMUNITY</p><h1>Notifications</h1><p>Friend requests, accepted requests, and new messages.</p></div>
  <?php if ($notifications): ?><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><button class="button button-outline" type="submit">Mark all as read</button></form><?php endif; ?></section>
  <?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?php echo vapor_notifications_escape($error); ?></div><?php endif; ?>
  <?php if (isset($_GET['read'])): ?><div class="notice notice-success" role="status">All notifications marked as read.</div><?php endif; ?>
  <section class="panel notification-list">
    <?php if (!$notifications): ?><div class="notification-empty"><h2>You're all caught up!</h2><p>New activity will appear here.</p></div><?php else: ?>
      <?php foreach ($notifications as $item): ?>
        <?php $actor = $item['username'] ?: 'A player'; $target = (string)$item['target_url']; if ($target === '' || $target[0] !== '/' || str_starts_with($target, '//')) $target = '/'; ?>
        <a class="notification-item <?php echo (int)$item['is_read'] === 0 ? 'unread' : ''; ?>" href="<?php echo vapor_notifications_escape($target); ?>">
          <span class="notification-avatar"><?php echo vapor_notifications_escape(strtoupper(substr($actor, 0, 1))); ?></span>
          <span class="notification-copy"><strong><?php echo vapor_notifications_escape($actor); ?></strong> <?php echo vapor_notifications_escape($item['message']); ?><small><?php echo vapor_notifications_escape(date('M j, Y · g:i a', strtotime($item['created_at']))); ?></small></span>
          <?php if ((int)$item['is_read'] === 0): ?><span class="unread-dot" aria-label="Unread"></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
<style>
.notifications-heading{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:18px}.notifications-heading h1{margin:0;color:#183b63;font-size:clamp(29px,5vw,38px)}.notifications-heading p{color:#65758b;margin:4px 0 0}.notifications-heading .eyebrow{font-size:12px;letter-spacing:1.4px;font-weight:850;color:#1769c2;margin:0}.notification-list{overflow:hidden}.notification-item{display:flex;align-items:center;gap:13px;padding:15px 18px;border-bottom:1px solid #edf1f6;color:#30445d}.notification-item:last-child{border-bottom:0}.notification-item:hover,.notification-item.unread{background:#f0f6ff;text-decoration:none}.notification-avatar{width:42px;height:42px;border-radius:12px;background:#dceafa;color:#1769c2;display:grid;place-items:center;font-weight:850;flex:none}.notification-copy{flex:1;min-width:0}.notification-copy strong{color:#183b63}.notification-copy small{display:block;color:#718198;margin-top:3px}.unread-dot{width:9px;height:9px;border-radius:50%;background:#1769c2;flex:none}.notification-empty{text-align:center;padding:55px 18px;color:#718198}.notification-empty h2{color:#183b63;margin:0 0 5px}.notification-empty p{margin:0}.notice{padding:12px 14px;border-radius:10px;margin:12px 0}.notice-error{background:#fff0f0;color:#9a2525;border:1px solid #f2caca}.notice-success{background:#eefaf2;color:#176b39;border:1px solid #c8ebd3}@media(max-width:600px){.notifications-heading{align-items:flex-start;flex-direction:column}}
</style>
<?php include __DIR__ . '/footer.php'; ?>
