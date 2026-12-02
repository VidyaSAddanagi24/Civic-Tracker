<?php
declare(strict_types=1);

/* ---------- Settings (edit these) ---------- */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'civic_tracker';
const DB_USER = 'root';
const DB_PASS = '';
const MAP_CENTER = [12.9716, 77.5946];   // default map centre [lat, lng] - change to your city
const MAX_UPLOAD = 2 * 1024 * 1024;      // 2MB
const CATEGORIES = ['Pothole', 'Garbage', 'Streetlight', 'Water Leakage', 'Other'];
const STATUSES   = ['Pending', 'In Progress', 'Resolved'];

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------- PDO (single shared connection) ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

/* ---------- Helpers ---------- */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url)
{
    header('Location: ' . $url);
    exit;
}

function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!user()) redirect('login.php');
}

function require_admin(): void
{
    require_login();
    if (user()['role'] !== 'admin') {
        http_response_code(403);
        exit('403 - Admins only');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_ok(?string $t): bool
{
    return $t !== null && hash_equals($_SESSION['csrf'] ?? '', $t);
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function json_out(array $data, int $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/* Secure image upload: size + real MIME sniffing + random filename.
   Returns [relative_path|null, error|null]. No file chosen => [null, null]. */
function save_upload(array $file): array
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($err !== UPLOAD_ERR_OK)      return [null, 'Upload failed, please try again.'];
    if ($file['size'] > MAX_UPLOAD)  return [null, 'Image must be 2MB or smaller.'];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        return [null, 'Only JPG, PNG or WEBP images are allowed.'];
    }

    $dir = __DIR__ . '/../uploads/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        return [null, 'Could not save the image.'];
    }
    return ['uploads/' . $name, null];
}

function status_class(string $s): string
{
    return ['Pending' => 'warning text-dark', 'In Progress' => 'info text-dark', 'Resolved' => 'success'][$s] ?? 'secondary';
}

/* One issue card (used by the AJAX feed). Everything is escaped with e(). */
function render_issue_card(array $i): string
{
    ob_start(); ?>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100 shadow-sm issue-card" data-card="<?= (int)$i['id'] ?>" data-title="<?= e($i['title']) ?>" data-desc="<?= e($i['description']) ?>">
        <?php if ($i['image_path']): ?>
          <img src="<?= e($i['image_path']) ?>" class="card-img-top issue-img" alt="Issue photo" loading="lazy">
        <?php endif; ?>
        <div class="card-body d-flex flex-column">
          <div class="d-flex justify-content-between mb-2">
            <span class="badge bg-<?= status_class($i['status']) ?>"><?= e($i['status']) ?></span>
            <span class="badge text-bg-light border"><?= e($i['category']) ?></span>
          </div>
          <h5 class="card-title"><?= e($i['title']) ?></h5>
          <p class="card-text text-muted small flex-grow-1"><?= e(mb_strimwidth($i['description'], 0, 140, '…')) ?></p>

          <?php if ($i['admin_note'] || $i['resolved_image']): ?>
            <div class="border rounded p-2 mb-2 small bg-success-subtle">
              <div class="fw-semibold text-success"><i class="bi bi-patch-check-fill"></i> Authority update</div>
              <?php if ($i['admin_note']): ?><div><?= e($i['admin_note']) ?></div><?php endif; ?>
              <?php if ($i['resolved_image']): ?>
                <img src="<?= e($i['resolved_image']) ?>" class="img-fluid rounded mt-2" alt="After photo" loading="lazy">
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <div class="d-flex justify-content-between align-items-center mt-2">
            <small class="text-muted"><i class="bi bi-person"></i> <?= e($i['author']) ?> &middot; <?= e(date('d M Y', strtotime($i['created_at']))) ?></small>
            <div class="btn-group btn-group-sm">
              <button type="button" class="btn btn-outline-secondary locate-btn" title="Show on map"
                      data-id="<?= (int)$i['id'] ?>" data-lat="<?= e((string)$i['latitude']) ?>" data-lng="<?= e((string)$i['longitude']) ?>">
                <i class="bi bi-geo-alt"></i>
              </button>
              <button type="button" class="btn <?= $i['voted'] ? 'btn-primary' : 'btn-outline-primary' ?> upvote-btn" data-id="<?= (int)$i['id'] ?>">
                <i class="bi bi-hand-thumbs-up"></i> <span class="count"><?= (int)$i['upvote_count'] ?></span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php
    return ob_get_clean();
}
