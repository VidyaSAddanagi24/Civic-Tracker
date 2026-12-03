<?php
declare(strict_types=1);

/* ---------- Settings ----------
   Real passwords live in config/config.local.php (copy config.local.php.example).
   Never publish that file. Anything not set there falls back to these defaults. */
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';

defined('APP_ENV')    || define('APP_ENV', 'development');      // set to 'production' on the live site
defined('DB_HOST')    || define('DB_HOST', '127.0.0.1');
defined('DB_NAME')    || define('DB_NAME', 'civic_tracker');
defined('DB_USER')    || define('DB_USER', 'root');
defined('DB_PASS')    || define('DB_PASS', '');
defined('MAP_CENTER') || define('MAP_CENTER', [12.9716, 77.5946]);  // default map centre [lat, lng]

const MAX_UPLOAD  = 2 * 1024 * 1024;     // 2MB
const MAX_PIXELS  = 25000000;            // refuse huge images (memory bombs)
const MAX_EDGE    = 1600;                // uploaded photos are resized to this
const SESSION_IDLE = 7200;               // log out after 2 idle hours
const LOGIN_MAX_TRIES = 5;               // per email + IP ...
const LOGIN_MAX_PER_IP = 20;             // ... and per IP, within 15 minutes
const DUMMY_HASH  = '$2y$10$JoKMOe7BBosYhHje5N.FnO/MzR1QWOMN7auWkA8KmXwOLjYGfpXFG';  // keeps login timing equal for unknown emails
const CATEGORIES = ['Pothole', 'Garbage', 'Streetlight', 'Water Leakage', 'Other'];
const STATUSES   = ['Pending', 'In Progress', 'Resolved'];

/* ---------- Errors: never show details to visitors in production ---------- */
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/app.log');
ini_set('display_errors', APP_ENV === 'production' ? '0' : '1');
if (APP_ENV === 'production') {
    set_exception_handler(function (Throwable $e) {
        error_log((string)$e);
        http_response_code(500);
        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Server error']);
        } else {
            echo 'Something went wrong. Please try again in a moment.';
        }
    });
}

