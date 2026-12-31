<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('field_officer');
$officerId  = (int)$dashUser['id'];
$pageTitle  = 'Field Officer Dashboard';
$activeMenu = 'dashboard';

$pdo = getDBConnection();

$kpiStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'assigned') AS new_tasks,
        SUM(status IN ('accepted','in_progress','returned')) AS active_tasks,
        SUM(status IN ('evidence_submitted','completed')) AS done_tasks
     FROM field_tasks WHERE field_officer_id = ?"
);
$kpiStmt->execute([$officerId]);
$kpis = $kpiStmt->fetch() ?: ['total' => 0, 'new_tasks' => 0, 'active_tasks' => 0, 'done_tasks' => 0];

$tasksStmt = $pdo->prepare(
    'SELECT ft.*, c.complaint_code, c.title AS complaint_title, c.location_address, c.ward_number
     FROM field_tasks ft
     INNER JOIN complaints c ON c.id = ft.complaint_id
     WHERE ft.field_officer_id = ?
     ORDER BY FIELD(ft.status, "returned", "assigned", "in_progress", "accepted", "evidence_submitted", "completed"), ft.due_date ASC, ft.id DESC
     LIMIT 8'
);
$tasksStmt->execute([$officerId]);
$tasks = $tasksStmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="welcome-banner">
  <div>
    <h2>Field Operations – <?= e($dashUser['full_name']) ?></h2>
    <p><?= e($dashUser['department_name'] ?: 'Field Unit') ?> · View site assignments, log progress, and upload completion proof right from the field.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= e(url('field/my-tasks.php')) ?>" class="btn btn-cyan"><i class="fa-solid fa-list-check"></i> My Tasks</a>
    <a href="<?= e(url('field/submit-evidence.php')) ?>" class="btn btn-outline-light"><i class="fa-solid fa-cloud-arrow-up"></i> Submit Proof</a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-info"><span>Total Tasks</span><strong><?= (int)$kpis['total'] ?></strong><small>Allocated to you</small></div>
    <div class="kpi-icon navy"><i class="fa-solid fa-list-check"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>New / Pending</span><strong><?= (int)$kpis['new_tasks'] ?></strong><small>Awaiting acceptance</small></div>
    <div class="kpi-icon warning"><i class="fa-solid fa-bell"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>Active Work</span><strong><?= (int)$kpis['active_tasks'] ?></strong><small>Accepted / In progress</small></div>
    <div class="kpi-icon blue"><i class="fa-solid fa-person-digging"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>Submitted / Done</span><strong><?= (int)$kpis['done_tasks'] ?></strong><small>Proof uploaded</small></div>
    <div class="kpi-icon success"><i class="fa-solid fa-circle-check"></i></div>
  </div>
</div>

<div class="panel-card">
  <div class="panel-header">
    <h3><i class="fa-solid fa-briefcase"></i> My Active Field Tasks</h3>
    <a href="<?= e(url('field/my-tasks.php')) ?>" class="btn btn-outline btn-sm">View All</a>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>Complaint ID</th><th>Task &amp; Location</th><th>Priority</th><th>Progress</th><th>Status</th><th class="text-right">Action</th></tr></thead>
      <tbody>
        <?php if (empty($tasks)): ?>
          <tr><td colspan="6" class="text-center text-muted" style="padding:32px;">No field tasks have been allocated to you yet.</td></tr>
        <?php else: ?>
          <?php foreach ($tasks as $t): ?>
            <tr>
              <td><span class="code-chip"><?= e($t['complaint_code']) ?></span></td>
              <td>
                <strong><?= e($t['task_title']) ?></strong><br>
                <small class="text-muted"><i class="fa-solid fa-location-dot"></i> <?= e($t['location_address']) ?></small>
              </td>
              <td><?= priorityBadge($t['priority']) ?></td>
              <td>
                <div class="progress-bar-wrap"><div class="progress-bar-fill" style="width:<?= (int)$t['progress_percent'] ?>%"></div></div>
                <small class="text-muted"><?= (int)$t['progress_percent'] ?>%</small>
              </td>
              <td><?= statusBadge($t['status']) ?></td>
              <td class="text-right">
                <a href="<?= e(url('field/task-details.php?id=' . (int)$t['id'])) ?>" class="btn btn-primary btn-sm">Open</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
