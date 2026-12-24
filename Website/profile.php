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

$user = null;
$errorMessage = '';

if ($requestedUsername !== '') {
    try {
        $stmt = $pdo->prepare('SELECT id, username, created_at FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $requestedUsername]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($user && !empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
            $isOwnProfile = (string)($_SESSION['id'] ?? '') === (string)$user['id'];
        }
    } catch (PDOException $e) {
        error_log('Project Vapor profile error: ' . $e->getMessage());
        $errorMessage = 'Profiles are temporarily unavailable. Please try again later.';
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
      <div class="profile-avatar" aria-hidden="true"><?php echo vapor_profile_escape(strtoupper(substr($user['username'], 0, 1))); ?></div>
      <div class="profile-main">
        <div class="profile-label"><?php echo $isOwnProfile ? 'YOUR PROFILE' : 'PLAYER PROFILE'; ?></div>
        <h1><?php echo vapor_profile_escape($user['username']); ?></h1>
        <p class="profile-handle">@<?php echo vapor_profile_escape($user['username']); ?></p>
        <div class="profile-actions">
          <?php if ($isOwnProfile): ?>
            <a class="button button-primary" href="/dashboard.php">Account dashboard</a>
          <?php else: ?>
            <a class="button button-outline" href="/login/">Log in</a>
          <?php endif; ?>
        </div>
      </div>
    </section>
    <section class="profile-columns">
      <article class="panel profile-card">
        <h2>About</h2>
        <p class="muted">This player hasn't added a profile description yet.</p>
      </article>
      <article class="panel profile-card">
        <h2>Player information</h2>
        <dl>
          <div><dt>Username</dt><dd><?php echo vapor_profile_escape($user['username']); ?></dd></div>
          <div><dt>Joined</dt><dd><?php
            $joined = strtotime((string)$user['created_at']);
            echo $joined ? vapor_profile_escape(date('F j, Y', $joined)) : 'Date unavailable';
          ?></dd></div>
          <div><dt>Account ID</dt><dd>#<?php echo (int)$user['id']; ?></dd></div>
        </dl>
      </article>
    </section>
    <section class="panel profile-empty">
      <h2>Creations</h2>
      <p>Experience publishing isn't available yet, so there are no creations to display.</p>
    </section>
  <?php endif; ?>
</main>
<style>
.profile-hero{padding:clamp(22px,4vw,34px);display:flex;align-items:center;gap:24px;background:linear-gradient(115deg,#fff 0%,#f3f8ff 100%)}
.profile-avatar{width:112px;height:112px;flex:none;border-radius:18px;background:linear-gradient(145deg,#3d91dc,#1456a0);display:grid;place-items:center;color:white;font-size:48px;font-weight:850;box-shadow:inset 0 -7px 0 #0b3e7a30}
.profile-label{font-size:12px;letter-spacing:1.4px;font-weight:850;color:#1769c2}.profile-main h1{font-size:clamp(28px,5vw,38px);margin:4px 0 0;color:#183b63;overflow-wrap:anywhere}.profile-handle{color:#718198;margin:0 0 15px}.profile-actions{display:flex;gap:9px;flex-wrap:wrap}
.profile-columns{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:17px}.profile-card{padding:22px}.profile-card h2,.profile-empty h2{font-size:19px;margin:0 0 13px;color:#183b63}.muted,.profile-empty p{color:#718198;margin:0}.profile-card dl{margin:0}.profile-card dl div{display:flex;justify-content:space-between;gap:15px;padding:9px 0;border-top:1px solid #edf1f6}.profile-card dt{color:#718198}.profile-card dd{margin:0;font-weight:700;text-align:right;overflow-wrap:anywhere}.profile-empty{padding:21px;margin-top:17px}.profile-message{padding:35px;text-align:center}.profile-message p{color:#718198}
@media(max-width:650px){.profile-hero{align-items:flex-start;gap:16px}.profile-avatar{width:78px;height:78px;border-radius:14px;font-size:34px}.profile-columns{grid-template-columns:1fr}.profile-card{padding:18px}}
</style>
<?php include __DIR__ . '/footer.php'; ?>
