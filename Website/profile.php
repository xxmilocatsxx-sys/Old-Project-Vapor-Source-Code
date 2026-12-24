<?php
session_start();
require_once __DIR__ . '/db.php';

function vapor_profile_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$requestedUsername = trim((string)($_GET['user'] ?? ''));
$isOwnProfile = false;
if ($requestedUsername === '' && !empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    $requestedUsername = (string)($_SESSION['username'] ?? '');
    $isOwnProfile = true;
}

$errorMessage = '';
$successMessage = '';
if (!empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    if (empty($_SESSION['profile_csrf'])) $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
    if (empty($_SESSION['friends_csrf'])) $_SESSION['friends_csrf'] = bin2hex(random_bytes(32));
    if (empty($_SESSION['block_csrf'])) $_SESSION['block_csrf'] = bin2hex(random_bytes(32));
    if (empty($_SESSION['follow_csrf'])) $_SESSION['follow_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    $token = (string)($_POST['csrf_token'] ?? '');
    $bio = trim((string)($_POST['bio'] ?? ''));
    $displayName = trim((string)($_POST['display_name'] ?? ''));
    if (empty($_SESSION['profile_csrf']) || !hash_equals($_SESSION['profile_csrf'], $token)) {
        $errorMessage = 'Your session check expired. Reload the page and try again.';
    } elseif (preg_match_all('/./us', $bio, $bioCharacters) === false || count($bioCharacters[0]) > 500) {
        $errorMessage = 'Your description must be 500 characters or fewer.';
    } elseif (preg_match_all('/./us', $displayName, $displayNameCharacters) === false || count($displayNameCharacters[0]) > 30) {
        $errorMessage = 'Your display name must be 30 characters or fewer.';
    } elseif (preg_match('/[<>]/', $displayName)) {
        $errorMessage = 'Display names cannot contain angle brackets.';
    } else {
        try {
            $saveBio = $pdo->prepare('UPDATE users SET bio = :bio, display_name = :display_name WHERE id = :id');
            $saveBio->execute([':bio' => $bio, ':display_name' => $displayName, ':id' => (int)$_SESSION['id']]);
            $successMessage = 'Your profile details have been saved.';
        } catch (PDOException $e) {
            error_log('Project Vapor profile update error: ' . $e->getMessage());
            $errorMessage = 'Profile editing is not ready. Run SQL/profile_social_system.sql, then try again.';
        }
    }
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

$user = null;
$isOnline = false;
$profileEquippedItems = [];
$previousUsernames = [];
$followerCount = 0;
$followingCount = 0;
$friendCount = 0;
$isFollowing = false;
if ($requestedUsername !== '') {
    try {
        $stmt = $pdo->prepare('SELECT u.id, u.username, u.display_name, u.bio, u.created_at, u.is_admin, u.is_verified, a.skin_color, a.shirt_color, a.pants_color, a.face_style, p.last_seen FROM users u LEFT JOIN avatar_looks a ON a.user_id = u.id LEFT JOIN player_presence p ON p.user_id = u.id WHERE u.username = :username LIMIT 1');
        $stmt->execute([':username' => $requestedUsername]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($user) {
            try {
                $privacyStmt = $pdo->prepare("SELECT profile_visibility FROM user_settings WHERE user_id = :id LIMIT 1");
                $privacyStmt->execute([':id' => (int)$user['id']]);
                $visibility = (string)($privacyStmt->fetchColumn() ?: 'public');
                $viewerIsOwner = !empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true && (int)($_SESSION['id'] ?? 0) === (int)$user['id'];
                if (!$viewerIsOwner && $visibility === 'private') {
                    $user = null;
                } elseif (!$viewerIsOwner && $visibility === 'friends') {
                    $viewerId = (int)($_SESSION['id'] ?? 0);
                    $low = min($viewerId, (int)$user['id']);
                    $high = max($viewerId, (int)$user['id']);
                    $friendCheck = $pdo->prepare("SELECT id FROM friendships WHERE user_low_id = :low AND user_high_id = :high AND status = 'accepted' LIMIT 1");
                    $friendCheck->execute([':low' => $low, ':high' => $high]);
                    if ($viewerId < 1 || !$friendCheck->fetchColumn()) $user = null;
                }
            } catch (PDOException $privacyError) {
                error_log('Project Vapor profile privacy lookup error: ' . $privacyError->getMessage());
            }
        }
        if ($user && !empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
            $isOwnProfile = (string)($_SESSION['id'] ?? '') === (string)$user['id'];
        }
        if ($user) {
            try {
                $historyStmt = $pdo->prepare('SELECT old_username, changed_at FROM username_history WHERE user_id = :user_id ORDER BY changed_at DESC, id DESC LIMIT 20');
                $historyStmt->execute([':user_id' => (int)$user['id']]);
                $previousUsernames = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $historyError) {
                error_log('Project Vapor username history lookup error: ' . $historyError->getMessage());
            }
        }
        if ($user) {
            try {
                $socialCounts = $pdo->prepare('SELECT (SELECT COUNT(*) FROM follows WHERE followed_id = :followers) AS followers, (SELECT COUNT(*) FROM follows WHERE follower_id = :following) AS following, (SELECT COUNT(*) FROM friendships WHERE (user_low_id = :friend_low OR user_high_id = :friend_high) AND status = \'accepted\') AS friends');
                $socialCounts->execute([':followers' => (int)$user['id'], ':following' => (int)$user['id'], ':friend_low' => (int)$user['id'], ':friend_high' => (int)$user['id']]);
                $socialStats = $socialCounts->fetch(PDO::FETCH_ASSOC) ?: [];
                $followerCount = (int)($socialStats['followers'] ?? 0);
                $followingCount = (int)($socialStats['following'] ?? 0);
                $friendCount = (int)($socialStats['friends'] ?? 0);
                if (!empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true && !$isOwnProfile) {
                    $followCheck = $pdo->prepare('SELECT id FROM follows WHERE follower_id = :me AND followed_id = :them LIMIT 1');
                    $followCheck->execute([':me' => (int)$_SESSION['id'], ':them' => (int)$user['id']]);
                    $isFollowing = (bool)$followCheck->fetchColumn();
                }
            } catch (PDOException $socialError) {
                error_log('Project Vapor profile social stats error: ' . $socialError->getMessage());
            }
            try {
                $itemsStmt = $pdo->prepare('SELECT c.item_code, c.item_name, c.icon_text FROM avatar_equipped_items e JOIN avatar_catalog_items c ON c.id = e.item_id WHERE e.user_id = :user_id ORDER BY e.slot_name');
                $itemsStmt->execute([':user_id' => (int)$user['id']]);
                $profileEquippedItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $itemError) {
                error_log('Project Vapor profile accessory load error: ' . $itemError->getMessage());
            }
        }
        if ($user && !empty($user['last_seen'])) {
            $lastSeen = strtotime((string)$user['last_seen']);
            $isOnline = $lastSeen !== false && $lastSeen >= (time() - 300);
        }
    } catch (PDOException $e) {
        error_log('Project Vapor profile error: ' . $e->getMessage());
        $errorMessage = 'Profiles are temporarily unavailable. Run SQL/profile_social_system.sql if this is a new setup.';
    }
}

include __DIR__ . '/global.php';
?>
<main class="page-shell">
  <?php if ($errorMessage !== ''): ?>
    <section class="panel profile-message" role="alert"><h1>Profile unavailable</h1><p><?php echo vapor_profile_escape($errorMessage); ?></p></section>
  <?php elseif (!$user): ?>
    <section class="panel profile-message"><div class="profile-avatar">?</div><h1>Profile not found</h1><p>We couldn't find that Project Vapor account.</p><a class="button button-primary" href="/browse/">Browse Project Vapor</a></section>
  <?php else: ?>
    <section class="panel profile-hero">
      <div class="profile-avatar profile-avatar-preview" aria-hidden="true">
          <?php foreach ($profileEquippedItems as $profileItem): ?>
            <?php
              $profileAccessoryClasses = ['classic_blue_cap'=>'mini-cap','golden_crown'=>'mini-crown','retro_headphones'=>'mini-headphones','square_shades'=>'mini-shades'];
              $profileAccessoryClass = $profileAccessoryClasses[$profileItem['item_code']] ?? 'mini-accessory-generic';
            ?>
            <span class="mini-accessory <?php echo vapor_profile_escape($profileAccessoryClass); ?>" title="<?php echo vapor_profile_escape($profileItem['item_name']); ?>"><?php echo vapor_profile_escape($profileItem['icon_text']); ?></span>
          <?php endforeach; ?>
          <span class="mini-head" style="background:<?php echo vapor_profile_escape($user['skin_color'] ?: '#F2C9A5'); ?>"><i></i></span>
          <span class="mini-body" style="background:<?php echo vapor_profile_escape($user['shirt_color'] ?: '#2878C8'); ?>"></span>
          <span class="mini-legs" style="background:<?php echo vapor_profile_escape($user['pants_color'] ?: '#354B70'); ?>"></span>
        </div>
      <div class="profile-main">
        <div class="profile-label"><?php echo $isOwnProfile ? 'YOUR PROFILE' : 'PLAYER PROFILE'; ?></div>
        <h1 class="profile-name"><?php echo vapor_profile_escape(trim((string)($user['display_name'] ?? '')) !== '' ? $user['display_name'] : $user['username']); ?>
          <?php if ((int)($user['is_verified'] ?? 0) === 1): ?><span class="account-badge verified-badge" title="Verified account" aria-label="Verified account">✓</span><?php endif; ?>
          <?php if ((int)($user['is_admin'] ?? 0) === 1): ?><span class="account-badge admin-badge" title="Administrator" aria-label="Administrator"><span></span></span><?php endif; ?>
        </h1>
        <p class="profile-handle">@<?php echo vapor_profile_escape($user['username']); ?></p>
        <div class="profile-actions">
          <?php if ($isOwnProfile): ?>
            <a class="button button-primary" href="/avatar.php">Edit avatar</a><a class="button button-outline" href="/inventory.php">My inventory</a><a class="button button-outline" href="/avatar-shop.php">Avatar Shop</a><a class="button button-outline" href="/dashboard.php">Account dashboard</a>
          <?php else: ?>
            <?php if (!empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true): ?>
              <form method="post" action="/friends.php">
                <input type="hidden" name="csrf_token" value="<?php echo vapor_profile_escape($_SESSION['friends_csrf'] ?? ''); ?>">
                <input type="hidden" name="friend_id" value="<?php echo (int)$user['id']; ?>">
                <button class="button button-primary" type="submit" name="action" value="add">Add friend</button>
              </form>
            <?php else: ?>
              <a class="button button-outline" href="/login/">Log in to add friends</a>
            <?php endif; ?>
            <a class="button button-outline" href="/report.php?user_id=<?php echo (int)$user['id']; ?>">Report player</a>
            <?php if (!empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true): ?>
              <form method="post" action="/follow.php">
                <input type="hidden" name="csrf_token" value="<?php echo vapor_profile_escape($_SESSION['follow_csrf'] ?? ''); ?>">
                <input type="hidden" name="user_id" value="<?php echo (int)$user['id']; ?>">
                <button class="button button-outline" type="submit" name="action" value="<?php echo $isFollowing ? 'unfollow' : 'follow'; ?>"><?php echo $isFollowing ? 'Unfollow' : 'Follow'; ?></button>
              </form>
              <form method="post" action="/blocked-users.php">
                <input type="hidden" name="csrf_token" value="<?php echo vapor_profile_escape($_SESSION['block_csrf'] ?? ''); ?>">
                <input type="hidden" name="user_id" value="<?php echo (int)$user['id']; ?>">
                <button class="button button-outline" type="submit" name="action" value="block">Block player</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>
    <section class="panel profile-social-stats" aria-label="Player social statistics">
      <a href="/social.php?user=<?php echo rawurlencode($user['username']); ?>&type=friends"><strong><?php echo $friendCount; ?></strong><span>Friends</span></a>
      <a href="/social.php?user=<?php echo rawurlencode($user['username']); ?>&type=followers"><strong><?php echo $followerCount; ?></strong><span>Followers</span></a>
      <a href="/social.php?user=<?php echo rawurlencode($user['username']); ?>&type=following"><strong><?php echo $followingCount; ?></strong><span>Following</span></a>
    </section>
    <section class="profile-columns">
      <article class="panel profile-card">
        <h2>About</h2>
        <?php if (trim((string)($user['bio'] ?? '')) !== ''): ?>
          <p class="profile-bio"><?php echo nl2br(vapor_profile_escape($user['bio'])); ?></p>
        <?php else: ?>
          <p class="muted">This player hasn't added a profile description yet.</p>
        <?php endif; ?>
        <?php if ($isOwnProfile): ?>
          <form class="bio-editor" method="post" action="/profile.php">
            <label for="profile-display-name">Display name</label>
            <input id="profile-display-name" name="display_name" type="text" maxlength="30" value="<?php echo vapor_profile_escape($user['display_name'] ?? ''); ?>" placeholder="<?php echo vapor_profile_escape($user['username']); ?>">
            <small>Up to 30 characters. Your username stays the same for login and profile links.</small>
            <input type="hidden" name="csrf_token" value="<?php echo vapor_profile_escape($_SESSION['profile_csrf']); ?>">
            <label for="profile-bio">Edit your description</label>
            <textarea id="profile-bio" name="bio" maxlength="500" rows="4" placeholder="Tell players a little about yourself..."><?php echo vapor_profile_escape($user['bio'] ?? ''); ?></textarea>
            <small>Up to 500 characters.</small>
            <button class="button button-primary" type="submit">Save description</button>
          </form>
        <?php endif; ?>
      </article>
      <article class="panel profile-card">
        <h2>Player information</h2>
        <dl>
          <div><dt>Username</dt><dd><?php echo vapor_profile_escape($user['username']); ?></dd></div>
          <div><dt>Status</dt><dd><span class="presence-dot <?php echo $isOnline ? 'online' : 'offline'; ?>"></span><?php echo $isOnline ? 'Online' : 'Offline'; ?></dd></div>
          <div><dt>Joined</dt><dd><?php
            $joined = strtotime((string)$user['created_at']);
            echo $joined ? vapor_profile_escape(date('F j, Y', $joined)) : 'Date unavailable';
          ?></dd></div>
          <div><dt>Account ID</dt><dd>#<?php echo (int)$user['id']; ?></dd></div>
        </dl>
      </article>
    </section>
    <section class="panel profile-card username-history">
      <h2>Previous usernames</h2>
      <?php if ($previousUsernames): ?>
        <ul>
          <?php foreach ($previousUsernames as $oldUsername): ?>
            <li><strong><?php echo vapor_profile_escape($oldUsername['old_username']); ?></strong><span><?php
              $changedAt = strtotime((string)$oldUsername['changed_at']);
              echo $changedAt ? vapor_profile_escape(date('F j, Y', $changedAt)) : 'Date unavailable';
            ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted">No previous usernames are recorded for this account.</p>
      <?php endif; ?>
    </section>
    <section class="panel profile-empty">
      <h2>Creations</h2>
      <p>Experience publishing isn't available yet, so there are no creations to display.</p>
    </section>
  <?php endif; ?>
</main>
<style>
.profile-hero{padding:clamp(22px,4vw,34px);display:flex;align-items:center;gap:24px;background:linear-gradient(115deg,#fff 0%,#f3f8ff 100%)}
.profile-avatar{width:112px;height:112px;flex:none;border-radius:18px;background:linear-gradient(145deg,#dceafa,#b8d4f2);display:flex;flex-direction:column;align-items:center;justify-content:center;box-shadow:inset 0 -7px 0 #0b3e7a18;overflow:hidden;position:relative}.mini-accessory{position:absolute;z-index:5;line-height:1;pointer-events:none}.mini-cap,.mini-crown,.mini-headphones{top:8px;left:50%;transform:translateX(-50%);font-size:25px}.mini-shades{top:34px;left:50%;transform:translateX(-50%);font-size:19px}.mini-accessory-generic{top:7px;left:50%;transform:translateX(-50%);font-size:22px}.mini-head{width:35px;height:31px;border:2px solid #34475d55;border-radius:4px;position:relative;z-index:2}.mini-head i{position:absolute;left:8px;top:11px;width:4px;height:4px;background:#26313d;box-shadow:13px 0 #26313d}.mini-body{width:48px;height:34px;border:2px solid #34475d55;border-radius:3px}.mini-legs{width:39px;height:26px;border-left:2px solid #34475d55;border-right:2px solid #34475d55;position:relative}.mini-legs:after{content:"";position:absolute;left:17px;height:100%;border-left:2px solid #34475d55}
.profile-label{font-size:12px;letter-spacing:1.4px;font-weight:850;color:#1769c2}.profile-main h1{font-size:clamp(28px,5vw,38px);margin:4px 0 0;color:#183b63;overflow-wrap:anywhere}.profile-name{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.account-badge{display:inline-flex;align-items:center;justify-content:center;vertical-align:middle;flex:none}.verified-badge{width:21px;height:21px;border-radius:5px;background:#1877df;color:#fff;font-size:16px;font-weight:950;line-height:1;box-shadow:0 1px 2px #123b6b35}.admin-badge{width:22px;height:22px;border-radius:50%;background:#17191d;box-shadow:inset 0 0 0 2px #fff,0 0 0 1px #17191d;position:relative}.admin-badge span{width:9px;height:9px;border:2px solid #fff;border-radius:50%;box-shadow:0 0 0 2px #17191d}.profile-handle{color:#718198;margin:0 0 15px}.profile-actions{display:flex;gap:9px;flex-wrap:wrap}
.profile-social-stats{display:flex;gap:0;margin-top:16px;padding:13px 8px}.profile-social-stats a{flex:1;display:flex;flex-direction:column;align-items:center;color:#43536a;border-right:1px solid #e6edf5}.profile-social-stats a:last-child{border:0}.profile-social-stats strong{font-size:22px;color:#1769c2}.profile-social-stats span{font-size:13px;color:#718198}.profile-columns{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:17px}.profile-card{padding:22px}.profile-card h2,.profile-empty h2{font-size:19px;margin:0 0 13px;color:#183b63}.muted,.profile-empty p{color:#718198;margin:0}.profile-card dl{margin:0}.profile-card dl div{display:flex;justify-content:space-between;gap:15px;padding:9px 0;border-top:1px solid #edf1f6}.profile-card dt{color:#718198}.profile-card dd{margin:0;font-weight:700;text-align:right;overflow-wrap:anywhere}.profile-empty{padding:21px;margin-top:17px}.username-history{padding:21px;margin-top:17px}.username-history h2{font-size:19px;margin:0 0 12px;color:#183b63}.username-history ul{list-style:none;margin:0;padding:0}.username-history li{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-top:1px solid #edf1f6}.username-history li span{color:#718198;font-size:13px;text-align:right}.profile-bio{white-space:normal;overflow-wrap:anywhere;margin:0;color:#43536a}.bio-editor{margin-top:18px;padding-top:15px;border-top:1px solid #edf1f6;display:grid;gap:8px}.bio-editor label{font-weight:750;color:#43536a}.bio-editor input,.bio-editor textarea{width:100%;resize:vertical;border:1px solid #cbd8e7;border-radius:9px;padding:10px;font:inherit}.bio-editor small{color:#718198}.bio-editor button{justify-self:start}.presence-dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:7px;background:#9aa6b5}.presence-dot.online{background:#20a45b;box-shadow:0 0 0 3px #20a45b20}.profile-message{padding:35px;text-align:center}.profile-message p{color:#718198}
@media(max-width:650px){.profile-hero{align-items:flex-start;gap:16px}.profile-avatar{width:78px;height:78px;border-radius:14px}.mini-cap,.mini-crown,.mini-headphones{font-size:20px;top:5px}.mini-shades{font-size:15px;top:24px}.mini-accessory-generic{font-size:18px;top:5px}.mini-head{width:27px;height:24px}.mini-body{width:37px;height:25px}.mini-legs{width:31px;height:20px}.profile-columns{grid-template-columns:1fr}.profile-card{padding:18px}}
</style>
<?php include __DIR__ . '/footer.php'; ?>
