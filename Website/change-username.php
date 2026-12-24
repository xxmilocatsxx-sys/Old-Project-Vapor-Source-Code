<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}

function vapor_username_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$userId = (int)$_SESSION['id'];
$currentUsername = (string)($_SESSION['username'] ?? '');
if (empty($_SESSION['username_change_csrf'])) {
    $_SESSION['username_change_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $newUsername = trim((string)($_POST['new_username'] ?? ''));
    $currentPassword = (string)($_POST['current_password'] ?? '');

    if (!hash_equals($_SESSION['username_change_csrf'], $token)) {
        $error = 'Your session check expired. Reload the page and try again.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $newUsername)) {
        $error = 'Username must be 3–20 characters and use only letters, numbers, or underscores.';
    } elseif ($currentPassword === '') {
        $error = 'Enter your current password to confirm this change.';
    } elseif ($newUsername === $currentUsername) {
        $error = 'That is already your current username.';
    } else {
        try {
            $pdo->beginTransaction();
            $account = $pdo->prepare('SELECT username, password FROM users WHERE id = :id FOR UPDATE');
            $account->execute([':id' => $userId]);
            $row = $account->fetch(PDO::FETCH_ASSOC);

            if (!$row || !password_verify($currentPassword, (string)$row['password'])) {
                $pdo->rollBack();
                $error = 'Your current password is incorrect.';
            } else {
                $taken = $pdo->prepare('SELECT id FROM users WHERE username = :username AND id <> :id LIMIT 1');
                $taken->execute([':username' => $newUsername, ':id' => $userId]);
                if ($taken->fetchColumn()) {
                    $pdo->rollBack();
                    $error = 'That username is already taken. Try another one.';
                } else {
                    $oldUsername = (string)$row['username'];
                    $history = $pdo->prepare('INSERT INTO username_history (user_id, old_username) VALUES (:user_id, :old_username)');
                    $history->execute([':user_id' => $userId, ':old_username' => $oldUsername]);

                    $update = $pdo->prepare('UPDATE users SET username = :username WHERE id = :id');
                    $update->execute([':username' => $newUsername, ':id' => $userId]);
                    $pdo->commit();

                    // Rotate the session identifier after this sensitive account change.
                    session_regenerate_id(true);
                    $_SESSION['username'] = $newUsername;
                    $currentUsername = $newUsername;
                    $success = 'Your username has been changed. Your account, friends, followers, and inventory are unchanged.';
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Project Vapor username change error: ' . $e->getMessage());
            $error = 'The username could not be changed. It may already be taken, or username history storage may not be ready yet.';
        }
    }
    $_SESSION['username_change_csrf'] = bin2hex(random_bytes(32));
}

include __DIR__ . '/global.php';
?>
<main class="page-shell">
  <section class="panel username-change-panel">
    <p class="username-eyebrow">ACCOUNT SETTINGS</p>
    <h1>Change username</h1>
    <p class="username-intro">Your username appears on your profile and is used to log in. Your display name is separate.</p>
    <?php if ($error !== ''): ?><p class="username-alert" role="alert"><?php echo vapor_username_escape($error); ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p class="username-success" role="status"><?php echo vapor_username_escape($success); ?></p><?php endif; ?>
    <div class="username-current">Current username <strong>@<?php echo vapor_username_escape($currentUsername); ?></strong></div>
    <form method="post" class="username-form">
      <input type="hidden" name="csrf_token" value="<?php echo vapor_username_escape($_SESSION['username_change_csrf']); ?>">
      <label for="new-username">New username</label>
      <input id="new-username" name="new_username" type="text" minlength="3" maxlength="20" pattern="[A-Za-z0-9_]+" autocomplete="username" required>
      <small>3–20 characters. Letters, numbers, and underscores only.</small>
      <label for="current-password">Current password</label>
      <input id="current-password" name="current_password" type="password" autocomplete="current-password" required>
      <button class="button button-primary" type="submit">Change username</button>
    </form>
    <p class="username-note">Your previous username will be added to your profile's username history. Your account and saved items stay the same.</p>
    <a href="/account-settings.php">Back to settings</a>
  </section>
</main>
<style>
.username-change-panel{max-width:650px;margin:0 auto;padding:clamp(20px,5vw,36px)}.username-eyebrow{margin:0;color:#1769c2;font-size:12px;font-weight:850;letter-spacing:1.3px}.username-change-panel h1{margin:3px 0 7px;color:#183b63;font-size:clamp(28px,5vw,36px)}.username-intro{color:#65758b;margin:0 0 22px}.username-alert,.username-success{padding:12px 14px;border-radius:9px;margin:12px 0}.username-alert{background:#fff0f0;color:#9b2e38}.username-success{background:#eaf8ef;color:#216c3d}.username-current{display:flex;justify-content:space-between;gap:12px;padding:14px;border:1px solid #dce5ef;border-radius:10px;background:#f7faff;margin-bottom:20px}.username-current strong{overflow-wrap:anywhere}.username-form{display:grid;gap:8px}.username-form label{font-weight:750;color:#43536a;margin-top:8px}.username-form input{width:100%;min-height:46px;padding:11px 13px;border:1px solid #cbd8e7;border-radius:9px;font:inherit}.username-form small,.username-note{color:#65758b}.username-form button{justify-self:start;margin-top:12px}.username-note{margin:20px 0 12px}@media(max-width:480px){.username-current{align-items:flex-start;flex-direction:column}}
</style>
<?php include __DIR__ . '/footer.php'; ?>
