<?php
session_start();
require_once dirname(__DIR__) . '/db.php';

function vapor_browse_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$search = trim((string)($_GET['q'] ?? ''));
$players = [];
$playerError = '';
$viewerId = (!empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) ? (int)($_SESSION['id'] ?? 0) : 0;
try {
    // Only list public profiles, plus friends-only profiles visible to an accepted friend.
    // Private profiles are never exposed in the public directory.
    $visibilitySql = "(
        COALESCE(s.profile_visibility, 'public') = 'public'
        OR (
            s.profile_visibility = 'friends'
            AND (:viewer_id > 0 AND (u.id = :viewer_self OR EXISTS (
                SELECT 1 FROM friendships f
                WHERE f.status = 'accepted'
                  AND f.user_low_id = LEAST(:viewer_low, u.id)
                  AND f.user_high_id = GREATEST(:viewer_high, u.id)
            )))
        )
    )";
    if ($search !== '') {
        $stmt = $pdo->prepare("SELECT u.id, u.username, u.display_name, u.created_at
            FROM users u
            LEFT JOIN user_settings s ON s.user_id = u.id
            WHERE u.username LIKE :query AND $visibilitySql
            ORDER BY u.username LIMIT 30");
        $stmt->execute([
            ':query' => '%' . $search . '%',
            ':viewer_id' => $viewerId,
            ':viewer_low' => $viewerId,
            ':viewer_high' => $viewerId,
            ':viewer_self' => $viewerId
        ]);
    } else {
        $stmt = $pdo->prepare("SELECT u.id, u.username, u.created_at
            FROM users u
            LEFT JOIN user_settings s ON s.user_id = u.id
            WHERE $visibilitySql
            ORDER BY u.id DESC LIMIT 30");
        $stmt->execute([
            ':viewer_id' => $viewerId,
            ':viewer_low' => $viewerId,
            ':viewer_high' => $viewerId
        ]);
    }
    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Project Vapor browse error: ' . $e->getMessage());
    $playerError = 'The player directory is temporarily unavailable.';
}
include dirname(__DIR__) . '/global.php';
?>
<main class="page-shell">
  <div class="content-head"><div class="crumb">HOME / BROWSE</div><h1>Browse Project Vapor</h1><p>Find players and explore the classic-inspired community website.</p></div>

  <section class="panel player-directory">
    <div class="directory-heading"><div><h2>Players</h2><p>Find a player by username and visit their profile.</p></div><span class="directory-count"><?php echo count($players); ?> shown</span></div>
    <form class="player-search" method="get" action="/browse/">
      <input type="search" name="q" maxlength="50" placeholder="Search usernames..." value="<?php echo vapor_browse_escape($search); ?>" aria-label="Search usernames">
      <button class="button button-primary" type="submit">Search</button>
      <?php if ($search !== ''): ?><a class="button button-outline" href="/browse/">Clear</a><?php endif; ?>
    </form>
    <?php if ($playerError !== ''): ?><p class="directory-empty" role="alert"><?php echo vapor_browse_escape($playerError); ?></p>
    <?php elseif (!$players): ?><p class="directory-empty">No players found. Try another username.</p>
    <?php else: ?>
      <div class="player-grid">
        <?php foreach ($players as $player): ?>
          <a class="player-card" href="/profile.php?user=<?php echo rawurlencode($player['username']); ?>">
            <span class="player-avatar"><?php echo vapor_browse_escape(strtoupper(substr($player['username'], 0, 1))); ?></span>
            <span class="player-name"><?php echo vapor_browse_escape(trim((string)($player['display_name'] ?? '')) !== '' ? $player['display_name'] : $player['username']); ?></span>
            <?php if (trim((string)($player['display_name'] ?? '')) !== ''): ?><span class="player-handle">@<?php echo vapor_browse_escape($player['username']); ?></span><?php endif; ?>
            <span class="player-id">Player #<?php echo (int)$player['id']; ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="notice"><div class="notice-icon">✦</div><div><strong>Explore the community</strong><p>Some classic community systems are still being rebuilt, so unavailable features are clearly marked.</p></div></section>
  <h2 class="section-title">Explore sections</h2>
  <section class="tile-grid">
    <article class="panel tile"><div class="tile-symbol">▣</div><h2>Games</h2><p>Visit the experience catalog. Game publishing is not available yet.</p><a href="/games/">Open games →</a></article>
    <article class="panel tile"><div class="tile-symbol">♧</div><h2>Groups</h2><p>Group discovery and membership features are planned.</p><a href="/groups/">Open groups →</a></article>
    <article class="panel tile"><div class="tile-symbol">☷</div><h2>Forum</h2><p>Community discussions will return after forum tools are built.</p><a href="/forum/">Open forum →</a></article>
    <article class="panel tile"><div class="tile-symbol">♙</div><h2>Friends</h2><p>Send requests, accept friends, and manage your list.</p><a href="/friends.php">Open friends →</a></article>
    <article class="panel tile"><div class="tile-symbol">＋</div><h2>Create account</h2><p>Register a username and password for the website.</p><a href="/register/">Sign up →</a></article>
    <article class="panel tile"><div class="tile-symbol">⚙</div><h2>Settings</h2><p>Manage the account options currently supported by the site.</p><a href="/settings.php">View settings →</a></article>
  </section>
</main>
<style>
.content-head{margin:4px 0 22px}.crumb{font-size:13px;color:#718198;font-weight:650}.content-head h1{font-size:clamp(30px,4vw,40px);letter-spacing:-1px;margin:7px 0}.content-head p{color:#66768b;margin:0;max-width:720px}.player-directory{padding:20px;margin-bottom:18px}.directory-heading{display:flex;align-items:center;justify-content:space-between;gap:12px}.directory-heading h2{font-size:21px;color:#183b63;margin:0}.directory-heading p{margin:3px 0 0;color:#68788d}.directory-count{font-size:13px;color:#1769c2;font-weight:800;background:#e8f2fd;padding:5px 10px;border-radius:20px}.player-search{display:flex;gap:9px;margin:16px 0}.player-search input{min-width:0;flex:1;border:1px solid #cbd8e7;border-radius:9px;padding:11px 13px;font:inherit}.player-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(145px,1fr));gap:10px}.player-card{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:11px;border:1px solid #e4ebf3;border-radius:10px;min-width:0}.player-card:hover{background:#f7fbff;text-decoration:none}.player-avatar{width:39px;height:39px;border-radius:10px;background:#dceafa;color:#1769c2;display:grid;place-items:center;font-weight:850;flex:none}.player-name{font-weight:800;color:#24476d;overflow-wrap:anywhere;min-width:0}.player-handle{font-size:12px;color:#718198;overflow-wrap:anywhere}.player-id{display:none}.directory-empty{color:#718198;margin:12px 0}.notice{padding:17px 19px;border:1px solid #d7e4f2;background:#f8fbff;border-radius:12px;display:flex;gap:13px;align-items:flex-start}.notice-icon{font-size:22px}.notice strong{display:block}.notice p{margin:3px 0 0;color:#64748b}.section-title{font-size:20px;margin:26px 0 12px}.tile-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px}.tile{padding:20px}.tile-symbol{width:44px;height:44px;border-radius:12px;background:#e8f2fd;color:#1769c2;display:grid;place-items:center;font-size:23px}.tile h2{font-size:18px;margin:13px 0 5px}.tile p{margin:0;color:#68788d;font-size:14px}.tile a{display:inline-block;margin-top:13px;font-weight:750}@media(max-width:760px){.tile-grid{grid-template-columns:1fr}.content-head{margin-top:0}.player-directory{padding:15px}.directory-heading{align-items:flex-start}.player-search{flex-wrap:wrap}.player-search input{flex-basis:100%}}
</style>
<?php include dirname(__DIR__) . '/footer.php'; ?>
