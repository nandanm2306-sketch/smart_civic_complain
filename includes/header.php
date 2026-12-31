<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

$pageTitle       = $pageTitle ?? APP_NAME . ' – ' . APP_SUBTITLE;
$pageDescription = $pageDescription ?? 'Report civic problems, track complaints, and help make Davangere a cleaner, smarter, and more responsive city.';
$useLeaflet      = $useLeaflet ?? false;
$useCharts       = $useCharts ?? false;
$flashes         = getFlashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <title><?= e($pageTitle) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">

  <?php if ($useLeaflet): ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <?php endif; ?>

  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>

<?php if (!empty($flashes)): ?>
<div class="toast-container" id="toastContainer">
  <?php foreach ($flashes as $f): ?>
    <?php
      $t = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
      $icon = match ($t) {
          'success' => 'fa-circle-check text-success',
          'danger'  => 'fa-circle-xmark text-danger',
          'warning' => 'fa-triangle-exclamation',
          default   => 'fa-circle-info',
      };
    ?>
    <div class="toast <?= e($t) ?>" role="alert">
      <i class="fa-solid <?= e($icon) ?>"></i>
      <div><?= e($f['message']) ?></div>
      <button type="button" class="toast-close" aria-label="Close">&times;</button>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
