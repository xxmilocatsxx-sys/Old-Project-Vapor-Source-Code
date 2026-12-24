<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}

function vapor_friends_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$myId = (int)$_SESSION['id'];
$error = '';
$notice = '';
if (empty($_SESSION['friends_csrf'])) {
    $_SESSION['friends_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $action = (string)($_POST['action'] ?? '');
    $friendId = filter_var($_POST['friend_id'] ?? null, FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION['friends_csrf'], $token)) {
        $error = 'Your session check expired. Reload the page and try again.';
    } elseif (!$friendId || $friendId < 1 || $friendId === $myId) {
        $error = 'That account could not be selected.';
    } else {
        $low = min($myId, $friendId);
        $high = max($myId, $friendId);
        try {
            $checkUser = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
            $checkUser->execute([':id' => $friendId]);
            if (!$checkUser->fetchColumn()) {
                $error = 'That player could not be found.';
            } else {
                $blockCheck = $pdo->prepare('SELECT id FROM user_blocks WHERE (blocker_id = :me AND blocked_id = :them) OR (blocker_id = :them2 AND blocked_id = :me2) LIMIT 1');
                $blockCheck->execute([':me' => $myId, ':them' => $friendId, ':them2' => $friendId, ':me2' => $myId]);
                if ($blockCheck->fetchColumn()) {
                    $error = 'This friend action is unavailable because one of you has blocked the other.';
                } else {
                $find = $pdo->prepare('SELECT id, requester_id, status FROM friendships WHERE user_low_id = :low AND user_high_id = :high LIMIT 1');
                $find->execute([':low' => $low, ':high' => $high]);
                $relationship = $find->fetch(PDO::FETCH_ASSOC);

                if ($action === 'add') {
                    if ($relationship) {
                        if ($relationship['status'] === 'pending' && (int)$relationship['requester_id'] !== $myId) {
                            $accept = $pdo->prepare("UPDATE friendships SET status = 'accepted' WHERE id = :id");
                            $accept->execute([':id' => $relationship['id']]);
                            $notice = 'Friend request accepted.';
                            $notify = $pdo->prepare("INSERT INTO notifications (recipient_id, actor_id, type, message, target_url, created_at) VALUES (:recipient, :actor, 'friend_accepted', :message, :url, NOW())");
                            $notify->execute([':recipient' => (int)$relationship['requester_id'], ':actor' => $myId, ':message' => 'accepted your friend request.', ':url' => '/profile.php?user=' . rawurlencode((string)($_SESSION['username'] ?? ''))]);
                        } else {
                            $error = $relationship['status'] === 'accepted' ? 'You are already friends.' : 'A friend request is already pending.';
                        }
                    } else {
                        $privacy = $pdo->prepare('SELECT allow_friend_requests FROM user_settings WHERE user_id = :id LIMIT 1');
                        $privacy->execute([':id' => $friendId]);
                        $requestSetting = $privacy->fetchColumn();
                        if ($requestSetting !== false && (int)$requestSetting !== 1) {
                            $error = 'This player is not accepting new friend requests.';
                        } else {
                        $insert = $pdo->prepare("INSERT INTO friendships (user_low_id, user_high_id, requester_id, status) VALUES (:low, :high, :requester, 'pending')");
                        $insert->execute([':low' => $low, ':high' => $high, ':requester' => $myId]);
                        $notice = 'Friend request sent.';
                        $notify = $pdo->prepare("INSERT INTO notifications (recipient_id, actor_id, type, message, target_url, created_at) VALUES (:recipient, :actor, 'friend_request', :message, :url, NOW())");
                        $notify->execute([':recipient' => (int)$friendId, ':actor' => $myId, ':message' => 'sent you a friend request.', ':url' => '/friends.php']);
                        }
                    }
                } elseif ($action === 'remove' && $relationship) {
                    $delete = $pdo->prepare('DELETE FROM friendships WHERE id = :id');
                    $delete->execute([':id' => $relationship['id']]);
                    $notice = 'Friendship or request removed.';
                } elseif ($action === 'accept' && $relationship && $relationship['status'] === 'pending' && (int)$relationship['requester_id'] !== $myId) {
                    $accept = $pdo->prepare("UPDATE friendships SET status = 'accepted' WHERE id = :id");
                    $accept->execute([':id' => $relationship['id']]);
                    $notice = 'Friend request accepted.';
                    $notify = $pdo->prepare("INSERT INTO notifications (recipient_id, actor_id, type, message, target_url, created_at) VALUES (:recipient, :actor, 'friend_accepted', :message, :url, NOW())");
                    $notify->execute([':recipient' => (int)$relationship['requester_id'], ':actor' => $myId, ':message' => 'accepted your friend request.', ':url' => '/profile.php?user=' . rawurlencode((string)($_SESSION['username'] ?? ''))]);
                } else {
                    $error = 'That friend action is no longer available.';
                }
                }
            }
        } catch (PDOException $e) {
            error_log('Project Vapor friends error: ' . $e->getMessage());
            $error = 'Friends are temporarily unavailable. Make sure SQL/friends_system.sql has been run.';
        }
    }
    $_SESSION['friends_csrf'] = bin2hex(random_bytes(32));
}

