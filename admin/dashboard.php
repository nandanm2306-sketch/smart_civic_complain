<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('admin');
$pageTitle  = 'Administrator Dashboard';
$activeMenu = 'dashboard';
$useCharts  = true;

$pdo = getDBConnection();

// Real MySQL KPIs
$kpis = [
    'citizens'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'citizen'")->fetchColumn(),
    'total'       => (int)$pdo->query('SELECT COUNT(*) FROM complaints')->fetchColumn(),
    'pending'     => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('submitted','under_review')")->fetchColumn(),
    'assigned'    => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'assigned'")->fetchColumn(),
    'in_progress' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'in_progress'")->fetchColumn(),
    'resolved'    => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('resolved','closed')")->fetchColumn(),
];

$pendingApprovals = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE approval_status = 'pending'")->fetchColumn();

// Chart 1: Category Distribution
$catRows = $pdo->query(
    'SELECT cat.name, COUNT(c.id) AS total
     FROM complaint_categories cat
     LEFT JOIN complaints c ON c.category_id = cat.id
     GROUP BY cat.id
     ORDER BY total DESC'
)->fetchAll();

// Chart 2: Monthly Complaint Trends (last 6 months with data)
$monthRows = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%b %Y') AS label,
            DATE_FORMAT(created_at, '%Y-%m') AS ym,
            COUNT(*) AS total
     FROM complaints
     GROUP BY ym, label
     ORDER BY ym ASC
     LIMIT 12"
)->fetchAll();

// Chart 3: Department-wise Distribution
$deptRows = $pdo->query(
    'SELECT d.code, d.name, COUNT(c.id) AS total
     FROM departments d
     LEFT JOIN complaints c ON c.department_id = d.id
     GROUP BY d.id
     ORDER BY total DESC'
)->fetchAll();

// Chart 4: Status Distribution
$statusRows = $pdo->query(
    'SELECT status, COUNT(*) AS total FROM complaints GROUP BY status ORDER BY total DESC'
)->fetchAll();

$recentComplaints = $pdo->query(
    'SELECT c.id, c.complaint_code, c.title, c.priority, c.status, c.created_at,
            cat.name AS category_name, d.name AS department_name, u.full_name AS citizen_name
     FROM complaints c
     INNER JOIN complaint_categories cat ON cat.id = c.category_id
     INNER JOIN citizens ct ON ct.id = c.citizen_id
     INNER JOIN users u ON u.id = ct.user_id
     LEFT JOIN departments d ON d.id = c.department_id
     ORDER BY c.created_at DESC
     LIMIT 8'
)->fetchAll();

$recentUsers = $pdo->query(
    "SELECT id, full_name, email, role, created_at
     FROM users
     WHERE approval_status = 'pending'
     ORDER BY created_at DESC
     LIMIT 5"
)->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="welcome-banner">
  <div>
    <h2>Municipal Command Console</h2>
    <p>Monitor live civic grievances, approve accounts, assign departments, and oversee resolution performance across Davangere.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if ($pendingApprovals > 0): ?>
      <a href="<?= e(url('admin/officers.php?status=pending')) ?>" class="btn btn-warning">
        <i class="fa-solid fa-user-clock"></i> <?= $pendingApprovals ?> Pending Approval<?= $pendingApprovals === 1 ? '' : 's' ?>
      </a>
    <?php endif; ?>
    <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-cyan">
      <i class="fa-solid fa-file-csv"></i> Generate Reports
    </a>
  </div>
</div>

<div class="kpi-grid-6">
  <div class="kpi-card">
    <div class="kpi-info"><span>Total Citizens</span><strong><?= $kpis['citizens'] ?></strong><small>Registered residents</small></div>
    <div class="kpi-icon navy"><i class="fa-solid fa-users"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>Total Complaints</span><strong><?= $kpis['total'] ?></strong><small>All recorded cases</small></div>
    <div class="kpi-icon blue"><i class="fa-solid fa-clipboard-list"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>Pending Review</span><strong><?= $kpis['pending'] ?></strong><small>Submitted / Under review</small></div>
    <div class="kpi-icon warning"><i class="fa-solid fa-hourglass-start"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>Assigned</span><strong><?= $kpis['assigned'] ?></strong><small>Routed to departments</small></div>
    <div class="kpi-icon purple"><i class="fa-solid fa-share-nodes"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>In Progress</span><strong><?= $kpis['in_progress'] ?></strong><small>Active field work</small></div>
    <div class="kpi-icon cyan"><i class="fa-solid fa-person-digging"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>Resolved / Closed</span><strong><?= $kpis['resolved'] ?></strong><small>Verified completion</small></div>
    <div class="kpi-icon success"><i class="fa-solid fa-circle-check"></i></div>
  </div>
</div>

