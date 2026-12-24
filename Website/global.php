<?php
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/settings.php";
$isLoggedIn = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
$currentUsername = $isLoggedIn ? (string)($_SESSION["username"] ?? "") : "";\nif ($isLoggedIn && empty($_SESSION["logout_csrf"])) $_SESSION["logout_csrf"] = bin2hex(random_bytes(32));\n$logoutCsrfToken = $isLoggedIn ? (string)$_SESSION["logout_csrf"] : "";
$unreadNotifications = 0;
$isAdminUser = false;
if ($isLoggedIn) {
  try {
    $adminNavCheck = $pdo->prepare('SELECT is_admin FROM users WHERE id = :id LIMIT 1');
    $adminNavCheck->execute([':id' => (int)($_SESSION['id'] ?? 0)]);
    $isAdminUser = (int)$adminNavCheck->fetchColumn() === 1;
  } catch (PDOException $e) {
    $isAdminUser = false;
  }
  try {
    $notificationCount = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE recipient_id = :id AND is_read = 0');
    $notificationCount->execute([':id' => (int)($_SESSION['id'] ?? 0)]);
    $unreadNotifications = (int)$notificationCount->fetchColumn();
  } catch (PDOException $e) {
    $unreadNotifications = 0;
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Project Vapor — a community revival inspired by classic block-building games.">
  <meta name="theme-color" content="#1769c2">
  <title><?php echo htmlspecialchars(defined("SITENAME") ? SITENAME : "Project Vapor", ENT_QUOTES, "UTF-8"); ?></title>
  <link rel="icon" type="image/png" href="<?php echo htmlspecialchars(SMALLLOGOPATH, ENT_QUOTES, "UTF-8"); ?>">
  <style>
    :root{--blue:#1769c2;--blue-dark:#104f98;--ink:#202b3c;--muted:#65758b;--line:#dce5ef;--surface:#fff;--page:#edf3f9;--green:#249b58}
    *{box-sizing:border-box}html{min-height:100%;scroll-behavior:smooth}body{margin:0;background:var(--page);color:var(--ink);font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}
    a{color:var(--blue);text-decoration:none}a:hover{text-decoration:underline}
    .site-header{background:#fff;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:20}
    .nav-wrap{max-width:1180px;margin:auto;padding:0 20px;min-height:68px;display:flex;align-items:center;gap:28px}
    .brand{display:flex;align-items:center;gap:10px;color:var(--ink);font-weight:800;font-size:21px;white-space:nowrap}
    .brand img{width:154px;height:48px;object-fit:contain}.brand span{display:none}.main-nav{display:flex;align-items:center;gap:22px;flex:1}.main-nav a{color:#43536a;font-weight:650}
    .nav-actions{display:flex;align-items:center;gap:10px}.logout-form{margin:0}.logout-form button{font:inherit;cursor:pointer}.nav-notification-count{display:inline-grid;place-items:center;min-width:19px;height:19px;padding:0 5px;border-radius:20px;background:#d83b45;color:#fff;font-size:11px;font-weight:850}.nav-toggle{display:none;border:1px solid var(--line);background:#fff;border-radius:9px;padding:8px 12px;font-size:20px}
    .button{display:inline-flex;align-items:center;justify-content:center;padding:10px 17px;border-radius:9px;font-weight:750;border:1px solid transparent;text-decoration:none!important}
    .button-primary{background:var(--blue);color:#fff}.button-primary:hover{background:var(--blue-dark);color:#fff}.button-outline{border-color:#cbd8e7;color:var(--ink);background:#fff}
    .page-shell{max-width:1180px;margin:0 auto;padding:30px 20px 56px}.site-footer{max-width:1180px;margin:0 auto;padding:22px 20px 34px;color:var(--muted);font-size:13px}
    .footer-inner{border-top:1px solid var(--line);padding-top:18px;display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap}
    .panel{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:0 5px 20px #1c3c5a0a}
    @media(max-width:760px){.nav-wrap{min-height:62px;padding:0 14px;gap:12px;flex-wrap:wrap}.brand{font-size:18px;flex:1}.brand img{width:126px;height:40px}.nav-toggle{display:block}.main-nav{display:none;order:3;flex-basis:100%;padding:4px 0 16px;align-items:stretch;gap:0;flex-direction:column}.main-nav.open{display:flex}.main-nav a{padding:11px 4px;border-top:1px solid #edf1f6}.nav-actions{gap:7px}.nav-actions .button{padding:8px 11px;font-size:14px}.logout-form .button{padding:8px 11px;font-size:14px}.page-shell{padding:18px 14px 38px}.footer-inner{display:block}}
  </style>
</head>
<body>
<header class="site-header">
  <div class="nav-wrap">
    <a class="brand" href="/">
      <img src="<?php echo htmlspecialchars(FULLLOGOPATH, ENT_QUOTES, "UTF-8"); ?>" alt="">
      <span><?php echo htmlspecialchars(defined("SITENAME") ? SITENAME : "Project Vapor", ENT_QUOTES, "UTF-8"); ?></span>
    </a>
    <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="main-nav">☰</button>
    <nav class="main-nav" id="main-nav" aria-label="Main navigation">
      <a href="<?php echo htmlspecialchars(SITEDOMAIN, ENT_QUOTES, "UTF-8"); ?>">Home</a>
      <a href="/games/">Games</a>
      <a href="/browse/">Browse</a>
      <a href="/groups/">Groups</a>
      <a href="/friends.php">Friends</a>
      <?php if ($isLoggedIn): ?>
        <a href="/messages.php">Messages</a>
        <a href="/notifications.php">Notifications<?php if ($unreadNotifications > 0): ?> <span class="nav-notification-count"><?php echo $unreadNotifications > 99 ? '99+' : $unreadNotifications; ?></span><?php endif; ?></a>
        <a href="/account-settings.php">Settings</a>
        <a href="/blocked-users.php">Blocked players</a>
        <?php if ($isAdminUser): ?><a href="/admin/reports.php">Moderation</a><?php endif; ?>
      <?php endif; ?>
      <a href="/avatar-shop.php">Avatar Shop</a>
      <a href="/inventory.php">Inventory</a>
      <a href="/forum/">Forum</a>
    </nav>
    <div class="nav-actions">
      <?php if ($isLoggedIn): ?>
        <a class="button button-outline" href="/profile.php"><?php echo htmlspecialchars($currentUsername, ENT_QUOTES, "UTF-8"); ?></a>
        <form method="post" action="/logout.php" class="logout-form"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($logoutCsrfToken, ENT_QUOTES, "UTF-8"); ?>"><button class="button button-primary" type="submit">Log out</button></form>
      <?php else: ?>
        <a class="button button-outline" href="/login/">Log in</a>
        <a class="button button-primary" href="/register/">Sign up</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<script>
document.addEventListener("DOMContentLoaded",function(){
  var b=document.querySelector(".nav-toggle"),n=document.getElementById("main-nav");
  if(b&&n)b.addEventListener("click",function(){
    var open=n.classList.toggle("open");
    b.setAttribute("aria-expanded",String(open));
  });
<?php if ($isLoggedIn): ?>
  function updatePresence(){
    fetch('/presence.php',{method:'POST',credentials:'same-origin',cache:'no-store'}).catch(function(){});
  }
  updatePresence();
  window.setInterval(updatePresence,60000);
<?php endif; ?>
});
</script>
