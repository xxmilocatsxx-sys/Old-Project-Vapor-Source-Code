<?php
session_start();
require_once __DIR__ . '/../db.php';
function vapor_report_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}
$reporterId = (int)$_SESSION['id'];
$targetId = (int)($_GET['user_id'] ?? $_POST['user_id'] ?? 0);
$reasons = [
    'inappropriate_profile' => 'Inappropriate profile content',
    'harassment' => 'Harassment or bullying',
    'impersonation' => 'Impersonation',
    'spam' => 'Spam or scams',
    'other' => 'Something else'
];
$error = '';
$success = '';
if (empty($_SESSION['report_csrf'])) $_SESSION['report_csrf'] = bin2hex(random_bytes(32));
$target = null;
if ($targetId > 0 && $targetId !== $reporterId) {
    try {
        $lookup = $pdo->prepare('SELECT id, username FROM users WHERE id = :id LIMIT 1');
        $lookup->execute([':id' => $targetId]);
        $target = $lookup->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log('Project Vapor report lookup error: ' . $e->getMessage());
        $error = 'Reporting is not ready yet. The database setup will be done after the feature build.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $reason = (string)($_POST['reason'] ?? '');
    $details = trim((string)($_POST['details'] ?? ''));
    if (empty($_SESSION['report_csrf']) || !hash_equals($_SESSION['report_csrf'], $token)) {
        $error = 'Your session check expired. Reload and try again.';
    } elseif (!$target || $targetId === $reporterId) {
        $error = 'That player cannot be reported.';
    } elseif (!array_key_exists($reason, $reasons)) {
        $error = 'Choose a valid report reason.';
    } elseif (preg_match_all('/./us', $details, $detailChars) === false || count($detailChars[0]) > 1000) {
        $error = 'Additional information must be 1,000 characters or fewer.';
    } else {
        try {
            $rate = $pdo->prepare("SELECT COUNT(*) FROM moderation_reports WHERE reporter_id = :reporter AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)");
            $rate->execute([':reporter' => $reporterId]);
            if ((int)$rate->fetchColumn() >= 5) {
                $error = 'You have sent several reports recently. Please wait before submitting another.';
            } else {
                $duplicate = $pdo->prepare("SELECT id FROM moderation_reports WHERE reporter_id = :reporter AND reported_user_id = :target AND status = 'open' LIMIT 1");
                $duplicate->execute([':reporter' => $reporterId, ':target' => $targetId]);
                if ($duplicate->fetchColumn()) {
                    $error = 'You already have an open report for this player.';
                } else {
                    $insert = $pdo->prepare('INSERT INTO moderation_reports (reporter_id, reported_user_id, reason, details) VALUES (:reporter, :target, :reason, :details)');
                    $insert->execute([':reporter' => $reporterId, ':target' => $targetId, ':reason' => $reason, ':details' => $details]);
                    $success = 'Thanks. Your report has been sent privately to the moderation team.';
                }
            }
        } catch (PDOException $e) {
            error_log('Project Vapor report submission error: ' . $e->getMessage());
            $error = 'Reports are not available yet. The moderation database setup is saved for the final setup step.';
        }
    }
    $_SESSION['report_csrf'] = bin2hex(random_bytes(32));
}
include __DIR__ . '/../global.php';
?>
<main class="page-shell">
  <section class="panel report-panel">
    <p class="report-eyebrow">PLAYER SAFETY</p>
    <h1>Report a player</h1>
    <?php if ($success !== ''): ?>
      <div class="report-success" role="status"><?php echo vapor_report_escape($success); ?></div>
      <a class="button button-primary" href="/profile.php?user=<?php echo rawurlencode((string)$target['username']); ?>">Back to profile</a>
    <?php elseif (!$target): ?>
      <div class="report-error" role="alert"><?php echo vapor_report_escape($error !== '' ? $error : 'That player could not be found.'); ?></div>
      <a class="button button-outline" href="/browse/">Back to Browse</a>
    <?php else: ?>
      <p class="report-intro">Report <strong><?php echo vapor_report_escape($target['username']); ?></strong> for a possible rule violation. Reports are private; the reported player will not see who sent this report.</p>
      <?php if ($error !== ''): ?><div class="report-error" role="alert"><?php echo vapor_report_escape($error); ?></div><?php endif; ?>
      <form method="post" class="report-form">
        <input type="hidden" name="csrf_token" value="<?php echo vapor_report_escape($_SESSION['report_csrf']); ?>">
        <input type="hidden" name="user_id" value="<?php echo (int)$target['id']; ?>">
        <label for="report-reason">What's the concern?</label>
        <select id="report-reason" name="reason" required>
          <option value="">Choose a reason</option>
          <?php foreach ($reasons as $value => $label): ?><option value="<?php echo vapor_report_escape($value); ?>" <?php echo (($_POST['reason'] ?? '') === $value) ? 'selected' : ''; ?>><?php echo vapor_report_escape($label); ?></option><?php endforeach; ?>
        </select>
        <label for="report-details">Additional information <span>(optional)</span></label>
        <textarea id="report-details" name="details" rows="5" maxlength="1000" placeholder="Share only the information needed to explain your report."><?php echo vapor_report_escape($_POST['details'] ?? ''); ?></textarea>
        <small>Do not include passwords, private contact details, or unrelated personal information.</small>
        <button class="button button-primary" type="submit">Submit private report</button>
      </form>
    <?php endif; ?>
  </section>
</main>
<style>
.report-panel{max-width:680px;margin:0 auto;padding:clamp(20px,5vw,38px)}.report-eyebrow{margin:0;color:#1769c2;font-size:12px;font-weight:850;letter-spacing:1.3px}.report-panel h1{margin:4px 0 10px;color:#183b63;font-size:clamp(28px,5vw,36px)}.report-intro{color:#65758b}.report-form{display:grid;gap:10px;margin-top:22px}.report-form label{font-weight:750;color:#34465d}.report-form label span,.report-form small{color:#718198;font-weight:400}.report-form select,.report-form textarea{width:100%;border:1px solid #cbd8e7;border-radius:9px;padding:12px;font:inherit;background:#fff}.report-form textarea{resize:vertical}.report-form button{justify-self:start;margin-top:8px}.report-error,.report-success{padding:13px 15px;border-radius:9px;margin:15px 0}.report-error{background:#fff0f0;color:#9b2e38}.report-success{background:#eaf8ef;color:#216c3d}
</style>
<?php include __DIR__ . '/../footer.php'; ?>