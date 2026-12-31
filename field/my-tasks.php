<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser  = requireRole('field_officer');
$officerId = (int)$dashUser['id'];
$filter    = (string)($_GET['filter'] ?? '');

$isCompleted = ($filter === 'completed');
$pageTitle   = $isCompleted ? 'Completed Tasks' : 'My Assigned Tasks';
$activeMenu  = $isCompleted ? 'completed' : 'tasks';

$pdo = getDBConnection();
$where  = ['ft.field_officer_id = ?'];
$params = [$officerId];
if ($isCompleted) {
    $where[] = "ft.status IN ('evidence_submitted','completed')";
}

$stmt = $pdo->prepare(
    'SELECT ft.*, c.complaint_code, c.location_address, c.ward_number
     FROM field_tasks ft
     INNER JOIN complaints c ON c.id = ft.complaint_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY ft.created_at DESC'
);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card">
  <div class="panel-header"><h2><i class="fa-solid fa-list-check"></i> <?= e($pageTitle) ?> (<?= count($tasks) ?>)</h2></div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>ID</th><th>Task &amp; Location</th><th>Due Date</th><th>Priority</th><th>Progress</th><th>Status</th><th class="text-right">Action</th></tr></thead>
      <tbody>
        <?php if (empty($tasks)): ?>
          <tr><td colspan="7" class="text-center text-muted" style="padding:32px;">No tasks found in this view.</td></tr>
        <?php else: ?>
          <?php foreach ($tasks as $t): ?>
            <tr>
              <td><span class="code-chip"><?= e($t['complaint_code']) ?></span></td>
              <td>
                <strong><?= e($t['task_title']) ?></strong><br>
                <small class="text-muted"><?= e($t['location_address']) ?></small>
              </td>
              <td><?= e(formatDate($t['due_date'])) ?></td>
              <td><?= priorityBadge($t['priority']) ?></td>
              <td>
                <div class="progress-bar-wrap"><div class="progress-bar-fill" style="width:<?= (int)$t['progress_percent'] ?>%"></div></div>
                <small class="text-muted"><?= (int)$t['progress_percent'] ?>%</small>
              </td>
              <td><?= statusBadge($t['status']) ?></td>
              <td class="text-right">
                <a href="<?= e(url('field/task-details.php?id=' . (int)$t['id'])) ?>" class="btn btn-outline btn-sm">Details</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
