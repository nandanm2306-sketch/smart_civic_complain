<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('department_officer');
$deptId     = (int)$dashUser['department_id'];
$pageTitle  = 'Department Field Officers';
$activeMenu = 'officers';

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    "SELECT u.*,
            (SELECT COUNT(*) FROM field_tasks ft WHERE ft.field_officer_id = u.id AND ft.status IN ('assigned','accepted','in_progress')) AS active_tasks,
            (SELECT COUNT(*) FROM field_tasks ft WHERE ft.field_officer_id = u.id AND ft.status = 'completed') AS completed_tasks
     FROM users u
     WHERE u.role = 'field_officer' AND u.department_id = ?
     ORDER BY u.full_name ASC"
);
$stmt->execute([$deptId]);
$officers = $stmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card">
  <div class="panel-header"><h2><i class="fa-solid fa-users-gear"></i> Field Officers in <?= e($dashUser['department_name']) ?></h2></div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>Officer</th><th>Employee ID</th><th>Active Tasks</th><th>Completed</th><th>Approval</th><th>Status</th></tr></thead>
      <tbody>
        <?php if (empty($officers)): ?>
          <tr><td colspan="6" class="text-center text-muted" style="padding:32px;">No field officers assigned to your department yet.</td></tr>
        <?php else: ?>
          <?php foreach ($officers as $o): ?>
            <tr>
              <td><strong><?= e($o['full_name']) ?></strong><br><small class="text-muted"><?= e($o['email']) ?> · <?= e($o['phone'] ?: '—') ?></small></td>
              <td><span class="code-chip"><?= e($o['employee_id'] ?: '—') ?></span></td>
              <td><span class="badge badge-progress"><?= (int)$o['active_tasks'] ?> Active</span></td>
              <td><span class="badge badge-success"><?= (int)$o['completed_tasks'] ?> Done</span></td>
              <td><?= statusBadge($o['approval_status']) ?></td>
              <td><?= statusBadge($o['account_status']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
