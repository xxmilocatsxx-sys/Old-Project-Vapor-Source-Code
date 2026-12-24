<?php
session_start();
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("Location: /dashboard.php");
    exit;
}
include __DIR__ . "/global.php";
?>
<main class="page-shell">
  <section class="hero panel">
    <div class="hero-copy">
      <span class="eyebrow">A classic-inspired community</span>
      <h1>Play, create, and revisit the classics.</h1>
      <p>Project Vapor is a community revival project inspired by the earlier era of block-building games. Explore the community and follow development as the project grows.</p>
      <div class="hero-actions">
        <a class="button button-primary" href="<?php echo htmlspecialchars(SITEDOMAIN, ENT_QUOTES, "UTF-8"); ?>/register">Create an account</a>
        <a class="button button-outline" href="<?php echo htmlspecialchars(SITEDOMAIN, ENT_QUOTES, "UTF-8"); ?>/browse">Explore the community</a>
      </div>
    </div>
    <div class="hero-art" aria-hidden="true"><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="block block-one"></div><div class="block block-two"></div><div class="block block-three"></div></div>
  </section>
  <section class="welcome-row">
    <div><span class="section-kicker">WELCOME TO VAPOR</span><h2>A familiar place for old-school fun.</h2><p class="section-desc">A refreshed home for the revival. The community website is being rebuilt in stages.</p></div>
  </section>
  <section class="feature-grid" aria-label="Project sections">
    <article class="feature-card panel"><div class="feature-icon">▦</div><h3>Discover</h3><p>Find community pages and see what is being worked on.</p><a href="<?php echo htmlspecialchars(SITEDOMAIN, ENT_QUOTES, "UTF-8"); ?>/browse">Browse the site →</a></article>
    <article class="feature-card panel"><div class="feature-icon">◈</div><h3>Games</h3><p>The games area is planned for a later development stage.</p><a href="<?php echo htmlspecialchars(SITEDOMAIN, ENT_QUOTES, "UTF-8"); ?>/games">Visit games →</a></article>
    <article class="feature-card panel"><div class="feature-icon">♧</div><h3>Community</h3><p>Groups and forum features will be brought back step by step.</p><a href="<?php echo htmlspecialchars(SITEDOMAIN, ENT_QUOTES, "UTF-8"); ?>/groups">Explore groups →</a></article>
  </section>
  <section class="status-strip"><span class="status-dot"></span><div><strong>Project status: website rebuild in progress</strong><p>This is an independent fan project and is not affiliated with Roblox Corporation.</p></div></section>
</main>
<style>
.hero{min-height:340px;display:flex;align-items:center;position:relative;overflow:hidden;background:linear-gradient(115deg,#1559a5 0%,#207bd0 58%,#50a4e9 100%);color:#fff;padding:52px clamp(24px,6vw,72px)}
.hero-copy{max-width:610px;position:relative;z-index:2}.eyebrow,.section-kicker{font-size:12px;font-weight:850;letter-spacing:1.5px}.eyebrow{color:#d8ecff}.hero h1{font-size:clamp(34px,5vw,54px);line-height:1.06;margin:13px 0 16px;letter-spacing:-1.5px}.hero p{max-width:560px;color:#e7f3ff;font-size:17px;margin:0 0 25px}.hero-actions{display:flex;gap:10px;flex-wrap:wrap}.hero .button-primary{background:#fff;color:#1559a5}.hero .button-outline{background:#ffffff16;border-color:#ffffff80;color:#fff}
.hero-art{position:absolute;right:5%;top:0;width:38%;height:100%;opacity:.8}.orbit{position:absolute;border:1px solid #ffffff55;border-radius:50%;width:300px;height:300px;right:4%;top:20px}.orbit-two{width:220px;height:220px;right:17%;top:60px}.block{position:absolute;width:76px;height:76px;border:1px solid #ffffff70;background:linear-gradient(145deg,#ffffff80,#ffffff20);transform:rotate(25deg);border-radius:13px}.block-one{right:30%;top:23%}.block-two{right:8%;top:53%;width:55px;height:55px}.block-three{right:56%;top:65%;width:43px;height:43px}
.welcome-row{margin:34px 0 18px}.section-kicker{color:var(--blue)}.welcome-row h2{font-size:27px;margin:5px 0}.section-desc{color:var(--muted);margin:0}.feature-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.feature-card{padding:23px}.feature-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:12px;background:#e7f1fc;color:var(--blue);font-size:23px}.feature-card h3{margin:15px 0 6px;font-size:19px}.feature-card p{color:var(--muted);min-height:48px;margin:0 0 13px}.feature-card a{font-weight:750}.status-strip{display:flex;align-items:flex-start;gap:12px;margin-top:22px;padding:17px 19px;background:#e3f2e9;border:1px solid #c8e6d3;border-radius:12px;color:#205c39}.status-strip p{margin:2px 0 0;font-size:13px;color:#47765a}.status-dot{width:9px;height:9px;flex:none;margin-top:6px;border-radius:50%;background:#2caa61}
@media(max-width:760px){.hero{min-height:360px;padding:34px 24px}.hero-art{right:-24%;width:70%;opacity:.38}.hero h1{font-size:38px}.hero p{font-size:15px}.feature-grid{grid-template-columns:1fr}.feature-card p{min-height:0}.welcome-row{margin-top:27px}}
</style>
<?php include __DIR__ . "/footer.php"; ?>
