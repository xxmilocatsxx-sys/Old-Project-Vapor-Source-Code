<?php
session_start();

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../settings.php';

if (!empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header('Location: ../dashboard.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$username = '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
            $error = 'Username must be 3–20 characters and use only letters, numbers, or underscores.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif (strlen($password) > 72) {
            $error = 'Password must be 72 bytes or fewer.';
        } elseif ($password !== $confirmPassword) {
            $error = 'The passwords do not match.';
        } else {
            try {
                $check = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
                $check->execute([':username' => $username]);

                if ($check->fetch(PDO::FETCH_ASSOC)) {
                    $error = 'That username is already taken. Try another one.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $insert = $pdo->prepare('INSERT INTO users (username, password) VALUES (:username, :password)');
                    $insert->execute([':username' => $username, ':password' => $hash]);
                    unset($_SESSION['csrf_token']);
                    header('Location: ../login/?created=1');
                    exit;
                }
            } catch (PDOException $e) {
                error_log('Project Vapor registration error: ' . $e->getMessage());
                $error = 'Account creation is temporarily unavailable. Please try again later.';
            }
        }
    }
}

function vapor_register_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

include __DIR__ . '/../global.php';
?>
<main class="page-shell">
  <section class="panel account-card">
    <style>
      .account-card{max-width:500px;margin:22px auto;padding:clamp(22px,5vw,36px)}
      .account-card h1{margin:0 0 6px;font-size:30px;color:#183b63}
      .account-card .intro{margin:0 0 24px;color:#65758b}
      .account-card label{display:block;font-weight:700;margin:16px 0 7px}
      .account-card input{width:100%;min-height:46px;padding:11px 13px;border:1px solid #cbd8e7;border-radius:9px;font:inherit}
      .account-card input:focus{outline:3px solid #1769c222;border-color:#1769c2}
      .account-card button{width:100%;margin-top:22px;cursor:pointer;font:inherit}
      .account-error{background:#fff0f0;border:1px solid #f2caca;color:#9a2525;padding:11px 13px;border-radius:9px}
      .account-foot{text-align:center;margin:20px 0 0;color:#65758b}
      .account-hint{font-size:13px;color:#65758b;margin:6px 0 0}
    </style>
    <h1>Create your account</h1>
    <p class="intro">Join the Project Vapor community.</p>
    <?php if ($error !== ''): ?><p class="account-error" role="alert"><?php echo vapor_register_escape($error); ?></p><?php endif; ?>
    <form method="post" action="">
      <input type="hidden" name="csrf_token" value="<?php echo vapor_register_escape($_SESSION['csrf_token']); ?>">
      <label for="username">Username</label>
      <input id="username" name="username" type="text" minlength="3" maxlength="20" pattern="[A-Za-z0-9_]+" autocomplete="username" required value="<?php echo vapor_register_escape($username); ?>">
      <p class="account-hint">3–20 characters. Letters, numbers, and underscores only.</p>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
      <p class="account-hint">Use at least 8 characters. Keep it private and don't reuse another site's password.</p>
      <label for="confirm_password">Confirm password</label>
      <input id="confirm_password" name="confirm_password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
      <button class="button button-primary" type="submit">Create account</button>
    </form>
    <p class="account-foot">Already have an account? <a href="../login/">Log in</a>.</p>
  </section>
</main>
<?php include __DIR__ . '/../footer.php'; ?>
