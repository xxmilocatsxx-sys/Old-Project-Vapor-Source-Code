<?php
session_start();
require_once __DIR__ . '/db.php';
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}
function vapor_password_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
if (empty($_SESSION['password_change_csrf'])) $_SESSION['password_change_csrf'] = bin2hex(random_bytes(32));
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if (!hash_equals($_SESSION['password_change_csrf'], $token)) {
        $error = 'Your session check expired. Reload the page and try again.';
    } elseif ($current === '' || $new === '' || $confirm === '') {
        $error = 'Complete all password fields.';
    } elseif (strlen($new) < 8) {
        $error = 'Your new password must be at least 8 characters.';
    } elseif (strlen($new) > 72) {
        $error = 'Your new password must be 72 bytes or fewer.';
    } elseif ($new !== $confirm) {
        $error = 'The new passwords do not match.';
    } elseif ($current === $new) {
        $error = 'Choose a password different from your current one.';
    } else {
        try {
            $lookup = $pdo->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
            $lookup->execute([':id' => (int)$_SESSION['id']]);
            $storedHash = $lookup->fetchColumn();
            if (!is_string($storedHash) || !password_verify($current, $storedHash)) {
                $error = 'Your current password is incorrect.';
            } else {
                $update = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
                $update->execute([':password' => password_hash($new, PASSWORD_DEFAULT), ':id' => (int)$_SESSION['id']]);
                session_regenerate_id(true);
                $success = 'Your password has been changed successfully.';
            }
        } catch (PDOException $e) {
            error_log('Project Vapor password change error: ' . $e->getMessage());
            $error = 'Your password could not be changed right now. Please try again later.';
        }
    }
    $_SESSION['password_change_csrf'] = bin2hex(random_bytes(32));
}
include __DIR__ . '/global.php';
?>
<main class="page-shell">
  <section class="panel password-panel">
    <p class="password-eyebrow">ACCOUNT SECURITY</p>
    <h1>Change password</h1>
    <p class="password-intro">Confirm your current password before choosing a new one.</p>
    <?php if ($error !== ''): ?><div class="password-alert" role="alert"><?php echo vapor_password_escape($error); ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="password-success" role="status"><?php echo vapor_password_escape($success); ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?php echo vapor_password_escape($_SESSION['password_change_csrf']); ?>">
      <label for="current_password">Current password</label>
      <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
      <label for="new_password">New password</label>
      <input id="new_password" name="new_password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
      <p class="password-hint">At least 8 characters. Avoid reusing a password from another site.</p>
      <label for="confirm_password">Confirm new password</label>
      <input id="confirm_password" name="confirm_password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
      <button class="button button-primary" type="submit">Update password</button>
      <a class="password-back" href="/dashboard.php">Back to account</a>
    </form>
  </section>
</main>
<style>
.password-panel{max-width:620px;margin:0 auto;padding:clamp(20px,5vw,36px)}.password-eyebrow{margin:0;color:#1769c2;font-size:12px;font-weight:850;letter-spacing:1.3px}.password-panel h1{margin:3px 0 7px;color:#183b63;font-size:clamp(28px,5vw,36px)}.password-intro{margin:0 0 22px;color:#65758b}.password-panel label{display:block;font-weight:750;margin:15px 0 6px}.password-panel input:not([type=hidden]){width:100%;min-height:46px;padding:11px 13px;border:1px solid #cbd8e7;border-radius:9px;font:inherit}.password-panel input:focus{outline:3px solid #1769c222;border-color:#1769c2}.password-hint{font-size:13px;color:#65758b;margin:5px 0}.password-alert,.password-success{padding:12px 14px;border-radius:9px;margin:12px 0}.password-alert{background:#fff0f0;color:#9b2e38}.password-success{background:#eaf8ef;color:#216c3d}.password-panel button{margin-top:20px;cursor:pointer}.password-back{margin-left:14px;font-weight:700}@media(max-width:480px){.password-back{display:block;margin:14px 0 0}}
</style>
<?php include __DIR__ . '/footer.php'; ?>
