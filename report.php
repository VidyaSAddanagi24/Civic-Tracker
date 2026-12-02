<?php
require_once __DIR__ . '/config/db.php';
require_login();

$errors = [];
$old = ['title' => '', 'category' => '', 'description' => '', 'latitude' => '', 'longitude' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) $old[$k] = trim($_POST[$k] ?? '');

    if (!csrf_ok($_POST['csrf'] ?? null))                           $errors[] = 'Session expired, please try again.';
    if ($old['title'] === '' || mb_strlen($old['title']) > 150)     $errors[] = 'Title is required (max 150 characters).';
    if (!in_array($old['category'], CATEGORIES, true))              $errors[] = 'Pick a valid category.';
    if ($old['description'] === '' || mb_strlen($old['description']) > 2000) $errors[] = 'Description is required (max 2000 characters).';

    $lat = filter_var($old['latitude'],  FILTER_VALIDATE_FLOAT);
    $lng = filter_var($old['longitude'], FILTER_VALIDATE_FLOAT);
    if ($lat === false || $lng === false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        $errors[] = 'Please click on the map to drop a pin at the issue location.';
    }

    [$imagePath, $uploadErr] = save_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
    if ($uploadErr) $errors[] = $uploadErr;

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO issues (user_id, title, category, description, image_path, latitude, longitude)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([user()['id'], $old['title'], $old['category'], $old['description'], $imagePath, $lat, $lng]);
        flash('success', 'Issue reported. Thanks for helping your community!');
        redirect('index.php');
    }
    // validation failed after a good upload -> don't leave an orphan file
    if ($imagePath) @unlink(__DIR__ . '/' . $imagePath);
}

$pageTitle = 'Report an Issue';
$useMap = true;
$pageScripts = ['assets/js/report.js'];
include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-9">
    <div class="card shadow-sm border-0">
      <div class="card-body p-4">
        <h3 class="mb-3"><i class="bi bi-megaphone"></i> Report a civic issue</h3>
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

        <form method="post" enctype="multipart/form-data" novalidate id="reportForm">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="latitude"  id="latitude"  value="<?= e($old['latitude']) ?>">
          <input type="hidden" name="longitude" id="longitude" value="<?= e($old['longitude']) ?>">

          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">Title</label>
              <input type="text" name="title" class="form-control" maxlength="150" value="<?= e($old['title']) ?>" placeholder="e.g. Deep pothole near bus stop" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Category</label>
              <select name="category" class="form-select" required>
                <option value="">Choose...</option>
                <?php foreach (CATEGORIES as $c): ?>
                  <option value="<?= e($c) ?>" <?= $old['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Description</label>
              <textarea name="description" id="description" rows="4" class="form-control" maxlength="2000" required><?= e($old['description']) ?></textarea>
              <div class="form-text text-end"><span id="descCount">0</span>/2000</div>
            </div>
            <div class="col-12">
              <label class="form-label">Photo <span class="text-muted">(optional, JPG/PNG/WEBP, max 2MB)</span></label>
              <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/webp">
              <img id="imgPreview" class="d-none img-thumbnail mt-2" alt="Preview">
            </div>
            <div class="col-12">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label mb-0">Location <span class="text-muted">(click the map to drop a pin)</span></label>
                <button type="button" id="locateMe" class="btn btn-sm btn-outline-secondary"><i class="bi bi-crosshair"></i> Use my location</button>
              </div>
              <div id="pickMap" data-lat="<?= e((string)MAP_CENTER[0]) ?>" data-lng="<?= e((string)MAP_CENTER[1]) ?>"></div>
              <div class="form-text" id="coordText">No pin placed yet.</div>
            </div>
            <div class="col-12">
              <button class="btn btn-primary px-4" id="submitBtn"><i class="bi bi-send"></i> Submit report</button>
              <a href="index.php" class="btn btn-link">Cancel</a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
