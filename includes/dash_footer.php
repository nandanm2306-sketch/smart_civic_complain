<?php
declare(strict_types=1);
$useLeaflet = $useLeaflet ?? false;
$useCharts  = $useCharts ?? false;
?>
  </main>

  <footer class="dash-footer">
    <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · Davangere City Corporation</span>
    <span>Smart Civic Complaint Management System v<?= e(APP_VERSION) ?></span>
  </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if ($useLeaflet): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="<?= e(url('assets/js/maps.js')) ?>"></script>
<?php endif; ?>
<?php if ($useCharts): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
