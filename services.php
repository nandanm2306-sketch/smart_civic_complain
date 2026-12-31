<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Civic Services – ' . APP_NAME;
$activeNav = 'services';

$pdo = getDBConnection();
$categories = $pdo->query(
    "SELECT c.*, d.name AS department_name, d.code AS department_code, d.phone AS dept_phone,
            d.email AS dept_email, d.office_location,
            (SELECT COUNT(*) FROM complaints cp WHERE cp.category_id = c.id) AS total_reported,
            (SELECT COUNT(*) FROM complaints cp WHERE cp.category_id = c.id AND cp.status IN ('resolved','closed')) AS total_resolved
     FROM complaint_categories c
     INNER JOIN departments d ON d.id = c.department_id
     WHERE c.status = 'active'
     ORDER BY c.id ASC"
)->fetchAll();

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <div class="breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a> <i class="fa-solid fa-chevron-right"></i> <span>Services</span></div>
    <h1>Municipal Civic Services</h1>
    <p>Explore the six core civic complaint categories handled by Davangere City Corporation along with target resolution timelines and responsible departments.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="grid-3">
      <?php
        $themes = ['', 'cyan', 'success', 'warning', 'navy', 'danger'];
        foreach ($categories as $i => $cat):
      ?>
        <div class="card card-hover service-card">
          <div class="d-flex justify-between align-center mb-2">
            <div class="icon-box <?= e($themes[$i % count($themes)]) ?> mb-0">
              <i class="fa-solid <?= e($cat['icon']) ?>"></i>
            </div>
            <?= priorityBadge($cat['default_priority']) ?>
          </div>
          <h3><?= e($cat['name']) ?></h3>
          <p><?= e($cat['description']) ?></p>

          <div style="font-size:0.82rem;color:var(--text-secondary);background:var(--surface-alt);padding:12px;border-radius:8px;margin-top:8px;">
            <div><strong>Department:</strong> <?= e($cat['department_name']) ?></div>
            <div><strong>Target SLA:</strong> <?= (int)$cat['sla_hours'] ?> hours</div>
            <div><strong>Contact:</strong> <?= e($cat['dept_phone']) ?></div>
            <div><strong>Handled:</strong> <?= (int)$cat['total_resolved'] ?> / <?= (int)$cat['total_reported'] ?> resolved</div>
          </div>

          <a href="<?= e(url('citizen/register-complaint.php?category=' . (int)$cat['id'])) ?>" class="btn btn-primary btn-sm mt-2">
            <i class="fa-solid fa-plus-circle"></i> Report This Issue
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
