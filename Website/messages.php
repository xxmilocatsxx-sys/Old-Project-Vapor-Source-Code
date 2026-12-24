<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}

function vapor_messages_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$myId = (int)$_SESSION['id'];
$error = '';
$notice = '';
$selectedId = filter_var($_GET['with'] ?? null, FILTER_VALIDATE_INT);
$selectedId = ($selectedId && $selectedId > 0 && $selectedId !== $myId) ? (int)$selectedId : 0;

if (empty($_SESSION['messages_csrf'])) {
    $_SESSION['messages_csrf'] = bin2hex(random_bytes(32));
}

function vapor_messages_accepts_messages(PDO $pdo, int $recipientId): bool {
    $stmt = $pdo->prepare('SELECT allow_messages FROM user_settings WHERE user_id = :id LIMIT 1');
    $stmt->execute([':id' => $recipientId]);
    $setting = $stmt->fetchColumn();
    return $setting === false || (int)$setting === 1;
}

function vapor_messages_are_friends(PDO $pdo, int $myId, int $otherId): bool {
    $blocked = $pdo->prepare('SELECT id FROM user_blocks WHERE (blocker_id = :me AND blocked_id = :other) OR (blocker_id = :other2 AND blocked_id = :me2) LIMIT 1');
    $blocked->execute([':me' => $myId, ':other' => $otherId, ':other2' => $otherId, ':me2' => $myId]);
    if ($blocked->fetchColumn()) return false;
    $low = min($myId, $otherId);
    $high = max($myId, $otherId);
    $stmt = $pdo->prepare("SELECT id FROM friendships WHERE user_low_id = :low AND user_high_id = :high AND status = 'accepted' LIMIT 1");
    $stmt->execute([':low' => $low, ':high' => $high]);
    return (bool)$stmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $recipientId = filter_var($_POST['recipient_id'] ?? null, FILTER_VALIDATE_INT);
    $body = trim((string)($_POST['message'] ?? ''));

    if (!hash_equals($_SESSION['messages_csrf'], $token)) {
        $error = 'Your session check expired. Reload the page and try again.';
    } elseif (!$recipientId || $recipientId < 1 || $recipientId === $myId) {
        $error = 'Choose a valid player.';
    } elseif ($body === '' || preg_match_all('/./us', $body, $messageChars) > 1000) {
        $error = 'Messages must contain 1–1000 characters.';
    } else {
        try {
            if (!vapor_messages_are_friends($pdo, $myId, (int)$recipientId)) {
                $error = 'You can only message players who are your friends.';
            } elseif (!vapor_messages_accepts_messages($pdo, (int)$recipientId)) {
                $error = 'This player is not accepting new messages.';
            } else {
                $insert = $pdo->prepare('INSERT INTO messages (sender_id, recipient_id, message, created_at, is_read) VALUES (:sender, :recipient, :message, NOW(), 0)');
                $insert->execute([':sender' => $myId, ':recipient' => (int)$recipientId, ':message' => $body]);
                $senderName = (string)($_SESSION['username'] ?? 'A friend');
                $notify = $pdo->prepare("INSERT INTO notifications (recipient_id, actor_id, type, message, target_url, created_at) VALUES (:recipient, :actor, 'new_message', :message, :url, NOW())");
                $notify->execute([':recipient' => (int)$recipientId, ':actor' => $myId, ':message' => 'sent you a message.', ':url' => '/messages.php?with=' . $myId]);
                header('Location: /messages.php?with=' . (int)$recipientId . '#conversation');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Project Vapor message send error: ' . $e->getMessage());
            $error = 'Messaging storage is not ready. The messages SQL setup is still required.';
        }
    }
    $_SESSION['messages_csrf'] = bin2hex(random_bytes(32));
    $selectedId = (int)($recipientId ?: 0);
}

$conversations = [];
$messages = [];
$selectedUser = null;

try {
    $list = $pdo->prepare("
        SELECT u.id, u.username, MAX(m.created_at) AS last_message,
               SUM(CASE WHEN m.recipient_id = :me_unread AND m.is_read = 0 THEN 1 ELSE 0 END) AS unread_count
        FROM messages m
        JOIN users u ON u.id = CASE WHEN m.sender_id = :me_sender THEN m.recipient_id ELSE m.sender_id END
        WHERE m.sender_id = :me_from OR m.recipient_id = :me_to
        GROUP BY u.id, u.username
        ORDER BY last_message DESC
    ");
    $list->execute([':me_unread' => $myId, ':me_sender' => $myId, ':me_from' => $myId, ':me_to' => $myId]);
    $conversations = $list->fetchAll(PDO::FETCH_ASSOC);

    if ($selectedId > 0) {
        if (!vapor_messages_are_friends($pdo, $myId, $selectedId)) {
            $error = 'You can only open conversations with friends.';
            $selectedId = 0;
        } else {
            $userStmt = $pdo->prepare('SELECT id, username FROM users WHERE id = :id LIMIT 1');
            $userStmt->execute([':id' => $selectedId]);
            $selectedUser = $userStmt->fetch(PDO::FETCH_ASSOC);
            if (!$selectedUser) {
                $selectedId = 0;
            } else {
                $read = $pdo->prepare('UPDATE messages SET is_read = 1 WHERE sender_id = :sender AND recipient_id = :recipient AND is_read = 0');
                $read->execute([':sender' => $selectedId, ':recipient' => $myId]);
                $thread = $pdo->prepare('SELECT id, sender_id, recipient_id, message, created_at FROM messages WHERE (sender_id = :me_sent AND recipient_id = :other_received) OR (sender_id = :other_sent AND recipient_id = :me_received) ORDER BY created_at ASC, id ASC LIMIT 200');
                $thread->execute([':me_sent' => $myId, ':other_received' => $selectedId, ':other_sent' => $selectedId, ':me_received' => $myId]);
                $messages = $thread->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    }
} catch (PDOException $e) {
    error_log('Project Vapor messages list error: ' . $e->getMessage());
    $error = 'Messaging is not ready yet. Apply SQL/messages_system.sql after the rest of the site is complete.';
    $conversations = $messages = [];
}

$csrf = vapor_messages_escape($_SESSION['messages_csrf']);
include __DIR__ . '/global.php';
?>
<main class="page-shell">
  <section class="messages-heading">
    <div><p class="eyebrow">COMMUNITY</p><h1>Messages</h1><p>Private conversations with your friends.</p></div>
    <a class="button button-outline" href="/friends.php">View friends</a>
  </section>
  <?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?php echo vapor_messages_escape($error); ?></div><?php endif; ?>
  <?php if ($notice !== ''): ?><div class="notice notice-success" role="status"><?php echo vapor_messages_escape($notice); ?></div><?php endif; ?>
  <div class="messages-layout">
    <aside class="panel inbox-panel">
      <div class="inbox-title">Inbox</div>
      <?php if (!$conversations): ?><p class="empty-copy">No conversations yet. Add a friend to start chatting.</p><?php else: ?>
        <?php foreach ($conversations as $conversation): ?>
          <a class="conversation-link <?php echo $selectedId === (int)$conversation['id'] ? 'active' : ''; ?>" href="/messages.php?with=<?php echo (int)$conversation['id']; ?>">
            <span class="message-avatar"><?php echo vapor_messages_escape(strtoupper(substr($conversation['username'], 0, 1))); ?></span>
            <span class="conversation-name"><?php echo vapor_messages_escape($conversation['username']); ?><small><?php echo vapor_messages_escape(date('M j, g:i a', strtotime($conversation['last_message']))); ?></small></span>
            <?php if ((int)$conversation['unread_count'] > 0): ?><span class="unread-count"><?php echo (int)$conversation['unread_count']; ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </aside>
    <section class="panel thread-panel" id="conversation">
      <?php if (!$selectedUser): ?>
        <div class="thread-empty"><div class="empty-icon">✉</div><h2>Your messages</h2><p>Choose a conversation from your inbox to read and reply.</p></div>
      <?php else: ?>
        <header class="thread-header"><span class="message-avatar"><?php echo vapor_messages_escape(strtoupper(substr($selectedUser['username'], 0, 1))); ?></span><div><strong><?php echo vapor_messages_escape($selectedUser['username']); ?></strong><small>Friend</small></div><a href="/profile.php?user=<?php echo rawurlencode($selectedUser['username']); ?>">View profile</a></header>
        <div class="message-history">
          <?php if (!$messages): ?><p class="empty-copy">This is the beginning of your conversation.</p><?php endif; ?>
          <?php foreach ($messages as $message): ?>
            <article class="message-bubble <?php echo (int)$message['sender_id'] === $myId ? 'mine' : 'theirs'; ?>">
              <p><?php echo nl2br(vapor_messages_escape($message['message'])); ?></p>
              <time><?php echo vapor_messages_escape(date('M j, g:i a', strtotime($message['created_at']))); ?></time>
            </article>
          <?php endforeach; ?>
        </div>
        <form class="message-compose" method="post">
          <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
          <input type="hidden" name="recipient_id" value="<?php echo (int)$selectedUser['id']; ?>">
          <label class="sr-only" for="message-text">Write a message</label>
          <textarea id="message-text" name="message" maxlength="1000" rows="3" placeholder="Write a message..." required></textarea>
          <button class="button button-primary" type="submit">Send</button>
        </form>
      <?php endif; ?>
    </section>
  </div>
</main>
<style>
.messages-heading{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:18px}.messages-heading h1{margin:0;color:#183b63;font-size:clamp(29px,5vw,38px)}.messages-heading p{color:#65758b;margin:4px 0 0}.messages-heading .eyebrow{font-size:12px;letter-spacing:1.4px;font-weight:850;color:#1769c2;margin:0}.messages-layout{display:grid;grid-template-columns:minmax(230px,310px) minmax(0,1fr);gap:16px;align-items:stretch}.inbox-panel,.thread-panel{overflow:hidden;min-height:510px}.inbox-title{font-weight:850;color:#183b63;padding:17px 18px;border-bottom:1px solid #e8eef5}.conversation-link{display:flex;align-items:center;gap:10px;padding:13px 14px;border-bottom:1px solid #edf1f6;color:#243c58}.conversation-link:hover,.conversation-link.active{background:#edf5ff;text-decoration:none}.message-avatar{width:40px;height:40px;border-radius:11px;background:#dceafa;color:#1769c2;display:grid;place-items:center;font-weight:850;flex:none}.conversation-name{font-weight:800;min-width:0;flex:1}.conversation-name small,.thread-header small{display:block;color:#718198;font-weight:500;font-size:12px}.unread-count{background:#1769c2;color:white;border-radius:20px;padding:2px 8px;font-size:12px;font-weight:800}.thread-panel{display:flex;flex-direction:column}.thread-header{display:flex;align-items:center;gap:11px;padding:14px 18px;border-bottom:1px solid #e8eef5}.thread-header>div{flex:1}.thread-header strong{color:#183b63}.thread-header>a{font-size:13px;font-weight:700}.message-history{padding:18px;display:flex;flex-direction:column;gap:10px;flex:1;overflow:auto;max-height:390px}.message-bubble{max-width:min(78%,520px);padding:10px 13px;border-radius:13px}.message-bubble p{margin:0;overflow-wrap:anywhere}.message-bubble time{display:block;font-size:11px;opacity:.7;margin-top:5px}.message-bubble.mine{align-self:flex-end;background:#1769c2;color:#fff;border-bottom-right-radius:4px}.message-bubble.theirs{align-self:flex-start;background:#edf2f8;color:#26384e;border-bottom-left-radius:4px}.message-compose{display:flex;gap:10px;padding:14px;border-top:1px solid #e8eef5;align-items:flex-end}.message-compose textarea{flex:1;min-width:0;resize:vertical;border:1px solid #cbd8e7;border-radius:10px;padding:11px;font:inherit}.thread-empty{margin:auto;text-align:center;padding:35px;color:#718198}.thread-empty h2{color:#183b63;margin:10px 0 4px}.empty-icon{font-size:38px;color:#1769c2}.empty-copy{color:#718198;padding:10px 14px}.notice{padding:12px 14px;border-radius:10px;margin:12px 0}.notice-error{background:#fff0f0;color:#9a2525;border:1px solid #f2caca}.notice-success{background:#eefaf2;color:#176b39;border:1px solid #c8ebd3}.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
@media(max-width:720px){.messages-layout{grid-template-columns:1fr}.inbox-panel{min-height:0;max-height:260px;overflow:auto}.thread-panel{min-height:420px}.messages-heading{align-items:flex-start;flex-direction:column}.message-compose{flex-direction:column;align-items:stretch}.message-compose button{align-self:flex-end}}
</style>
<?php include __DIR__ . '/footer.php'; ?>
