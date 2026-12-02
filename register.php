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

$pageTitle = 'Register';
include __DIR__ . '/includes/header.php';
?>
<div class="card auth-card shadow">
  <div class="card-body p-4">
    <h3 class="mb-1">Create account</h3>
    <p class="text-muted">Report issues and help fix your neighbourhood.</p>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="mb-3"><label class="form-label">Full name</label>
        <input type="text" name="name" class="form-control" value="<?= e($name) ?>" required></div>
      <div class="mb-3"><label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required></div>
      <div class="mb-3"><label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" minlength="8" required></div>
      <div class="mb-3"><label class="form-label">Confirm password</label>
        <input type="password" name="confirm" class="form-control" minlength="8" required></div>
      <button class="btn btn-primary w-100">Register</button>
    </form>
    <p class="text-center mt-3 mb-0">Already have an account? <a href="login.php">Login</a></p>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
