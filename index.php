<?php
require_once __DIR__ . '/config/db.php';
require_login();

$pageTitle   = 'Community Feed';
$useMap      = true;
$pageScripts = ['assets/js/app.js', 'assets/js/hero.js'];
include __DIR__ . '/includes/header.php';

$kpis = [
    ['total',    'bi-collection',    'Reported'],
    ['progress', 'bi-tools',         'In progress'],
    ['resolved', 'bi-check2-circle', 'Resolved'],
    ['upvotes',  'bi-hand-thumbs-up', 'Upvotes'],
];
?>
<section class="hero rounded-3 mb-4">
  <div class="row g-4 align-items-center">
    <div class="col-lg-6">
      <div class="eyebrow mb-2">Community Issue Tracker</div>
      <h1 class="hero-title mb-3">Report and track civic issues in your neighbourhood</h1>
      <p class="hero-sub mb-4">Submit a problem with its location and a photo, support the ones that matter with upvotes, and follow each case until it is resolved.</p>
      <div class="d-flex flex-wrap gap-2">
        <a href="report.php" class="btn btn-light px-4"><i class="bi bi-plus-lg"></i> Report an issue</a>
        <a href="#map" class="btn btn-outline-light px-4">View map</a>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="eyebrow">Overview</span>
        <span class="live"><i></i> Live &middot; <span id="heroUpdated">loading</span></span>
      </div>
      <div class="row g-2">
        <?php foreach ($kpis as [$key, $icon, $label]): ?>
          <div class="col-6 col-xl-3">
            <div class="kpi" data-stat="<?= e($key) ?>">
              <div class="kpi-label"><i class="bi <?= e($icon) ?>"></i> <?= e($label) ?></div>
              <div class="num">0</div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="mt-3">
        <div class="d-flex justify-content-between small hero-sub mb-1"><span>Resolution rate</span><span><span id="rateNum">0</span>%</span></div>
        <div class="progress hero-progress"><div class="progress-bar" id="rateBar" style="width:0%"></div></div>
      </div>
    </div>
  </div>
</section>

<div class="d-flex justify-content-between align-items-end mb-3">
  <div>
    <h2 class="h4 mb-0">Community issues</h2>
    <small class="text-muted"><span id="issueCount">0</span> issues shown</small>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <div id="map" data-lat="<?= e((string)MAP_CENTER[0]) ?>" data-lng="<?= e((string)MAP_CENTER[1]) ?>"></div>
    <div class="small text-muted mt-2">
      <span class="dot" style="background:#d97706"></span>Pending &nbsp;
      <span class="dot" style="background:#2563eb"></span>In progress &nbsp;
      <span class="dot" style="background:#16a34a"></span>Resolved
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body py-3">
    <div class="row g-2">
      <div class="col-12 col-md-4">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="search" id="filterQ" class="form-control" placeholder="Search issues" maxlength="60">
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