/* ---------- HTTPS, security headers, session ---------- */
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
    if ($isHttps && APP_ENV === 'production') header('Strict-Transport-Security: max-age=15552000');
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $isHttps]);
    session_start();
}
// idle timeout
if (!empty($_SESSION['user'])) {
    if (time() - ($_SESSION['last'] ?? time()) > SESSION_IDLE) {
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        $_SESSION['last'] = time();
    }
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

/* ---------- Real visitor IP + login rate limiting (table: login_attempts) ---------- */

/* Is $ip inside $cidr?  Works for IPv4 and IPv6. */
function ip_in_cidr(string $ip, string $cidr): bool
{
    [$net, $bits] = explode('/', $cidr) + [1 => null];
    $a = @inet_pton($ip); $b = @inet_pton($net);
    if ($a === false || $b === false || strlen($a) !== strlen($b)) return false;
    $bits = (int)$bits; $bytes = intdiv($bits, 8); $rest = $bits % 8;
    if ($bytes && substr($a, 0, $bytes) !== substr($b, 0, $bytes)) return false;
    if ($rest === 0) return true;
    $mask = (0xFF << (8 - $rest)) & 0xFF;
    return (ord($a[$bytes]) & $mask) === (ord($b[$bytes]) & $mask);
}

/* A real, public internet address (not private, loopback, reserved or carrier-grade NAT). */
function is_public_ip(string $ip): bool
{
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
        && !ip_in_cidr($ip, '100.64.0.0/10');
}

/* The visitor's real IP, with no configuration needed.
   - Direct visitor: use the connection address (headers are ignored, so they cannot be faked).
   - Behind a hosting platform / reverse proxy (connection comes from a private address):
     trust X-Forwarded-For, reading it from the right and taking the first public address.
   - Behind Cloudflare (connection comes from a Cloudflare address): trust CF-Connecting-IP.
   IPv6 visitors are grouped by /64 so they cannot dodge the limiter by switching addresses. */
function client_ip(): string
{
    static $cloudflare = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    $peer = $_SERVER['REMOTE_ADDR'] ?? '';
    if (filter_var($peer, FILTER_VALIDATE_IP) === false) return '0.0.0.0';
    $ip = $peer;

    if (!is_public_ip($peer)) {                                   // platform proxy in front of us
        $chain = array_reverse(array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')));
        foreach ($chain as $hop) {
            if (is_public_ip($hop)) { $ip = $hop; break; }
        }
    } else {
        foreach ($cloudflare as $range) {
            if (ip_in_cidr($peer, $range)) {
                $cf = trim($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
                if (is_public_ip($cf)) $ip = $cf;
                break;
            }
        }
    }

    if (str_contains($ip, ':')) {                                 // IPv6 -> keep the /64 network part
        $bin = inet_pton($ip);
        if ($bin !== false) $ip = inet_ntop(substr($bin, 0, 8) . str_repeat("\0", 8));
    }
    return substr($ip, 0, 45);
}

/* These fail open (and log) if the table is missing, so a forgotten migration never locks everyone out. */
function login_blocked(string $email): bool
{
    try {
        $stmt = db()->prepare(
            'SELECT COALESCE(SUM(email = ?), 0) AS by_email, COUNT(*) AS by_ip
             FROM login_attempts WHERE ip = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)'
        );
        $stmt->execute([$email, client_ip()]);
        $r = $stmt->fetch();
        return (int)$r['by_email'] >= LOGIN_MAX_TRIES || (int)$r['by_ip'] >= LOGIN_MAX_PER_IP;
    } catch (Throwable $e) {
        error_log('login_blocked: ' . $e->getMessage());
        return false;
    }
}

function record_failed_login(string $email): void
{
    try {
        db()->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([$email, client_ip()]);
        db()->exec('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    } catch (Throwable $e) {
        error_log('record_failed_login: ' . $e->getMessage());
    }
}

function clear_failed_logins(string $email): void
{
    try {
        db()->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?')->execute([$email, client_ip()]);
    } catch (Throwable $e) {
        error_log('clear_failed_logins: ' . $e->getMessage());
    }
}

/* Re-encode the image with GD: drops ALL metadata (GPS, device info), fixes phone rotation,
   resizes big photos and removes anything hidden inside the file. Returns false if GD is unavailable. */
function process_image(string $src, string $mime, string $dest): bool
{
    if (!function_exists('imagecreatetruecolor')) return false;

    $img = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($src),
        'image/png'  => @imagecreatefrompng($src),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
        default      => false,
    };
    if (!$img) return false;

    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {          // apply phone rotation first
        $exif = @exif_read_data($src);
        $deg  = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
        if ($deg) { $rot = imagerotate($img, $deg, 0); if ($rot) $img = $rot; }
    }

    $w = imagesx($img); $h = imagesy($img);
    if (max($w, $h) > MAX_EDGE) {
        $k = MAX_EDGE / max($w, $h);
        $small = imagescale($img, (int)round($w * $k), (int)round($h * $k));
        if ($small) $img = $small;
    }

    if ($mime !== 'image/jpeg') { imagealphablending($img, false); imagesavealpha($img, true); }

    return match ($mime) {
        'image/jpeg' => imagejpeg($img, $dest, 85),
        'image/png'  => imagepng($img, $dest, 6),
        'image/webp' => imagewebp($img, $dest, 82),
        default      => false,
    };
}

/* Secure image upload: size + real MIME sniffing + pixel limit + re-encode + random filename.
   Returns [relative_path|null, error|null]. No file chosen => [null, null]. */
function save_upload(array $file): array
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($err !== UPLOAD_ERR_OK)      return [null, 'Upload failed, please try again.'];
    if ($file['size'] > MAX_UPLOAD)  return [null, 'Image must be 2MB or smaller.'];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    $info = $ext ? @getimagesize($file['tmp_name']) : false;
    if ($ext === null || $info === false) return [null, 'Only JPG, PNG or WEBP images are allowed.'];
    if ($info[0] * $info[1] > MAX_PIXELS)  return [null, 'That image is too large in dimensions.'];

    $dir = __DIR__ . '/../uploads/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;

    if (!process_image($file['tmp_name'], $mime, $dir . $name)) {
        error_log('process_image unavailable or failed, saving original upload');   // GD missing: fall back
        if (!move_uploaded_file($file['tmp_name'], $dir . $name)) return [null, 'Could not save the image.'];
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