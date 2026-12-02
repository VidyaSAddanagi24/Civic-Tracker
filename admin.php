<?php
require_once __DIR__ . '/config/db.php';
require_admin();
$pdo = db();

/* ---------- Update an issue ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) { flash('danger', 'Session expired, try again.'); redirect('admin.php'); }

    $id     = filter_var($_POST['issue_id'] ?? null, FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    $note   = trim($_POST['admin_note'] ?? '');

    if (!$id || !in_array($status, STATUSES, true) || mb_strlen($note) > 1000) {
        flash('danger', 'Invalid input.'); redirect('admin.php');
    }

    $cur = $pdo->prepare('SELECT resolved_image FROM issues WHERE id = ?');
    $cur->execute([$id]);
    $row = $cur->fetch();
    if (!$row) { flash('danger', 'Issue not found.'); redirect('admin.php'); }

    [$after, $err] = save_upload($_FILES['resolved_image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
    if ($err) { flash('danger', $err); redirect('admin.php'); }

    if ($after) {
        $pdo->prepare('UPDATE issues SET status = ?, admin_note = ?, resolved_image = ? WHERE id = ?')
            ->execute([$status, $note !== '' ? $note : null, $after, $id]);
        if ($row['resolved_image']) @unlink(__DIR__ . '/' . $row['resolved_image']);   // replace old photo
    } else {
        $pdo->prepare('UPDATE issues SET status = ?, admin_note = ? WHERE id = ?')
            ->execute([$status, $note !== '' ? $note : null, $id]);
    }
    flash('success', "Issue #$id updated.");
    redirect('admin.php');
}

/* ---------- Stats + list ---------- */
$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'Pending'), 0)     AS pending,
            COALESCE(SUM(status = 'In Progress'), 0) AS progress,
            COALESCE(SUM(status = 'Resolved'), 0)    AS resolved
     FROM issues"
)->fetch();

$issues = $pdo->query(
    'SELECT i.*, u.name AS author FROM issues i JOIN users u ON u.id = i.user_id ORDER BY i.created_at DESC'
)->fetchAll();

$pageTitle   = 'Admin Dashboard';
$pageScripts = ['assets/js/admin.js'];
include __DIR__ . '/includes/header.php';

$cards = [
    ['Total',       $stats['total'],    'bi-collection',     'primary'],
    ['Pending',     $stats['pending'],  'bi-hourglass-split', 'warning'],
    ['In Progress', $stats['progress'], 'bi-tools',          'info'],
    ['Resolved',    $stats['resolved'], 'bi-check2-circle',  'success'],
];
?>
<h3 class="mb-3"><i class="bi bi-speedometer2"></i> Admin dashboard</h3>

<div class="row g-3 mb-4">
  <?php foreach ($cards as [$label, $num, $icon, $color]): ?>
    <div class="col-6 col-lg-3">
      <div class="card stat-card shadow-sm text-bg-<?= $color ?>">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div><div class="small text-uppercase opacity-75"><?= e($label) ?></div><div class="display-6" data-count="<?= (int)$num ?>"><?= (int)$num ?></div></div>
          <i class="bi <?= e($icon) ?> fs-1 opacity-50"></i>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-2 mb-3 align-items-center">
  <div class="col-md-5">
    <div class="input-group">
      <span class="input-group-text"><i class="bi bi-search"></i></span>
      <input id="aq" class="form-control" placeholder="Search title, category or reporter...">
    </div>
  </div>
  <div class="col-md-7 d-flex flex-wrap gap-2" id="pills">
    <button type="button" class="btn btn-sm btn-primary" data-f="">All</button>
    <?php foreach (STATUSES as $s): ?><button type="button" class="btn btn-sm btn-outline-secondary" data-f="<?= e($s) ?>"><?= e($s) ?></button><?php endforeach; ?>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr><th>#</th><th>Issue</th><th>Reporter</th><th>Status</th><th><i class="bi bi-hand-thumbs-up"></i></th><th></th></tr>
      </thead>
      <tbody>
      <?php if (!$issues): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">No issues reported yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($issues as $i): ?>
        <tr class="issue-row" data-status="<?= e($i['status']) ?>" data-search="<?= e(mb_strtolower($i['title'] . ' ' . $i['category'] . ' ' . $i['author'])) ?>">
          <td><?= (int)$i['id'] ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <?php if ($i['image_path']): ?><img src="<?= e($i['image_path']) ?>" class="thumb" alt=""><?php endif; ?>
              <div>
                <div class="fw-semibold"><?= e($i['title']) ?></div>
                <small class="text-muted"><?= e($i['category']) ?> &middot;
                  <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= e((string)$i['latitude']) ?>&amp;mlon=<?= e((string)$i['longitude']) ?>#map=17/<?= e((string)$i['latitude']) ?>/<?= e((string)$i['longitude']) ?>">view location</a>
                </small>
              </div>
            </div>
          </td>
          <td><?= e($i['author']) ?><br><small class="text-muted"><?= e(date('d M Y', strtotime($i['created_at']))) ?></small></td>
          <td><span class="badge bg-<?= status_class($i['status']) ?>"><?= e($i['status']) ?></span></td>
          <td><?= (int)$i['upvote_count'] ?></td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#manage<?= (int)$i['id'] ?>">Manage</button>
          </td>
        </tr>
        <tr class="manage-row">
          <td colspan="6" class="p-0 border-0">
            <div class="collapse" id="manage<?= (int)$i['id'] ?>">
              <form method="post" enctype="multipart/form-data" class="bg-body-tertiary p-3 border-bottom">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="issue_id" value="<?= (int)$i['id'] ?>">
                <p class="small text-muted mb-3"><?= e($i['description']) ?></p>
                <div class="row g-3">
                  <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                      <?php foreach (STATUSES as $s): ?>
                        <option value="<?= e($s) ?>" <?= $i['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-5">
                    <label class="form-label">Resolution note</label>
                    <textarea name="admin_note" rows="2" maxlength="1000" class="form-control" placeholder="What was done?"><?= e($i['admin_note']) ?></textarea>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">&ldquo;After&rdquo; photo <span class="text-muted">(optional)</span></label>
                    <input type="file" name="resolved_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <?php if ($i['resolved_image']): ?>
                      <a class="small" target="_blank" href="<?= e($i['resolved_image']) ?>">current after photo</a>
                    <?php endif; ?>
                  </div>
                  <div class="col-12"><button class="btn btn-success btn-sm"><i class="bi bi-save"></i> Save changes</button></div>
                </div>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div id="aEmpty" class="text-center text-muted py-4 d-none">No matching issues.</div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
