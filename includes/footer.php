</main>
<footer class="text-center text-muted small py-4">&copy; <?= date('Y') ?> Civic Tracker &middot; Making neighbourhoods better, one report at a time</footer>
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toasts"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/ui.js"></script>
<?php if (!empty($useMap)): ?>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<?php foreach (($pageScripts ?? []) as $src): ?>
  <script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>
