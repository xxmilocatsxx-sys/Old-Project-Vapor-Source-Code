<?php
session_start();

if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: login/');
    exit;
}

require_once __DIR__ . '/settings.php';
$username = (string)($_SESSION['username'] ?? 'Player');

function vapor_dashboard_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

include __DIR__ . '/global.php';
?>
<main class="page-shell">
  <section class="panel" style="padding:clamp(22px,4vw,36px);">
    <p style="margin:0 0 8px;color:#65758b;font-weight:700;">YOUR ACCOUNT</p>
    <h1 style="margin:0;color:#183b63;font-size:clamp(28px,5vw,38px);">Welcome, <?php echo vapor_dashboard_escape($username); ?>!</h1>
    <p style="color:#65758b;margin:10px 0 22px;">You're signed in to Project Vapor.</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a class="button button-primary" href="/profile.php">View profile</a>
      <a class="button button-outline" href="/avatar.php">Edit avatar</a>
      <a class="button button-outline" href="reset-password.php">Change password</a>
      <a class="button button-outline" href="index.php">Back to home</a>
    </div>
  </section>
  <section class="panel" style="padding:22px;margin-top:18px;">
    <h2 style="margin:0 0 8px;color:#183b63;">Your account</h2>
    <p style="margin:0;color:#65758b;">Username: <strong><?php echo vapor_dashboard_escape($username); ?></strong></p>
  </section>
</main>
<?php include __DIR__ . '/footer.php'; ?>
