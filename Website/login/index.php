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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Enter both your username and password.';
        } else {
            try {
                $stmt = $pdo->prepare('SELECT id, username, password FROM users WHERE username = :username LIMIT 1');
                $stmt->execute([':username' => $username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['loggedin'] = true;
                    $_SESSION['id'] = (int)$user['id'];
                    $_SESSION['username'] = $user['username'];
                    unset($_SESSION['csrf_token']);
                    header('Location: ../dashboard.php');
                    exit;
                }
                $error = 'Invalid username or password.';
            } catch (PDOException $e) {
                error_log('Project Vapor login error: ' . $e->getMessage());
                $error = 'Login is temporarily unavailable. Please try again later.';
            }
        }
    }
}

function vapor_login_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

include __DIR__ . '/../global.php';
?>
<main class="page-shell">
  <section class="panel account-card">
    <style>
      .account-card{max-width:480px;margin:22px auto;padding:clamp(22px,5vw,36px)}
      .account-card h1{margin:0 0 6px;font-size:30px;color:#183b63}
      .account-card .intro{margin:0 0 24px;color:#65758b}
      .account-card label{display:block;font-weight:700;margin:16px 0 7px}
      .account-card input{width:100%;min-height:46px;padding:11px 13px;border:1px solid #cbd8e7;border-radius:9px;font:inherit}
      .account-card input:focus{outline:3px solid #1769c222;border-color:#1769c2}
      .account-card button{width:100%;margin-top:22px;cursor:pointer;font:inherit}
      .account-error{background:#fff0f0;border:1px solid #f2caca;color:#9a2525;padding:11px 13px;border-radius:9px}
      .account-foot{text-align:center;margin:20px 0 0;color:#65758b}
    </style>
    <h1>Welcome back</h1>
    <p class="intro">Log in to continue to Project Vapor.</p>
    <?php if ($error !== ''): ?><p class="account-error" role="alert"><?php echo vapor_login_escape($error); ?></p><?php endif; ?>
    <form method="post" action="">
      <input type="hidden" name="csrf_token" value="<?php echo vapor_login_escape($_SESSION['csrf_token']); ?>">
      <label for="username">Username</label>
      <input id="username" name="username" type="text" maxlength="50" autocomplete="username" required value="<?php echo vapor_login_escape($username); ?>">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
      <button class="button button-primary" type="submit">Log in</button>
    </form>
    <p class="account-foot">New to Project Vapor? <a href="../register/">Create an account</a>.</p>
  </section>
</main>
<?php include __DIR__ . '/../footer.php'; ?>
