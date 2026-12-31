<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser = requireRole('department_officer');
$deptId   = (int)$dashUser['department_id'];
$pdo      = getDBConnection();

$status = (string)($_GET['status'] ?? '');
$view   = (string)($_GET['view'] ?? '');
$search = trim((string)($_GET['q'] ?? ''));

$pageTitle  = $status === 'resolved' ? 'Completed Complaints' : ($view === 'priority' ? 'Priority Management' : 'Assigned Complaints');
$activeMenu = $status === 'resolved' ? 'completed' : ($view === 'priority' ? 'priority' : 'complaints');

$where  = ['c.department_id = ?'];
$params = [$deptId];

if ($status === 'resolved') {
    $where[] = "c.status IN ('resolved','closed')";
} elseif ($status !== '' && in_array($status, ['under_review','assigned','in_progress','resolved','closed'], true)) {
    $where[] = 'c.status = ?';
    $params[] = $status;
}

if ($search !== '') {
    $where[] = '(c.complaint_code LIKE ? OR c.title LIKE ? OR c.location_address LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

$sql = 'SELECT c.*, cat.name AS category_name, u.full_name AS citizen_name,
               (SELECT u2.full_name FROM field_tasks ft INNER JOIN users u2 ON u2.id = ft.field_officer_id WHERE ft.complaint_id = c.id ORDER BY ft.id DESC LIMIT 1) AS assigned_field_officer
        FROM complaints c
        INNER JOIN complaint_categories cat ON cat.id = c.category_id
        INNER JOIN citizens ct ON ct.id = c.citizen_id
        INNER JOIN users u ON u.id = ct.user_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY FIELD(c.priority, "critical", "high", "medium", "low"), c.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

// Quick priority update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_priority') {
    requireValidCsrf();
    $cid = (int)($_POST['complaint_id'] ?? 0);
    $pri = (string)($_POST['priority'] ?? 'medium');
    if (in_array($pri, ['low', 'medium', 'high', 'critical'], true)) {
        $upd = $pdo->prepare('UPDATE complaints SET priority = ?, updated_at = NOW() WHERE id = ? AND department_id = ?');
        $upd->execute([$pri, $cid, $deptId]);
        logActivity($pdo, (int)$dashUser['id'], 'update_priority', 'complaint', $cid, 'Set priority to ' . $pri);
        setFlash('success', 'Complaint priority updated to ' . ucfirst($pri) . '.');
    }
    redirect('department/complaints.php' . ($view ? '?view=' . urlencode($view) : ''));
}

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card">
  <div class="panel-header">
    <h2><i class="fa-solid fa-inbox"></i> <?= e($pageTitle) ?> (<?= count($complaints) ?>)</h2>
  </div>

  <form method="GET" class="filter-bar">
    <?php if ($view): ?><input type="hidden" name="view" value="<?= e($view) ?>"><?php endif; ?>
    <input type="text" name="q" class="form-control search-field" value="<?= e($search) ?>" placeholder="Search ID, title, location...">
    <select name="status" class="form-select">
      <option value="">All Statuses</option>
      <?php foreach (['assigned','in_progress','resolved','closed'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(statusLabel($st)) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-navy btn-sm">Filter</button>
    <a href="<?= e(url('department/complaints.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
  </form>

  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>ID</th><th>Complaint</th><th>Priority</th><th>Field Officer</th><th>Status</th><th class="text-right">Action</th></tr></thead>
      <tbody>
        <?php if (empty($complaints)): ?>
          <tr><td colspan="6" class="text-center text-muted" style="padding:32px;">No complaints found for your department.</td></tr>
        <?php else: ?>
          <?php foreach ($complaints as $c): ?>
            <tr>
              <td><span class="code-chip"><?= e($c['complaint_code']) ?></span></td>
              <td>
                <strong><?= e($c['title']) ?></strong><br>
                <small class="text-muted"><?= e($c['category_name']) ?> · <?= e($c['ward_number'] ?: 'Davangere') ?></small>
              </td>
              <td>
                <form method="POST" class="d-flex gap-1 align-center">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="set_priority">
                  <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">
                  <select name="priority" class="form-select" style="padding:5px 8px;font-size:0.78rem;width:auto;" onchange="this.form.submit()">
                    <?php foreach (['low','medium','high','critical'] as $pr): ?>
                      <option value="<?= e($pr) ?>" <?= $c['priority'] === $pr ? 'selected' : '' ?>><?= e(ucfirst($pr)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td><?= e($c['assigned_field_officer'] ?: 'Not Allocated') ?></td>
              <td><?= statusBadge($c['status']) ?></td>
              <td class="text-right">
                <a href="<?= e(url('department/allocate-task.php?complaint_id=' . (int)$c['id'])) ?>" class="btn btn-primary btn-sm">Open</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
