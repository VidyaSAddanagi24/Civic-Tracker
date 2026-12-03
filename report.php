
<?php
require_once __DIR__ . '/config/db.php';
require_login();

$errors = [];
$imagePath = null;

$old = [
    'title' => '',
    'category' => '',
    'description' => '',
    'latitude' => '',
    'longitude' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($old as $k => $_) {
        $old[$k] = trim($_POST[$k] ?? '');
    }

    // Validate CSRF
    if (!csrf_ok($_POST['csrf'] ?? null)) {
        $errors[] = 'Session expired, please try again.';
    }

    // Validate title
    if ($old['title'] === '' || mb_strlen($old['title']) > 150) {
        $errors[] = 'Title is required (max 150 characters).';
    }

    // Validate category
    if (!in_array($old['category'], CATEGORIES, true)) {
        $errors[] = 'Pick a valid category.';
    }

    // Validate description
    if ($old['description'] === '' || mb_strlen($old['description']) > 2000) {
        $errors[] = 'Description is required (max 2000 characters).';
    }

    // Validate location
    $lat = filter_var($old['latitude'], FILTER_VALIDATE_FLOAT);
    $lng = filter_var($old['longitude'], FILTER_VALIDATE_FLOAT);

    if (
        $lat === false ||
        $lng === false ||
        $lat < -90 || $lat > 90 ||
        $lng < -180 || $lng > 180
    ) {
        $errors[] = 'Please click on the map to drop a pin at the issue location.';
    }

    // Validate logged-in user against the database
    $currentUser = user();
    $userId = $currentUser['id'] ?? null;

    if (!$userId) {
        $errors[] = 'Your login session is invalid. Please log out and log in again.';
    } else {
        $userCheck = db()->prepare(
            'SELECT id FROM users WHERE id = ?'
        );
        $userCheck->execute([$userId]);

        if (!$userCheck->fetchColumn()) {
            $errors[] = 'Your login session is outdated. Please log out and log in again.';
        }
    }

    // Upload image
    [$imagePath, $uploadErr] = save_upload(
        $_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]
    );

    if ($uploadErr) {
        $errors[] = $uploadErr;
    }

    // Insert complaint only when all validations pass
    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO issues
                (user_id, title, category, description, image_path, latitude, longitude)
                VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $userId,
                $old['title'],
                $old['category'],
                $old['description'],
                $imagePath,
                $lat,
                $lng
            ]);

            flash('success', 'Issue reported. Thanks for helping your community!');
            redirect('index.php');

        } catch (PDOException $e) {
            error_log('Issue submission error: ' . $e->getMessage());
            $errors[] = 'Unable to submit your report. Please try again.';
        }
    }

    // Remove uploaded image if submission failed
    if ($errors && $imagePath) {
        @unlink(__DIR__ . '/' . $imagePath);
        $imagePath = null;
    }
}

$pageTitle   = 'Report an Issue';
$useMap      = true;
$pageScripts = ['assets/js/report.js'];

include __DIR__ . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Report an issue</h1>
    <p class="text-muted mb-0">
        Give authorities the details they need to act quickly.
    </p>
</div>

<?php foreach ($errors as $er): ?>
    <div class="alert alert-danger py-2">
        <i class="bi bi-exclamation-circle"></i>
        <?= e($er) ?>
    </div>
<?php endforeach; ?>

