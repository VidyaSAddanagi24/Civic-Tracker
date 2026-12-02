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
    ['Total',       $stats['total'],    'bi-collection',      'primary', ''],
    ['Pending',     $stats['pending'],  'bi-hourglass-split', 'warning', 'Pending'],
    ['In progress', $stats['progress'], 'bi-tools',           'info',    'In Progress'],
    ['Resolved',    $stats['resolved'], 'bi-check2-circle',   'success', 'Resolved'],
];
$segClass = ['Pending' => 'seg-pending', 'In Progress' => 'seg-progress', 'Resolved' => 'seg-resolved'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Admin dashboard</h1>
    <p class="text-muted mb-0">Review reports and keep citizens updated on progress.</p>
  </div>
  <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-eye"></i> View public feed</a>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($cards as [$label, $num, $icon, $color, $filter]): ?>
    <div class="col-6 col-lg-3">
      <div class="card stat-card text-bg-<?= e($color) ?>" data-filter="<?= e($filter) ?>" role="button" tabindex="0" title="Filter by <?= e($label) ?>">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div><div class="small text-uppercase text-muted fw-semibold"><?= e($label) ?></div><div class="display-6" data-count="<?= (int)$num ?>"><?= (int)$num ?></div></div>
          <i class="bi <?= e($icon) ?> fs-1"></i>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card mb-4">
  <div class="card-body py-3">
    <div class="row g-2 align-items-center">
      <div class="col-md-5">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input id="aq" class="form-control" placeholder="Search by title, category or reporter">
        </div>
      </div>
      <div class="col-md-7 d-flex flex-wrap gap-2 justify-content-md-end" id="pills">
        <button type="button" class="btn btn-sm btn-primary" data-f="">All</button>
        <?php foreach (STATUSES as $s): ?><button type="button" class="btn btn-sm btn-outline-secondary" data-f="<?= e($s) ?>"><?= e($s) ?></button><?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th>#</th><th>Issue</th><th>Reporter</th><th>Status</th><th>Upvotes</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($issues as $i): ?>
        <tr class="issue-row"
            data-id="<?= (int)$i['id'] ?>"
            data-status="<?= e($i['status']) ?>"
            data-search="<?= e(mb_strtolower($i['title'] . ' ' . $i['category'] . ' ' . $i['author'])) ?>"
            data-title="<?= e($i['title']) ?>"
            data-desc="<?= e($i['description']) ?>"
            data-note="<?= e((string)$i['admin_note']) ?>"
            data-img="<?= e((string)$i['image_path']) ?>"
            data-after="<?= e((string)$i['resolved_image']) ?>"
            data-lat="<?= e((string)$i['latitude']) ?>"
            data-lng="<?= e((string)$i['longitude']) ?>">
          <td class="text-muted">#<?= (int)$i['id'] ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <?php if ($i['image_path']): ?><img src="<?= e($i['image_path']) ?>" class="thumb" alt=""><?php endif; ?>
              <div>
                <div class="fw-semibold"><?= e($i['title']) ?></div>
                <small class="text-muted"><?= e($i['category']) ?></small>
              </div>
            </div>
          </td>
          <td><?= e($i['author']) ?><br><small class="text-muted"><?= e(date('d M Y', strtotime($i['created_at']))) ?></small></td>
          <td><span class="badge bg-<?= status_class($i['status']) ?>"><?= e($i['status']) ?></span></td>
          <td><i class="bi bi-hand-thumbs-up text-muted"></i> <?= (int)$i['upvote_count'] ?></td>
          <td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary manage-btn">Manage</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div id="aEmpty" class="text-center text-muted py-5 <?= $issues ? 'd-none' : '' ?>">
      <i class="bi bi-inbox fs-1"></i>
      <div class="mt-2"><?= $issues ? 'No matching issues.' : 'No issues reported yet.' ?></div>
    </div>
  </div>
</div>

<!-- Manage drawer (filled by admin.js) -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="manageDrawer" style="--bs-offcanvas-width: 460px">
  <div class="offcanvas-header border-bottom">
    <div>
      <div class="small text-muted" id="dId"></div>
      <h5 class="offcanvas-title" id="dTitle"></h5>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <form method="post" enctype="multipart/form-data" id="manageForm" data-loading class="d-flex flex-column flex-grow-1" style="min-height:0">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="issue_id" id="dIssueId" value="">
    <div class="offcanvas-body">
      <div id="dBadges" class="d-flex gap-2 mb-3"></div>
      <img id="dImg" class="img-fluid rounded mb-3 d-none" alt="Reported photo">
      <p class="small text-muted" id="dDesc" style="white-space:pre-wrap"></p>
      <a id="dMap" href="#" target="_blank" rel="noopener" class="small"><i class="bi bi-geo-alt"></i> View location on map</a>
      <hr>

      <label class="form-label fw-semibold">Status</label>
      <div class="btn-group w-100 mb-3 seg" role="group">
        <?php foreach (STATUSES as $k => $s): ?>
          <input type="radio" class="btn-check" name="status" id="st<?= $k ?>" value="<?= e($s) ?>" autocomplete="off">
          <label class="btn btn-outline-secondary <?= e($segClass[$s]) ?>" for="st<?= $k ?>"><?= e($s) ?></label>
        <?php endforeach; ?>
      </div>

      <label class="form-label fw-semibold" for="dNote">Resolution note</label>
      <textarea name="admin_note" id="dNote" rows="3" maxlength="1000" class="form-control" placeholder="What was done? Citizens will see this on the issue."></textarea>
      <div class="form-text text-warning-emphasis d-none" id="dHint"><i class="bi bi-info-circle"></i> Add a note so citizens know what was done.</div>

      <label class="form-label fw-semibold mt-3" for="dAfter">&ldquo;After&rdquo; photo <span class="text-muted fw-normal">(optional)</span></label>
      <input type="file" name="resolved_image" id="dAfter" class="form-control" accept="image/jpeg,image/png,image/webp">
      <div id="dAfterCur" class="mt-2 d-none"><img src="" alt="Current after photo" class="thumb me-2"><small class="text-muted">Current photo (upload to replace)</small></div>
    </div>
    <div class="border-top p-3 d-flex gap-2">
      <button type="submit" class="btn btn-primary flex-grow-1">Save changes</button>
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
    </div>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>