<?php
require_once __DIR__ . '/config/db.php';
if (user()) redirect('index.php');

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_substr(strtolower(trim($_POST['email'] ?? '')), 0, 150);
    $pass  = $_POST['password'] ?? '';

    if (!csrf_ok($_POST['csrf'] ?? null)) {
        $error = 'Session expired, please try again.';
    } elseif (login_blocked($email)) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $stmt = db()->prepare('SELECT id, name, password, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        // always run a hash check so timing does not reveal whether the email exists
        $valid = password_verify($pass, $row['password'] ?? DUMMY_HASH);

        if ($row && $valid) {
            clear_failed_logins($email);
            if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                    ->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
            }
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$row['id'], 'name' => $row['name'], 'role' => $row['role']];
            $_SESSION['last'] = time();
            redirect($row['role'] === 'admin' ? 'admin.php' : 'index.php');
        }
        record_failed_login($email);
        $error = 'Invalid email or password.';
    }
}

$pageTitle   = 'Login';
$pageScripts = ['assets/js/auth.js'];
include __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
  <div class="auth-grid">
    <aside class="auth-side">
      <div>
        <div class="d-flex align-items-center gap-2 mb-4"><span class="brand-mark" style="background:rgba(255,255,255,.12)"><i class="bi bi-geo-alt-fill"></i></span><span class="fw-semibold">Civic Tracker</span></div>
        <h2 class="h3 fw-bold mb-3">Better neighbourhoods start with a report</h2>
        <p class="hero-sub mb-4">Help your community get problems seen and fixed faster.</p>
        <ul class="list-unstyled auth-points mb-0">
          <li><i class="bi bi-pin-map"></i><span>Pin the exact location on a map</span></li>
          <li><i class="bi bi-hand-thumbs-up"></i><span>Upvote the issues that matter most</span></li>
          <li><i class="bi bi-check2-circle"></i><span>Follow each case until it is resolved</span></li>
        </ul>
      </div>
      <small class="hero-sub">&copy; <?= date('Y') ?> Civic Tracker</small>
    </aside>
    <div class="auth-main">
      <h1 class="h3 fw-bold mb-1">Sign in</h1>
      <p class="text-muted mb-4">Welcome back. Enter your details to continue.</p>
      <?php if ($error): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle"></i> <?= e($error) ?></div><?php endif; ?>
      <form method="post" data-loading>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="mb-3">
          <label class="form-label" for="email">Email address</label>
          <input type="email" name="email" id="email" class="form-control" value="<?= e($email) ?>" autocomplete="username" required autofocus>
        </div>
        <div class="mb-4">
          <label class="form-label" for="password">Password</label>
          <div class="input-group">
            <input type="password" name="password" id="password" class="form-control" autocomplete="current-password" required>
            <button type="button" class="btn btn-outline-secondary" data-toggle-pw="password" title="Show or hide password"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2">Sign in</button>
      </form>
      <p class="text-center text-muted mt-4 mb-0">New to Civic Tracker? <a href="register.php" class="fw-medium">Create an account</a></p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>