try {
    $friendsStmt = $pdo->prepare("SELECT u.id, u.username, f.updated_at FROM friendships f JOIN users u ON u.id = IF(f.user_low_id = :my_id, f.user_high_id, f.user_low_id) WHERE (f.user_low_id = :my_id2 OR f.user_high_id = :my_id3) AND f.status = 'accepted' ORDER BY u.username");
    $friendsStmt->execute([':my_id' => $myId, ':my_id2' => $myId, ':my_id3' => $myId]);
    $friends = $friendsStmt->fetchAll(PDO::FETCH_ASSOC);

    $incomingStmt = $pdo->prepare("SELECT f.id AS friendship_id, u.id, u.username, f.created_at FROM friendships f JOIN users u ON u.id = f.requester_id WHERE (f.user_low_id = :low OR f.user_high_id = :high) AND f.status = 'pending' AND f.requester_id <> :requester ORDER BY f.created_at DESC");
    $incomingStmt->execute([':low' => $myId, ':high' => $myId, ':requester' => $myId]);
    $incoming = $incomingStmt->fetchAll(PDO::FETCH_ASSOC);

    $outgoingStmt = $pdo->prepare("SELECT u.id, u.username, f.created_at FROM friendships f JOIN users u ON u.id = IF(f.user_low_id = :my_id, f.user_high_id, f.user_low_id) WHERE (f.user_low_id = :my_id2 OR f.user_high_id = :my_id3) AND f.status = 'pending' AND f.requester_id = :requester ORDER BY f.created_at DESC");
    $outgoingStmt->execute([':my_id' => $myId, ':my_id2' => $myId, ':my_id3' => $myId, ':requester' => $myId]);
    $outgoing = $outgoingStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Project Vapor friends list error: ' . $e->getMessage());
    $friends = $incoming = $outgoing = [];
    $error = 'Friends storage is not ready. Run SQL/friends_system.sql in your Project Vapor database.';
}

