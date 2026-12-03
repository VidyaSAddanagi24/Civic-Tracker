<?php
require_once __DIR__ . '/config/db.php';
require_login();

$me = db()->prepare('SELECT id, name, email, role, password FROM users WHERE id = ?');
$me->execute([user()['id']]);
$me = $me->fetch();
if (!$me) { redirect('logout.php'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current'] ?? '';
    $new     = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (!csrf_ok($_POST['csrf'] ?? null)) {
        $errors[] = 'Session expired, please try again.';
    } elseif (login_blocked($me['email'])) {
        $errors[] = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } elseif (!password_verify($current, $me['password'])) {
        record_failed_login($me['email']);          // stops someone with a stolen session guessing the password
        $errors[] = 'Your current password is not correct.';
    } else {
        if (strlen($new) < 8)       $errors[] = 'New password must be at least 8 characters.';
        if ($new !== $confirm)      $errors[] = 'The new passwords do not match.';
        if ($new === $current)      $errors[] = 'Choose a password you have not used just now.';
        if (!$errors) {
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            clear_failed_logins($me['email']);
            session_regenerate_id(true);
            flash('success', 'Password updated.');
            redirect('account.php');
        }
    }
}

$pageTitle   = 'My account';
$pageScripts = ['assets/js/auth.js'];
include __DIR__ . '/includes/header.php';
?>
<div class="mb-4">
  <h1 class="h3 fw-bold mb-1">My account</h1>
  <p class="text-muted mb-0">Your details and password.</p>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card"><div class="card-body p-4">
      <div class="fw-semibold mb-3">Profile</div>
      <dl class="row mb-0 small">
        <dt class="col-4 text-muted fw-normal">Name</dt><dd class="col-8"><?= e($me['name']) ?></dd>
        <dt class="col-4 text-muted fw-normal">Email</dt><dd class="col-8"><?= e($me['email']) ?></dd>
        <dt class="col-4 text-muted fw-normal">Role</dt><dd class="col-8 text-capitalize"><?= e($me['role']) ?></dd>
      </dl>
    </div></div>
  </div>

  <div class="col-lg-7">
    <div class="card"><div class="card-body p-4">
      <div class="fw-semibold mb-3">Change password</div>
      <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle"></i> <?= e($er) ?></div><?php endforeach; ?>
      <form method="post" novalidate data-loading>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="mb-3">
          <label class="form-label" for="current">Current password</label>
          <input type="password" name="current" id="current" class="form-control" autocomplete="current-password" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">New password</label>
          <div class="input-group">
            <input type="password" name="password" id="password" class="form-control" minlength="8" autocomplete="new-password" required>
            <button type="button" class="btn btn-outline-secondary" data-toggle-pw="password" title="Show or hide password"><i class="bi bi-eye"></i></button>
          </div>
          <div class="strength mt-2"><span></span></div>
          <div class="form-text" id="pwHint">Use at least 8 characters.</div>
        </div>
        <div class="mb-4">
          <label class="form-label" for="confirm">Confirm new password</label>
          <input type="password" name="confirm" id="confirm" class="form-control" minlength="8" autocomplete="new-password" required>
          <div class="invalid-feedback">Passwords do not match.</div>
        </div>
        <button type="submit" class="btn btn-primary px-4">Update password</button>
      </form>
    </div></div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>