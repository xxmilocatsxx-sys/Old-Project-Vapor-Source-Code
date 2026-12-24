<?php
session_start();
include dirname(__DIR__) . "/global.php";
?>
<main class="page-shell">
  <div class="content-head"><div class="crumb">HOME / BROWSE</div><h1>Browse Project Vapor</h1><p>Find your way around the classic-inspired community website.</p></div>
  <section class="notice"><div class="notice-icon">✦</div><div><strong>Welcome to the community directory</strong><p>Choose a section below. Some community systems are still being rebuilt, so unavailable features are clearly marked.</p></div></section>
  <h2 class="section-title">Explore sections</h2>
  <section class="tile-grid">
    <article class="panel tile"><div class="tile-symbol">▣</div><h2>Games</h2><p>Visit the experience catalog. Game publishing is not available yet.</p><a href="/games/">Open games →</a></article>
    <article class="panel tile"><div class="tile-symbol">♧</div><h2>Groups</h2><p>Group discovery and membership features are planned.</p><a href="/groups/">Open groups →</a></article>
    <article class="panel tile"><div class="tile-symbol">☷</div><h2>Forum</h2><p>Community discussions will return after forum tools are built.</p><a href="/forum/">Open forum →</a></article>
    <article class="panel tile"><div class="tile-symbol">♙</div><h2>Account</h2><p>Sign in to access your current Project Vapor account area.</p><a href="/login/">Log in →</a></article>
    <article class="panel tile"><div class="tile-symbol">＋</div><h2>Create account</h2><p>Register a username and password for the website.</p><a href="/register/">Sign up →</a></article>
    <article class="panel tile"><div class="tile-symbol">⚙</div><h2>Settings</h2><p>Manage the account options currently supported by the site.</p><a href="/settings.php">View settings →</a></article>
  </section>
</main>
<style>
.content-head{margin:4px 0 22px}.crumb{font-size:13px;color:#718198;font-weight:650}.content-head h1{font-size:clamp(30px,4vw,40px);letter-spacing:-1px;margin:7px 0}.content-head p{color:#66768b;margin:0;max-width:720px}.notice{padding:17px 19px;border:1px solid #d7e4f2;background:#f8fbff;border-radius:12px;display:flex;gap:13px;align-items:flex-start}.notice-icon{font-size:22px}.notice strong{display:block}.notice p{margin:3px 0 0;color:#64748b}.section-title{font-size:20px;margin:26px 0 12px}.tile-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px}.tile{padding:20px}.tile-symbol{width:44px;height:44px;border-radius:12px;background:#e8f2fd;color:#1769c2;display:grid;place-items:center;font-size:23px}.tile h2{font-size:18px;margin:13px 0 5px}.tile p{margin:0;color:#68788d;font-size:14px}.tile a{display:inline-block;margin-top:13px;font-weight:750}.empty-state{text-align:center;padding:42px 20px;margin-top:18px}.empty-icon{font-size:38px;color:#7da6d3}.empty-state h2{margin:8px 0 5px}.empty-state p{color:#68788d;margin:0 auto;max-width:480px}.roadmap{margin-top:20px;padding:20px}.roadmap ul{margin:10px 0 0;padding-left:20px;color:#64748b}.roadmap li{padding:4px 0}@media(max-width:760px){.tile-grid{grid-template-columns:1fr}.content-head{margin-top:0}.empty-state{padding:32px 16px}}
</style>
<?php include dirname(__DIR__) . "/footer.php"; ?>