$csrf = vapor_friends_escape($_SESSION['friends_csrf']);
include __DIR__ . '/global.php';
?>
<main class="page-shell">
  <section class="friends-heading">
    <div><p class="eyebrow">COMMUNITY</p><h1>Friends</h1><p>Connect with other Project Vapor players.</p></div>
    <a class="button button-outline" href="/browse/">Browse players</a>
  </section>
  <?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?php echo vapor_friends_escape($error); ?></div><?php endif; ?>
  <?php if ($notice !== ''): ?><div class="notice notice-success" role="status"><?php echo vapor_friends_escape($notice); ?></div><?php endif; ?>

  <section class="panel friend-section">
    <div class="section-title"><h2>Friend requests</h2><span><?php echo count($incoming); ?></span></div>
    <?php if (!$incoming): ?><p class="empty-copy">No new friend requests.</p><?php else: ?>
      <?php foreach ($incoming as $person): ?>
        <div class="friend-row">
          <div class="friend-avatar"><?php echo vapor_friends_escape(strtoupper(substr($person['username'], 0, 1))); ?></div>
          <div class="friend-person"><a href="/profile.php?user=<?php echo rawurlencode($person['username']); ?>"><?php echo vapor_friends_escape($person['username']); ?></a><small>Wants to be your friend</small></div>
          <form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="friend_id" value="<?php echo (int)$person['id']; ?>"><button class="button button-primary" name="action" value="accept">Accept</button></form>
          <form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="friend_id" value="<?php echo (int)$person['id']; ?>"><button class="button button-outline" name="action" value="remove">Ignore</button></form>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="panel friend-section">
    <div class="section-title"><h2>Your friends</h2><span><?php echo count($friends); ?></span></div>
    <?php if (!$friends): ?><p class="empty-copy">You haven't added any friends yet. Visit a player's profile to connect.</p><?php else: ?>
      <div class="friend-grid">
      <?php foreach ($friends as $person): ?>
        <article class="friend-card"><div class="friend-avatar large"><?php echo vapor_friends_escape(strtoupper(substr($person['username'], 0, 1))); ?></div><a href="/profile.php?user=<?php echo rawurlencode($person['username']); ?>"><?php echo vapor_friends_escape($person['username']); ?></a><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="friend_id" value="<?php echo (int)$person['id']; ?>"><button class="button button-outline" name="action" value="remove">Remove friend</button></form></article>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel friend-section">
    <div class="section-title"><h2>Sent requests</h2><span><?php echo count($outgoing); ?></span></div>
    <?php if (!$outgoing): ?><p class="empty-copy">You don't have any pending sent requests.</p><?php else: ?>
      <?php foreach ($outgoing as $person): ?><div class="friend-row"><div class="friend-avatar"><?php echo vapor_friends_escape(strtoupper(substr($person['username'], 0, 1))); ?></div><div class="friend-person"><a href="/profile.php?user=<?php echo rawurlencode($person['username']); ?>"><?php echo vapor_friends_escape($person['username']); ?></a><small>Request pending</small></div><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="friend_id" value="<?php echo (int)$person['id']; ?>"><button class="button button-outline" name="action" value="remove">Cancel</button></form></div><?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
<style>
.friends-heading{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:18px}.friends-heading h1{margin:0;color:#183b63;font-size:clamp(29px,5vw,38px)}.friends-heading p{color:#65758b;margin:4px 0 0}.friends-heading .eyebrow{font-size:12px;letter-spacing:1.4px;font-weight:850;color:#1769c2;margin:0}.friend-section{padding:20px;margin-top:16px}.section-title{display:flex;align-items:center;gap:10px;margin-bottom:12px}.section-title h2{font-size:20px;color:#183b63;margin:0}.section-title span{background:#eaf3ff;color:#1769c2;border-radius:20px;padding:2px 9px;font-weight:800;font-size:13px}.empty-copy{color:#718198;margin:8px 0}.friend-row{display:flex;align-items:center;gap:12px;padding:12px 0;border-top:1px solid #edf1f6;flex-wrap:wrap}.friend-avatar{width:42px;height:42px;display:grid;place-items:center;border-radius:11px;background:#dceafa;color:#1769c2;font-weight:850;font-size:19px;flex:none}.friend-person{flex:1;min-width:100px}.friend-person a,.friend-card>a{font-weight:800;color:#24476d}.friend-person small{display:block;color:#718198}.friend-row form{margin:0}.friend-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px}.friend-card{border:1px solid #e4ebf3;border-radius:12px;padding:15px;display:flex;flex-direction:column;align-items:center;gap:9px;text-align:center}.friend-avatar.large{width:58px;height:58px;font-size:24px}.friend-card form{width:100%}.friend-card button{width:100%}.notice{padding:12px 14px;border-radius:10px;margin:12px 0}.notice-error{background:#fff0f0;color:#9a2525;border:1px solid #f2caca}.notice-success{background:#eefaf2;color:#176b39;border:1px solid #c8ebd3}
@media(max-width:600px){.friends-heading{align-items:flex-start;flex-direction:column}.friend-section{padding:16px}.friend-row form button{padding:8px 11px;font-size:13px}}
</style>
<?php include __DIR__ . '/footer.php'; ?>
