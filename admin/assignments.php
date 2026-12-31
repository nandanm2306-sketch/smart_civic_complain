<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('admin');
$pageTitle  = 'Complaint Assignments';
$activeMenu = 'assignments';

$pdo = getDBConnection();

$unassigned = $pdo->query(
    "SELECT c.id, c.complaint_code, c.title, c.priority, c.status, c.created_at, cat.name AS category_name, cat.department_id AS suggested_dept
     FROM complaints c
     INNER JOIN complaint_categories cat ON cat.id = c.category_id
     WHERE c.department_id IS NULL AND c.status IN ('submitted','under_review')
     ORDER BY c.created_at ASC"
)->fetchAll();

$assignments = $pdo->query(
    'SELECT ca.*, c.complaint_code, c.title, c.status AS complaint_status,
            d.name AS department_name, u1.full_name AS assigned_by_name, u2.full_name AS dept_officer_name
     FROM complaint_assignments ca
     INNER JOIN complaints c ON c.id = ca.complaint_id
     INNER JOIN departments d ON d.id = ca.department_id
     INNER JOIN users u1 ON u1.id = ca.assigned_by
     LEFT JOIN users u2 ON u2.id = ca.department_officer_id
     ORDER BY ca.assigned_at DESC
     LIMIT 50'
)->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card">
  <div class="panel-header"><h3><i class="fa-solid fa-inbox"></i> Unassigned Complaints Queue (<?= count($unassigned) ?>)</h3></div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>ID</th><th>Title</th><th>Category</th><th>Priority</th><th>Submitted</th><th class="text-right">Action</th></tr></thead>
      <tbody>
        <?php if (empty($unassigned)): ?>
          <tr><td colspan="6" class="text-center text-muted" style="padding:28px;">Every incoming complaint has been assigned to a department.</td></tr>
        <?php else: ?>
          <?php foreach ($unassigned as $u): ?>
            <tr>
              <td><span class="code-chip"><?= e($u['complaint_code']) ?></span></td>
              <td><strong><?= e($u['title']) ?></strong></td>
              <td><?= e($u['category_name']) ?></td>
              <td><?= priorityBadge($u['priority']) ?></td>
              <td><?= e(timeAgo($u['created_at'])) ?></td>
              <td class="text-right">
                <a href="<?= e(url('admin/complaint-details.php?id=' . (int)$u['id'])) ?>" class="btn btn-primary btn-sm">Assign Now</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel-card">
  <div class="panel-header"><h3><i class="fa-solid fa-share-nodes"></i> Assignment History</h3></div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>Complaint</th><th>Department</th><th>Dept Officer</th><th>Assigned By</th><th>Date</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($assignments as $a): ?>
          <tr>
            <td><a href="<?= e(url('admin/complaint-details.php?id=' . (int)$a['complaint_id'])) ?>" class="code-chip"><?= e($a['complaint_code']) ?></a><br><small><?= e($a['title']) ?></small></td>
            <td><?= e($a['department_name']) ?></td>
            <td><?= e($a['dept_officer_name'] ?: '—') ?></td>
            <td><?= e($a['assigned_by_name']) ?></td>
            <td><?= e(formatDateTime($a['assigned_at'])) ?></td>
            <td><?= statusBadge($a['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
