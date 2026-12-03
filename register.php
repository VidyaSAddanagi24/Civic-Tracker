<?php
require_once __DIR__ . '/config/db.php';
if (user()) redirect('index.php');

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = strtolower(trim($_POST['email'] ?? ''));
    $pass    = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (!csrf_ok($_POST['csrf'] ?? null))              $errors[] = 'Session expired, please try again.';
    if ($name === '' || mb_strlen($name) > 100)        $errors[] = 'Enter your name (max 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))    $errors[] = 'Enter a valid email address.';
    if (strlen($pass) < 8)                             $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $confirm)                            $errors[] = 'Passwords do not match.';

    if (!$errors) {
        try {
            // role is ALWAYS citizen here; admins are created manually in the DB
            $stmt = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, "citizen")');
            $stmt->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)db()->lastInsertId(), 'name' => $name, 'role' => 'citizen'];
            flash('success', 'Welcome aboard, ' . $name . '!');
            redirect('index.php');
        } catch (PDOException $ex) {
            $errors[] = $ex->getCode() === '23000' ? 'That email is already registered.' : 'Something went wrong, try again.';
        }
    }
}

$pageTitle   = 'Create account';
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
      <h1 class="h3 fw-bold mb-1">Create your account</h1>
      <p class="text-muted mb-4">Takes less than a minute.</p>
      <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle"></i> <?= e($er) ?></div><?php endforeach; ?>
      <form method="post" novalidate data-loading>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="mb-3">
          <label class="form-label" for="name">Full name</label>
          <input type="text" name="name" id="name" class="form-control" value="<?= e($name) ?>" autocomplete="name" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label" for="email">Email address</label>
          <input type="email" name="email" id="email" class="form-control" value="<?= e($email) ?>" autocomplete="email" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <div class="input-group">
            <input type="password" name="password" id="password" class="form-control" minlength="8" autocomplete="new-password" required>
            <button type="button" class="btn btn-outline-secondary" data-toggle-pw="password" title="Show or hide password"><i class="bi bi-eye"></i></button>
          </div>
          <div class="strength mt-2"><span></span></div>
          <div class="form-text" id="pwHint">Use at least 8 characters.</div>
        </div>
        <div class="mb-4">
          <label class="form-label" for="confirm">Confirm password</label>
          <input type="password" name="confirm" id="confirm" class="form-control" minlength="8" autocomplete="new-password" required>
          <div class="invalid-feedback">Passwords do not match.</div>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2">Create account</button>
      </form>
      <p class="text-center text-muted mt-4 mb-0">Already registered? <a href="login.php" class="fw-medium">Sign in</a></p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>