<!-- 4 Live Chart.js Charts -->
<div class="chart-grid">
  <div class="panel-card mb-0">
    <div class="panel-header"><h3><i class="fa-solid fa-chart-column"></i> Complaint Category Distribution</h3></div>
    <div class="panel-body"><div class="chart-wrap"><canvas id="categoryChart"></canvas></div></div>
  </div>
  <div class="panel-card mb-0">
    <div class="panel-header"><h3><i class="fa-solid fa-chart-line"></i> Monthly Complaint Trends</h3></div>
    <div class="panel-body"><div class="chart-wrap"><canvas id="trendChart"></canvas></div></div>
  </div>
  <div class="panel-card mb-0">
    <div class="panel-header"><h3><i class="fa-solid fa-building-columns"></i> Department-Wise Distribution</h3></div>
    <div class="panel-body"><div class="chart-wrap"><canvas id="deptChart"></canvas></div></div>
  </div>
  <div class="panel-card mb-0">
    <div class="panel-header"><h3><i class="fa-solid fa-chart-pie"></i> Complaint Status Distribution</h3></div>
    <div class="panel-body"><div class="chart-wrap"><canvas id="statusChart"></canvas></div></div>
  </div>
</div>

<div class="grid-2 mt-3" style="grid-template-columns:1.5fr 1fr;align-items:start;">
  <div class="panel-card">
    <div class="panel-header">
      <h3><i class="fa-solid fa-inbox"></i> Latest Complaints</h3>
      <a href="<?= e(url('admin/complaints.php')) ?>" class="btn btn-outline btn-sm">Manage All</a>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr><th>ID</th><th>Complaint</th><th>Department</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recentComplaints as $c): ?>
            <tr>
              <td><span class="code-chip"><?= e($c['complaint_code']) ?></span></td>
              <td>
                <strong><?= e($c['title']) ?></strong><br>
                <small class="text-muted"><?= e($c['citizen_name']) ?> · <?= e($c['category_name']) ?></small>
              </td>
              <td><?= e($c['department_name'] ?: 'Unassigned') ?></td>
              <td><?= statusBadge($c['status']) ?></td>
              <td>
                <a href="<?= e(url('admin/complaint-details.php?id=' . (int)$c['id'])) ?>" class="btn btn-outline btn-sm">Open</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel-card">
    <div class="panel-header">
      <h3><i class="fa-solid fa-user-check"></i> Pending Approvals</h3>
      <a href="<?= e(url('admin/citizens.php')) ?>" class="btn btn-outline btn-sm">Review</a>
    </div>
    <div class="panel-body">
      <?php if (empty($recentUsers)): ?>
        <div class="empty-state" style="padding:24px 8px;">
          <i class="fa-solid fa-check-double text-success"></i>
          <h4>All Clear</h4>
          <p class="mb-0">No user accounts are waiting for approval.</p>
        </div>
      <?php else: ?>
        <?php foreach ($recentUsers as $u): ?>
          <div class="d-flex justify-between align-center gap-2" style="padding:12px 0;border-bottom:1px solid #F1F5F9;">
            <div>
              <strong class="d-block" style="font-size:0.9rem;"><?= e($u['full_name']) ?></strong>
              <small class="text-muted"><?= e(roleLabel($u['role'])) ?> · <?= e($u['email']) ?></small>
            </div>
            <a href="<?= e(url($u['role'] === 'citizen' ? 'admin/citizens.php?status=pending' : 'admin/officers.php?type=' . urlencode($u['role']))) ?>" class="btn btn-primary btn-sm">Review</a>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (typeof Chart === 'undefined') return;

  const palette = ['#102A43', '#1769AA', '#20BFE8', '#059669', '#D97706', '#7C3AED', '#DC2626'];
  Chart.defaults.font.family = "'Inter', sans-serif";
  Chart.defaults.color = '#486581';

  new Chart(document.getElementById('categoryChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($catRows, 'name')) ?>,
      datasets: [{
        label: 'Complaints',
        data: <?= json_encode(array_map('intval', array_column($catRows, 'total'))) ?>,
        backgroundColor: '#1769AA',
        borderRadius: 8,
        maxBarThickness: 42,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
      labels: <?= json_encode(array_column($monthRows, 'label')) ?>,
      datasets: [{
        label: 'Registered Complaints',
        data: <?= json_encode(array_map('intval', array_column($monthRows, 'total'))) ?>,
        borderColor: '#20BFE8',
        backgroundColor: 'rgba(32, 191, 232, 0.14)',
        fill: true,
        tension: 0.35,
        pointBackgroundColor: '#102A43',
        pointRadius: 5,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  new Chart(document.getElementById('deptChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($deptRows, 'code')) ?>,
      datasets: [{
        label: 'Assigned',
        data: <?= json_encode(array_map('intval', array_column($deptRows, 'total'))) ?>,
        backgroundColor: palette,
        borderRadius: 8,
        maxBarThickness: 46,
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_map('statusLabel', array_column($statusRows, 'status'))) ?>,
      datasets: [{
        data: <?= json_encode(array_map('intval', array_column($statusRows, 'total'))) ?>,
        backgroundColor: ['#0284C7', '#D97706', '#7C3AED', '#1769AA', '#059669', '#334155', '#DC2626'],
        borderWidth: 2,
        borderColor: '#FFFFFF',
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '62%',
      plugins: { legend: { position: 'bottom' } }
    }
  });
});
</script>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
