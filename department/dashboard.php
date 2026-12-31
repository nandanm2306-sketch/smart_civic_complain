<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('department_officer');
$deptId     = (int)$dashUser['department_id'];
$pageTitle  = 'Department Dashboard';
$activeMenu = 'dashboard';

$pdo = getDBConnection();

$kpiStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status IN ('assigned','under_review')) AS awaiting,
        SUM(status = 'in_progress') AS in_progress,
        SUM(status IN ('resolved','closed')) AS resolved
     FROM complaints WHERE department_id = ?"
);
$kpiStmt->execute([$deptId]);
$kpis = $kpiStmt->fetch() ?: ['total' => 0, 'awaiting' => 0, 'in_progress' => 0, 'resolved' => 0];

$pendingEvStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM complaint_evidence ev
     INNER JOIN complaints c ON c.id = ev.complaint_id
     WHERE c.department_id = ? AND ev.evidence_type = 'completion' AND ev.review_status = 'pending'"
);
$pendingEvStmt->execute([$deptId]);
$pendingProofs = (int)$pendingEvStmt->fetchColumn();

$queueStmt = $pdo->prepare(
    'SELECT c.*, cat.name AS category_name, u.full_name AS citizen_name,
            (SELECT COUNT(*) FROM field_tasks ft WHERE ft.complaint_id = c.id) AS task_count
     FROM complaints c
     INNER JOIN complaint_categories cat ON cat.id = c.category_id
     INNER JOIN citizens ct ON ct.id = c.citizen_id
     INNER JOIN users u ON u.id = ct.user_id
     WHERE c.department_id = ?
     ORDER BY FIELD(c.priority, "critical", "high", "medium", "low"), c.created_at DESC
     LIMIT 8'
);
$queueStmt->execute([$deptId]);
$queue = $queueStmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="welcome-banner">
  <div>
    <h2><?= e($dashUser['department_name'] ?: 'Department Desk') ?></h2>
    <p>Review assigned grievances, prioritize urgent cases, allocate field officers, and verify completion evidence.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if ($pendingProofs > 0): ?>
      <a href="<?= e(url('department/evidence.php')) ?>" class="btn btn-warning">
        <i class="fa-solid fa-camera"></i> <?= $pendingProofs ?> Proof<?= $pendingProofs === 1 ? '' : 's' ?> to Review
      </a>
    <?php endif; ?>
    <a href="<?= e(url('department/allocate-task.php')) ?>" class="btn btn-cyan">
      <i class="fa-solid fa-list-check"></i> Allocate Field Task
    </a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-info"><span>Department Cases</span><strong><?= (int)$kpis['total'] ?></strong><small>Total assigned</small></div>
    <div class="kpi-icon navy"><i class="fa-solid fa-inbox"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>Awaiting Allocation</span><strong><?= (int)$kpis['awaiting'] ?></strong><small>Needs review / task</small></div>
    <div class="kpi-icon warning"><i class="fa-solid fa-hourglass-half"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>In Progress</span><strong><?= (int)$kpis['in_progress'] ?></strong><small>Active in field</small></div>
    <div class="kpi-icon blue"><i class="fa-solid fa-person-digging"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>Resolved / Closed</span><strong><?= (int)$kpis['resolved'] ?></strong><small>Verified done</small></div>
    <div class="kpi-icon success"><i class="fa-solid fa-circle-check"></i></div>
  </div>
</div>

<div class="panel-card">
  <div class="panel-header">
    <h3><i class="fa-solid fa-list-ul"></i> Priority Complaint Queue</h3>
    <a href="<?= e(url('department/complaints.php')) ?>" class="btn btn-outline btn-sm">View All</a>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>ID</th><th>Complaint</th><th>Priority</th><th>Tasks</th><th>Status</th><th class="text-right">Action</th></tr></thead>
      <tbody>
        <?php if (empty($queue)): ?>
          <tr><td colspan="6" class="text-center text-muted" style="padding:32px;">No complaints currently assigned to your department.</td></tr>
        <?php else: ?>
          <?php foreach ($queue as $c): ?>
            <tr>
              <td><span class="code-chip"><?= e($c['complaint_code']) ?></span></td>
              <td>
                <strong><?= e($c['title']) ?></strong><br>
                <small class="text-muted"><?= e($c['citizen_name']) ?> · <?= e($c['ward_number'] ?: $c['location_address']) ?></small>
              </td>
              <td><?= priorityBadge($c['priority']) ?></td>
              <td><span class="badge badge-neutral"><?= (int)$c['task_count'] ?></span></td>
              <td><?= statusBadge($c['status']) ?></td>
              <td class="text-right">
                <a href="<?= e(url('department/allocate-task.php?complaint_id=' . (int)$c['id'])) ?>" class="btn btn-primary btn-sm">Review &amp; Allocate</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
