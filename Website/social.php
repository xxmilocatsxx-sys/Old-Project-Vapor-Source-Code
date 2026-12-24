<?php
session_start();
require_once __DIR__ . '/db.php';
function vapor_social_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$username = trim((string)($_GET['user'] ?? ''));
$type = (string)($_GET['type'] ?? 'followers');
if (!in_array($type, ['friends','followers','following'], true)) $type = 'followers';
$owner = null;
$people = [];
$error = '';
try {
    $ownerStmt = $pdo->prepare('SELECT id, username, display_name FROM users WHERE username = :username LIMIT 1');
    $ownerStmt->execute([':username' => $username]);
    $owner = $ownerStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($owner) {
        $ownerId = (int)$owner['id'];
        $viewerId = !empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true ? (int)($_SESSION['id'] ?? 0) : 0;
        $isOwner = $viewerId === $ownerId && $viewerId > 0;
        $privacy = $pdo->prepare('SELECT profile_visibility FROM user_settings WHERE user_id = :id LIMIT 1');
        $privacy->execute([':id' => $ownerId]);
        $visibility = (string)($privacy->fetchColumn() ?: 'public');
        if (!$isOwner && $visibility === 'private') {
            $owner = null;
        } elseif (!$isOwner && $visibility === 'friends') {
            $low = min($viewerId, $ownerId);
            $high = max($viewerId, $ownerId);
            $friendCheck = $pdo->prepare("SELECT id FROM friendships WHERE user_low_id = :low AND user_high_id = :high AND status = 'accepted' LIMIT 1");
            $friendCheck->execute([':low' => $low, ':high' => $high]);
            if ($viewerId < 1 || !$friendCheck->fetchColumn()) $owner = null;
        }
        // Respect each listed player's own profile visibility as well as the list owner's visibility.
        $visibilityFilter = " AND (COALESCE(us.profile_visibility, 'public') = 'public'
            OR u.id = :viewer_self
            OR (us.profile_visibility = 'friends' AND EXISTS (
                SELECT 1 FROM friendships pf
                WHERE pf.user_low_id = IF(u.id < :viewer_low, u.id, :viewer_low)
                  AND pf.user_high_id = IF(u.id < :viewer_high, :viewer_high, u.id)
                  AND pf.status = 'accepted'
            )))";
        $visibilityParams = [
            ':viewer_self' => $viewerId,
            ':viewer_low' => $viewerId,
            ':viewer_high' => $viewerId
        ];
        if ($owner && $type === 'followers') {
            $stmt = $pdo->prepare("SELECT u.id, u.username, u.display_name FROM follows f JOIN users u ON u.id = f.follower_id LEFT JOIN user_settings us ON us.user_id = u.id WHERE f.followed_id = :id" . $visibilityFilter . " ORDER BY f.created_at DESC");
            $stmt->execute(array_merge([':id' => $ownerId], $visibilityParams));
        } elseif ($owner && $type === 'following') {
            $stmt = $pdo->prepare("SELECT u.id, u.username, u.display_name FROM follows f JOIN users u ON u.id = f.followed_id LEFT JOIN user_settings us ON us.user_id = u.id WHERE f.follower_id = :id" . $visibilityFilter . " ORDER BY f.created_at DESC");
            $stmt->execute(array_merge([':id' => $ownerId], $visibilityParams));
        } elseif ($owner) {
            $stmt = $pdo->prepare("SELECT u.id, u.username, u.display_name FROM friendships f JOIN users u ON u.id = IF(f.user_low_id = :id1, f.user_high_id, f.user_low_id) LEFT JOIN user_settings us ON us.user_id = u.id WHERE (f.user_low_id = :id2 OR f.user_high_id = :id3) AND f.status = 'accepted'" . $visibilityFilter . " ORDER BY u.username");
            $stmt->execute(array_merge([':id1' => $ownerId, ':id2' => $ownerId, ':id3' => $ownerId], $visibilityParams));
        }
        $people = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log('Project Vapor social list error: ' . $e->getMessage());
    $error = 'Social lists are not ready yet. Apply the saved social SQL during final setup.';
}
include __DIR__ . '/global.php';
$labels = ['friends'=>'Friends','followers'=>'Followers','following'=>'Following'];
?>
<main class="page-shell">
  <?php if (!$owner): ?>
    <section class="panel social-empty"><h1>Player not found</h1><p>We couldn't find that account.</p><a class="button button-outline" href="/browse/">Browse players</a></section>
  <?php else: ?>
    <section class="social-heading"><div><p class="social-eyebrow">PLAYER COMMUNITY</p><h1><?php echo vapor_social_escape(trim((string)$owner['display_name']) !== '' ? $owner['display_name'] : $owner['username']); ?></h1><p>@<?php echo vapor_social_escape($owner['username']); ?></p></div><a class="button button-outline" href="/profile.php?user=<?php echo rawurlencode($owner['username']); ?>">Back to profile</a></section>
    <nav class="social-tabs" aria-label="Social lists">
      <?php foreach ($labels as $key=>$label): ?><a class="<?php echo $type === $key ? 'active' : ''; ?>" href="/social.php?user=<?php echo rawurlencode($owner['username']); ?>&type=<?php echo $key; ?>"><?php echo $label; ?></a><?php endforeach; ?>
    </nav>
    <?php if ($error !== ''): ?><div class="social-alert"><?php echo vapor_social_escape($error); ?></div><?php endif; ?>
    <section class="panel social-list">
      <h2><?php echo $labels[$type]; ?></h2>
      <?php if (!$people): ?><p class="social-muted">No <?php echo strtolower($labels[$type]); ?> to show yet.</p><?php else: ?>
        <?php foreach ($people as $person): ?><a class="social-person" href="/profile.php?user=<?php echo rawurlencode($person['username']); ?>"><span class="social-avatar"><?php echo vapor_social_escape(strtoupper(substr($person['username'],0,1))); ?></span><span><strong><?php echo vapor_social_escape(trim((string)$person['display_name']) !== '' ? $person['display_name'] : $person['username']); ?></strong><small>@<?php echo vapor_social_escape($person['username']); ?></small></span></a><?php endforeach; ?>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</main>
<style>
.social-heading{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:17px}.social-heading h1{margin:0;color:#183b63;font-size:clamp(28px,5vw,36px)}.social-heading p{margin:3px 0;color:#718198}.social-eyebrow{font-size:12px;letter-spacing:1.3px;font-weight:850;color:#1769c2}.social-tabs{display:flex;gap:7px;border-bottom:1px solid #dce5ef;margin-bottom:15px;overflow-x:auto}.social-tabs a{padding:11px 15px;color:#52647a;font-weight:750;white-space:nowrap;border-bottom:3px solid transparent}.social-tabs a.active{color:#1769c2;border-color:#1769c2}.social-list{padding:20px}.social-list h2{margin:0 0 12px;color:#183b63}.social-person{display:flex;align-items:center;gap:12px;padding:12px 0;border-top:1px solid #edf1f6;color:#26384e}.social-person:hover{text-decoration:none;background:#f7faff}.social-avatar{width:43px;height:43px;display:grid;place-items:center;border-radius:11px;background:#dceafa;color:#1769c2;font-weight:850}.social-person small{display:block;color:#718198}.social-muted,.social-empty p{color:#718198}.social-empty{padding:30px}.social-alert{background:#fff0f0;color:#9a2525;padding:12px;border-radius:9px;margin-bottom:14px}@media(max-width:600px){.social-heading{align-items:flex-start;flex-direction:column}.social-list{padding:15px}}
</style>
<?php include __DIR__ . '/footer.php'; ?>