<?php
require_once __DIR__ . '/config/db.php';
require_login();

$pageTitle   = 'Community Feed';
$useMap      = true;
$pageScripts = ['assets/js/app.js'];
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h3 class="mb-0">Community issues</h3>
    <small class="text-muted"><span id="issueCount">0</span> issues shown</small>
  </div>
  <a href="report.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Report an issue</a>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <div id="map" data-lat="<?= e((string)MAP_CENTER[0]) ?>" data-lng="<?= e((string)MAP_CENTER[1]) ?>"></div>
    <div class="small text-muted mt-2">
      <span class="badge" style="background:#f59e0b">&nbsp;</span> Pending &nbsp;
      <span class="badge" style="background:#0dcaf0">&nbsp;</span> In Progress &nbsp;
      <span class="badge" style="background:#198754">&nbsp;</span> Resolved
    </div>
  </div>
</div>

<div class="row g-2 mb-3">
  <div class="col-12 col-md-4">
    <div class="input-group">
      <span class="input-group-text"><i class="bi bi-search"></i></span>
      <input type="search" id="filterQ" class="form-control" placeholder="Search issues..." maxlength="60">
    </div>
  </div>
  <div class="col-6 col-md-3">
    <select id="filterCategory" class="form-select">
      <option value="">All categories</option>
      <?php foreach (CATEGORIES as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-2">
    <select id="filterStatus" class="form-select">
      <option value="">All statuses</option>
      <?php foreach (STATUSES as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-2">
    <select id="sortBy" class="form-select">
      <option value="new">Newest</option>
      <option value="top">Most upvoted</option>
    </select>
  </div>
  <div class="col-6 col-md-1">
    <button id="resetFilters" class="btn btn-outline-secondary w-100" title="Reset filters"><i class="bi bi-arrow-counterclockwise"></i></button>
  </div>
</div>

<div class="row g-4" id="feed"></div>


<div class="modal fade" id="issueModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="mTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div id="mBadges" class="d-flex gap-2 mb-3"></div>
        <img id="mImg" class="img-fluid rounded mb-3 d-none" alt="Issue photo">
        <p id="mDesc" style="white-space:pre-wrap"></p>
        <div id="mNote"></div>
      </div>
      <div class="modal-footer">
        <small class="text-muted me-auto" id="mMeta"></small>
        <button type="button" class="btn btn-outline-secondary" id="mLocate"><i class="bi bi-geo-alt"></i> Show on map</button>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
