<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('citizen');
$pageTitle  = 'Citizen Overview';
$activeMenu = 'dashboard';

$pdo = getDBConnection();
$citizenId = (int)$dashUser['citizen_id'];

$kpiStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status IN ('submitted','under_review','assigned')) AS pending,
        SUM(status = 'in_progress') AS in_progress,
        SUM(status IN ('resolved','closed')) AS resolved
     FROM complaints
     WHERE citizen_id = ?"
);
$kpiStmt->execute([$citizenId]);
$kpis = $kpiStmt->fetch() ?: ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0];

$recentStmt = $pdo->prepare(
    'SELECT c.*, cat.name AS category_name, d.name AS department_name
     FROM complaints c
     INNER JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments d ON d.id = c.department_id
     WHERE c.citizen_id = ?
     ORDER BY c.created_at DESC
     LIMIT 6'
);
$recentStmt->execute([$citizenId]);
$recentComplaints = $recentStmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="welcome-banner">
  <div>
    <h2>Welcome back, <?= e($dashUser['full_name']) ?>!</h2>
    <p>Report civic issues in your ward, attach photographic proof, and follow every step until resolution.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= e(url('citizen/register-complaint.php')) ?>" class="btn btn-cyan">
      <i class="fa-solid fa-plus-circle"></i> Register Complaint
    </a>
    <a href="<?= e(url('track-complaint.php')) ?>" class="btn btn-outline-light">
      <i class="fa-solid fa-location-crosshairs"></i> Track by ID
    </a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-info">
      <span>Total Complaints</span>
      <strong><?= (int)$kpis['total'] ?></strong>
      <small>All filed grievances</small>
    </div>
    <div class="kpi-icon navy"><i class="fa-solid fa-clipboard-list"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info">
      <span>Pending / Assigned</span>
      <strong><?= (int)$kpis['pending'] ?></strong>
      <small>Awaiting action</small>
    </div>
    <div class="kpi-icon warning"><i class="fa-solid fa-hourglass-half"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info">
      <span>In Progress</span>
      <strong><?= (int)$kpis['in_progress'] ?></strong>
      <small>Field work active</small>
    </div>
    <div class="kpi-icon blue"><i class="fa-solid fa-person-digging"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info">
      <span>Resolved / Closed</span>
      <strong><?= (int)$kpis['resolved'] ?></strong>
      <small>Completed complaints</small>
    </div>
    <div class="kpi-icon success"><i class="fa-solid fa-circle-check"></i></div>
  </div>
</div>

<div class="panel-card">
  <div class="panel-header">
    <h3><i class="fa-solid fa-clock-rotate-left"></i> My Recent Complaints</h3>
    <a href="<?= e(url('citizen/my-complaints.php')) ?>" class="btn btn-outline btn-sm">View All</a>
  </div>

  <?php if (empty($recentComplaints)): ?>
    <div class="empty-state">
      <i class="fa-solid fa-folder-open"></i>
      <h4>No Complaints Registered Yet</h4>
      <p>Spotted a damaged road, water leak, garbage heap, or streetlight issue? Submit your first complaint in minutes.</p>
      <a href="<?= e(url('citizen/register-complaint.php')) ?>" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus-circle"></i> Register First Complaint
      </a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Complaint ID</th>
            <th>Title &amp; Category</th>
            <th>Department</th>
            <th>Status</th>
            <th>Updated</th>
            <th class="text-right">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentComplaints as $c): ?>
            <tr>
              <td><span class="code-chip"><?= e($c['complaint_code']) ?></span></td>
              <td>
                <strong><?= e($c['title']) ?></strong><br>
                <small class="text-muted"><?= e($c['category_name']) ?></small>
              </td>
              <td><?= e($c['department_name'] ?: 'Pending Assignment') ?></td>
              <td><?= statusBadge($c['status']) ?></td>
              <td><?= e(timeAgo($c['updated_at'])) ?></td>
              <td class="text-right">
                <a href="<?= e(url('citizen/complaint-details.php?id=' . (int)$c['id'])) ?>" class="btn btn-outline btn-sm">
                  <i class="fa-regular fa-eye"></i> View
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
