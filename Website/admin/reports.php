<?php
session_start();
require_once __DIR__ . '/../db.php';
function vapor_admin_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}
$adminId = (int)$_SESSION['id'];
try {
    $adminCheck = $pdo->prepare('SELECT is_admin FROM users WHERE id = :id LIMIT 1');
    $adminCheck->execute([':id' => $adminId]);
    $isAdmin = (int)$adminCheck->fetchColumn() === 1;
} catch (PDOException $e) {
    error_log('Project Vapor admin permission lookup error: ' . $e->getMessage());
    http_response_code(503);
    exit('Moderation permissions are not configured yet. Apply the moderation database setup after the build is complete.');
}
if (!$isAdmin) {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}
if (empty($_SESSION['moderation_csrf'])) $_SESSION['moderation_csrf'] = bin2hex(random_bytes(32));
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $reportId = (int)($_POST['report_id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    if (!hash_equals($_SESSION['moderation_csrf'], $token)) {
        $error = 'Your session check expired. Reload and try again.';
    } elseif ($reportId < 1 || !in_array($status, ['reviewed', 'dismissed'], true)) {
        $error = 'Choose a valid moderation action.';
    } else {
        try {
            $update = $pdo->prepare("UPDATE moderation_reports SET status = :status, reviewed_by = :admin, reviewed_at = NOW() WHERE id = :id AND status = 'open'");
            $update->execute([':status' => $status, ':admin' => $adminId, ':id' => $reportId]);
            $success = $update->rowCount() ? 'Report status updated.' : 'That report was already handled or could not be found.';
        } catch (PDOException $e) {
            error_log('Project Vapor moderation update error: ' . $e->getMessage());
            $error = 'Moderation storage is not ready yet. Apply the saved SQL after the feature build.';
        }
    }
    $_SESSION['moderation_csrf'] = bin2hex(random_bytes(32));
}
$reports = [];
try {
    $list = $pdo->query("SELECT r.id, r.reason, r.details, r.status, r.created_at, reporter.username AS reporter_name, reported.username AS reported_name FROM moderation_reports r JOIN users reporter ON reporter.id = r.reporter_id JOIN users reported ON reported.id = r.reported_user_id ORDER BY (r.status = 'open') DESC, r.created_at DESC LIMIT 100");
    $reports = $list->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Project Vapor moderation queue error: ' . $e->getMessage());
    $error = 'The report queue is waiting for the moderation database setup.';
}
$reasonLabels = ['inappropriate_profile'=>'Inappropriate profile content','harassment'=>'Harassment or bullying','impersonation'=>'Impersonation','spam'=>'Spam or scams','other'=>'Something else'];
include __DIR__ . '/../global.php';
?>
<main class="page-shell">
  <section class="moderation-heading">
    <div><p class="moderation-eyebrow">STAFF AREA</p><h1>Moderation reports</h1><p>Review reports privately and choose whether each report has been handled or dismissed.</p></div>
    <a class="button button-outline" href="/browse/">Back to Browse</a>
  </section>
  <?php if ($error !== ''): ?><div class="moderation-alert" role="alert"><?php echo vapor_admin_escape($error); ?></div><?php endif; ?>
  <?php if ($success !== ''): ?><div class="moderation-success" role="status"><?php echo vapor_admin_escape($success); ?></div><?php endif; ?>
  <?php if (!$reports): ?><section class="panel moderation-empty"><h2>No reports to show</h2><p>New player reports will appear here.</p></section><?php endif; ?>
  <section class="moderation-list">
    <?php foreach ($reports as $report): ?>
      <article class="panel moderation-card">
        <div class="moderation-card-top"><strong>Report #<?php echo (int)$report['id']; ?></strong><span class="moderation-status status-<?php echo vapor_admin_escape($report['status']); ?>"><?php echo vapor_admin_escape(ucfirst($report['status'])); ?></span></div>
        <dl><div><dt>Reported player</dt><dd><?php echo vapor_admin_escape($report['reported_name']); ?></dd></div><div><dt>Reported by</dt><dd><?php echo vapor_admin_escape($report['reporter_name']); ?></dd></div><div><dt>Reason</dt><dd><?php echo vapor_admin_escape($reasonLabels[$report['reason']] ?? 'Other'); ?></dd></div><div><dt>Submitted</dt><dd><?php echo vapor_admin_escape($report['created_at']); ?></dd></div></dl>
        <?php if (trim((string)$report['details']) !== ''): ?><div class="moderation-details"><strong>Additional information</strong><p><?php echo nl2br(vapor_admin_escape($report['details'])); ?></p></div><?php endif; ?>
        <?php if ($report['status'] === 'open'): ?>
          <form method="post" class="moderation-actions"><input type="hidden" name="csrf_token" value="<?php echo vapor_admin_escape($_SESSION['moderation_csrf']); ?>"><input type="hidden" name="report_id" value="<?php echo (int)$report['id']; ?>"><button class="button button-primary" name="status" value="reviewed" type="submit">Mark reviewed</button><button class="button button-outline" name="status" value="dismissed" type="submit">Dismiss report</button></form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </section>
</main>
<style>
.moderation-heading{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:20px}.moderation-eyebrow{margin:0;color:#1769c2;font-size:12px;font-weight:850;letter-spacing:1.3px}.moderation-heading h1{margin:3px 0;color:#183b63;font-size:clamp(28px,5vw,36px)}.moderation-heading p:last-child{margin:0;color:#65758b}.moderation-list{display:grid;gap:14px}.moderation-card{padding:20px}.moderation-card-top{display:flex;justify-content:space-between;gap:12px;align-items:center}.moderation-status{border-radius:20px;padding:4px 10px;font-size:12px;font-weight:800;background:#edf1f6;color:#536276}.status-open{background:#fff3d9;color:#805b13}.status-reviewed{background:#e7f5ec;color:#216c3d}.status-dismissed{background:#edf1f6;color:#65758b}.moderation-card dl{margin:14px 0}.moderation-card dl div{display:flex;justify-content:space-between;gap:12px;padding:7px 0;border-top:1px solid #edf1f6}.moderation-card dt{color:#718198}.moderation-card dd{margin:0;text-align:right;font-weight:700}.moderation-details{background:#f5f8fc;border-radius:9px;padding:12px;margin:12px 0}.moderation-details p{margin:5px 0 0;overflow-wrap:anywhere}.moderation-actions{display:flex;gap:9px;flex-wrap:wrap;margin-top:15px}.moderation-alert,.moderation-success{padding:12px 14px;border-radius:9px;margin:12px 0 18px}.moderation-alert{background:#fff0f0;color:#9b2e38}.moderation-success{background:#eaf8ef;color:#216c3d}.moderation-empty{padding:25px}.moderation-empty p{color:#718198;margin:0}@media(max-width:560px){.moderation-heading{align-items:flex-start;flex-direction:column}.moderation-card{padding:15px}.moderation-card dl div{align-items:flex-start;flex-direction:column;gap:2px}.moderation-card dd{text-align:left}}
</style>
<?php include __DIR__ . '/../footer.php'; ?>