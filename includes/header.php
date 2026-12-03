<?php
require_once __DIR__ . '/../config/db.php';
$u         = user();
$pageTitle = $pageTitle ?? 'Civic Tracker';
$useMap    = $useMap ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?> | Civic Tracker</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <?php if ($useMap): ?>
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
  <?php endif; ?>
  <link href="assets/css/style.css" rel="stylesheet">
  <script>try{document.documentElement.setAttribute("data-bs-theme",localStorage.getItem("theme")||"light")}catch(e){}</script>
</head>
<body>
<?php $current = basename($_SERVER['SCRIPT_NAME']); ?>
<nav class="navbar navbar-expand-md sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="index.php"><span class="brand-mark"><i class="bi bi-geo-alt-fill"></i></span> Civic Tracker</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto ms-md-3">
        <?php if ($u): ?>
          <li class="nav-item"><a class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>" href="index.php">Feed &amp; Map</a></li>
          <li class="nav-item"><a class="nav-link <?= $current === 'report.php' ? 'active' : '' ?>" href="report.php">Report Issue</a></li>
          <?php if ($u['role'] === 'admin'): ?>
            <li class="nav-item"><a class="nav-link <?= $current === 'admin.php' ? 'active' : '' ?>" href="admin.php">Admin</a></li>
          <?php endif; ?>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav align-items-md-center gap-md-2">
        <li class="nav-item my-1 my-md-0"><button id="themeToggle" class="btn btn-sm btn-outline-secondary" type="button" title="Toggle dark mode"></button></li>
        <?php if ($u): ?>
          <li class="nav-item"><a class="nav-link <?= $current === 'account.php' ? 'active' : '' ?>" href="account.php"><i class="bi bi-person-circle"></i> <?= e($u['name']) ?></a></li>
          <li class="nav-item"><a class="btn btn-sm btn-outline-secondary" href="logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
          <li class="nav-item"><a class="btn btn-sm btn-primary" href="register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php foreach (take_flash() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
    <?= e($f['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endforeach; ?>