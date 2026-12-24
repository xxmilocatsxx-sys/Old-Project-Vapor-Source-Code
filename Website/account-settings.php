<?php
session_start();
require_once __DIR__ . '/db.php';
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}
function vapor_account_settings_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$myId = (int)$_SESSION['id'];
if (empty($_SESSION['account_settings_csrf'])) $_SESSION['account_settings_csrf'] = bin2hex(random_bytes(32));
$error = '';
$success = '';
$visibility = 'public';
$allowFriendRequests = 1;
$allowMessages = 1;
try {
    $load = $pdo->prepare('SELECT profile_visibility, allow_friend_requests, allow_messages FROM user_settings WHERE user_id = :id LIMIT 1');
    $load->execute([':id' => $myId]);
    $saved = $load->fetch(PDO::FETCH_ASSOC);
    if (is_array($saved)) {
        if (in_array($saved['profile_visibility'], ['public', 'friends', 'private'], true)) $visibility = $saved['profile_visibility'];
        $allowFriendRequests = (int)$saved['allow_friend_requests'] === 1 ? 1 : 0;
        $allowMessages = (int)$saved['allow_messages'] === 1 ? 1 : 0;
    }
} catch (PDOException $e) {
    $error = 'Settings storage is not ready yet. The SQL setup is saved for the final database step.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $choice = (string)($_POST['profile_visibility'] ?? '');
    $friendRequestsChoice = isset($_POST['allow_friend_requests']) ? 1 : 0;
    $messagesChoice = isset($_POST['allow_messages']) ? 1 : 0;
    if (!hash_equals($_SESSION['account_settings_csrf'], $token)) {
        $error = 'Your session check expired. Reload and try again.';
    } elseif (!in_array($choice, ['public', 'friends', 'private'], true)) {
        $error = 'Choose a valid profile visibility option.';
    } else {
        try {
            $save = $pdo->prepare('INSERT INTO user_settings (user_id, profile_visibility, allow_friend_requests, allow_messages) VALUES (:id, :visibility, :friend_requests, :messages) ON DUPLICATE KEY UPDATE profile_visibility = VALUES(profile_visibility), allow_friend_requests = VALUES(allow_friend_requests), allow_messages = VALUES(allow_messages)');
            $save->execute([':id' => $myId, ':visibility' => $choice, ':friend_requests' => $friendRequestsChoice, ':messages' => $messagesChoice]);
            $visibility = $choice;
            $allowFriendRequests = $friendRequestsChoice;
            $allowMessages = $messagesChoice;
            $success = 'Your privacy settings have been saved.';
        } catch (PDOException $e) {
            error_log('Project Vapor account settings error: ' . $e->getMessage());
            $error = 'Settings could not be saved yet. Apply SQL/account_settings.sql after the build is complete.';
        }
    }
    $_SESSION['account_settings_csrf'] = bin2hex(random_bytes(32));
}
include __DIR__ . '/global.php';
?>
<main class="page-shell">
  <section class="panel settings-panel">
    <p class="settings-eyebrow">ACCOUNT</p>
    <h1>Privacy settings</h1>
    <p class="settings-intro">Choose who can view your player profile. Your account and saved items are not deleted when you change this.</p>
    <?php if ($error !== ''): ?><div class="settings-alert" role="alert"><?php echo vapor_account_settings_escape($error); ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="settings-success" role="status"><?php echo vapor_account_settings_escape($success); ?></div><?php endif; ?>
    <form method="post" class="settings-form">
      <input type="hidden" name="csrf_token" value="<?php echo vapor_account_settings_escape($_SESSION['account_settings_csrf']); ?>">
      <fieldset>
        <legend>Who can view your profile?</legend>
        <label class="settings-choice"><input type="radio" name="profile_visibility" value="public" <?php echo $visibility === 'public' ? 'checked' : ''; ?>><span><strong>Everyone</strong><small>Any visitor can view your profile.</small></span></label>
        <label class="settings-choice"><input type="radio" name="profile_visibility" value="friends" <?php echo $visibility === 'friends' ? 'checked' : ''; ?>><span><strong>Friends only</strong><small>Only you and accepted friends can view it.</small></span></label>
        <label class="settings-choice"><input type="radio" name="profile_visibility" value="private" <?php echo $visibility === 'private' ? 'checked' : ''; ?>><span><strong>Only me</strong><small>Other players cannot view your profile.</small></span></label>
      </fieldset>
      <fieldset>
        <legend>Who can send you friend requests?</legend>
        <label class="settings-choice"><input type="checkbox" name="allow_friend_requests" value="1" <?php echo $allowFriendRequests ? 'checked' : ''; ?>><span><strong>Allow friend requests</strong><small>Turn this off to stop new friend requests.</small></span></label>
      </fieldset>
      <fieldset>
        <legend>Who can message you?</legend>
        <label class="settings-choice"><input type="checkbox" name="allow_messages" value="1" <?php echo $allowMessages ? 'checked' : ''; ?>><span><strong>Allow messages from friends</strong><small>Turn this off to stop new messages, even from friends.</small></span></label>
      </fieldset>
      <button class="button button-primary" type="submit">Save privacy settings</button>
      <div class="settings-security"><strong>Account security</strong><p>Update your public username separately from your display name.</p><a class="button button-outline" href="/change-username.php">Change username</a><p>Change your password regularly and never share it with anyone.</p><a class="button button-outline" href="/reset-password.php">Change password</a></div>
      <a class="settings-back" href="/dashboard.php">Back to account</a>
    </form>
  </section>
</main>
<style>
.settings-panel{max-width:760px;margin:0 auto;padding:clamp(20px,5vw,38px)}.settings-eyebrow{margin:0;color:#1769c2;font-size:12px;font-weight:850;letter-spacing:1.3px}.settings-panel h1{margin:3px 0 7px;color:#183b63;font-size:clamp(28px,5vw,36px)}.settings-intro{color:#65758b;margin:0 0 24px}.settings-alert,.settings-success{padding:12px 14px;border-radius:9px;margin:12px 0 18px}.settings-alert{background:#fff0f0;color:#9b2e38}.settings-success{background:#eaf8ef;color:#216c3d}.settings-form fieldset{border:0;padding:0;margin:0 0 22px}.settings-form legend{font-weight:800;margin-bottom:10px}.settings-choice{display:flex;align-items:flex-start;gap:12px;padding:15px;border:1px solid #dce5ef;border-radius:11px;margin:9px 0;cursor:pointer}.settings-choice input{margin-top:4px;accent-color:#1769c2}.settings-choice span{display:grid;gap:2px}.settings-choice small{color:#65758b}.settings-security{border-top:1px solid #e4ebf3;margin-top:24px;padding-top:20px}.settings-security p{color:#65758b;margin:4px 0 12px}.settings-back{margin-left:15px;font-weight:700}@media(max-width:480px){.settings-back{display:block;margin:14px 0 0}}
</style>