<form method="post" enctype="multipart/form-data" novalidate id="reportForm">

    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="latitude" id="latitude" value="<?= e($old['latitude']) ?>">
    <input type="hidden" name="longitude" id="longitude" value="<?= e($old['longitude']) ?>">

    <div class="row g-4">

        <div class="col-lg-8">

            <!-- Issue details -->
            <div class="card mb-4">
                <div class="card-body p-4">

                    <div class="section-title">
                        <span class="step-num">1</span> Issue details
                    </div>

                    <div class="row g-3">

                        <div class="col-md-8">
                            <label class="form-label" for="title">Title</label>
                            <input
                                type="text"
                                name="title"
                                id="title"
                                class="form-control"
                                maxlength="150"
                                value="<?= e($old['title']) ?>"
                                placeholder="e.g. Deep pothole near the bus stop"
                                required
                            >
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="category">Category</label>
                            <select name="category" id="category" class="form-select" required>
                                <option value="">Select...</option>
                                <?php foreach (CATEGORIES as $c): ?>
                                    <option value="<?= e($c) ?>"
                                        <?= $old['category'] === $c ? 'selected' : '' ?>>
                                        <?= e($c) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="description">Description</label>
                            <textarea
                                name="description"
                                id="description"
                                rows="4"
                                class="form-control"
                                maxlength="2000"
                                placeholder="What is the problem, and how long has it been there?"
                                required
                            ><?= e($old['description']) ?></textarea>

                            <div class="form-text text-end">
                                <span id="descCount">0</span>/2000
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Photo -->
            <div class="card mb-4">
                <div class="card-body p-4">

                    <div class="section-title">
                        <span class="step-num">2</span>
                        Photo <span class="text-muted fw-normal">(optional)</span>
                    </div>

                    <div class="dropzone" id="dropzone" tabindex="0"
                         role="button" aria-label="Upload a photo">

                        <i class="bi bi-cloud-arrow-up"></i>

                        <div class="fw-medium mt-1">
                            Drag a photo here or
                            <span class="text-primary">browse</span>
                        </div>

                        <div class="small text-muted">
                            JPG, PNG or WEBP, up to 2MB
                        </div>

                        <input
                            type="file"
                            name="image"
                            id="image"
                            class="d-none"
                            accept="image/jpeg,image/png,image/webp"
                        >
                    </div>

                    <div id="fileInfo"
                         class="d-none d-flex align-items-center gap-3 border rounded p-2 mt-3">

                        <img id="imgPreview" class="thumb" alt="Selected photo">

                        <div class="flex-grow-1 small" style="min-width:0">
                            <div id="fileName" class="fw-medium text-truncate"></div>
                            <div id="fileSize" class="text-muted"></div>
                        </div>

                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                id="fileRemove">Remove</button>
                    </div>

                </div>
            </div>

            <!-- Location -->
            <div class="card mb-4">
                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <div class="section-title mb-0">
                            <span class="step-num">3</span> Location
                        </div>

                        <button type="button" id="locateMe"
                                class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-crosshair"></i> Use my location
                        </button>

                    </div>

                    <p class="small text-muted">
                        Click the map to drop a pin. You can drag the pin to fine tune it.
                    </p>

                    <div
                        id="pickMap"
                        data-lat="<?= e((string)MAP_CENTER[0]) ?>"
                        data-lng="<?= e((string)MAP_CENTER[1]) ?>"
                    ></div>

                    <div class="form-text mt-2" id="coordText">
                        No pin placed yet.
                    </div>

                </div>
            </div>

            <!-- Submit -->
            <div class="d-flex gap-2">

                <button type="submit" class="btn btn-primary px-4" id="submitBtn">
                    <i class="bi bi-send"></i> Submit report
                </button>

                <a href="index.php" class="btn btn-outline-secondary">
                    Cancel
                </a>

            </div>

        </div>

        <!-- Tips -->
        <div class="col-lg-4">

            <div class="card tips-card">
                <div class="card-body p-4">

                    <div class="fw-semibold mb-3">
                        <i class="bi bi-lightbulb"></i>
                        Tips for a good report
                    </div>

                    <ul class="list-unstyled small mb-0 tips">
                        <li><i class="bi bi-check2"></i> Pin the exact spot, not just the street</li>
                        <li><i class="bi bi-check2"></i> Add a clear photo taken in good light</li>
                        <li><i class="bi bi-check2"></i> Say what is wrong and how long it has been there</li>
                        <li><i class="bi bi-check2"></i> Report one issue at a time</li>
                    </ul>

                </div>
            </div>

        </div>

    </div>
</form>

<?php include __DIR__ . '/includes/footer.php'; ?>
