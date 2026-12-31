<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser  = requireRole('citizen');
$citizenId = (int)$dashUser['citizen_id'];
$filter    = (string)($_GET['filter'] ?? '');
$status    = (string)($_GET['status'] ?? '');
$search    = trim((string)($_GET['q'] ?? ''));

$isCompletedView = ($filter === 'completed');
$pageTitle  = $isCompletedView ? 'Completed Complaints' : 'My Complaints';
$activeMenu = $isCompletedView ? 'completed' : 'complaints';

$pdo = getDBConnection();
$where = ['c.citizen_id = ?'];
$params = [$citizenId];

if ($isCompletedView) {
    $where[] = "c.status IN ('resolved','closed')";
} elseif ($status !== '' && in_array($status, ['submitted','under_review','assigned','in_progress','resolved','closed','rejected'], true)) {
    $where[] = 'c.status = ?';
    $params[] = $status;
}

if ($search !== '') {
    $where[] = '(c.complaint_code LIKE ? OR c.title LIKE ? OR c.location_address LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

$sql = 'SELECT c.*, cat.name AS category_name, d.name AS department_name,
               (SELECT COUNT(*) FROM feedback f WHERE f.complaint_id = c.id) AS has_feedback
        FROM complaints c
        INNER JOIN complaint_categories cat ON cat.id = c.category_id
        LEFT JOIN departments d ON d.id = c.department_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY c.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card">
  <div class="panel-header">
    <h2><i class="fa-solid <?= $isCompletedView ? 'fa-circle-check' : 'fa-clipboard-list' ?>"></i> <?= e($pageTitle) ?> (<?= count($complaints) ?>)</h2>
    <a href="<?= e(url('citizen/register-complaint.php')) ?>" class="btn btn-primary btn-sm">
      <i class="fa-solid fa-plus-circle"></i> New Complaint
    </a>
  </div>

  <form method="GET" class="filter-bar">
    <?php if ($isCompletedView): ?>
      <input type="hidden" name="filter" value="completed">
    <?php endif; ?>
    <input type="text" name="q" class="form-control search-field" value="<?= e($search) ?>" placeholder="Search by ID, title, or address...">
    <?php if (!$isCompletedView): ?>
      <select name="status" class="form-select">
        <option value="">All Statuses</option>
        <?php foreach (['submitted','under_review','assigned','in_progress','resolved','closed','rejected'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(statusLabel($st)) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
    <button type="submit" class="btn btn-navy btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
    <a href="<?= e(url('citizen/my-complaints.php' . ($isCompletedView ? '?filter=completed' : ''))) ?>" class="btn btn-outline btn-sm">Reset</a>
  </form>

  <?php if (empty($complaints)): ?>
    <div class="empty-state">
      <i class="fa-solid fa-clipboard-question"></i>
      <h4>No Complaints Found</h4>
      <p>No records match your current filter criteria.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Complaint ID</th>
            <th>Title &amp; Category</th>
            <th>Department</th>
            <th>Submitted</th>
            <th>Status</th>
            <th>Feedback</th>
            <th class="text-right">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($complaints as $c): ?>
            <tr>
              <td><span class="code-chip"><?= e($c['complaint_code']) ?></span></td>
              <td>
                <strong><?= e($c['title']) ?></strong><br>
                <small class="text-muted"><?= e($c['category_name']) ?></small>
              </td>
              <td><?= e($c['department_name'] ?: 'Pending') ?></td>
              <td><?= e(formatDate($c['created_at'])) ?></td>
              <td><?= statusBadge($c['status']) ?></td>
              <td>
                <?php if ((int)$c['has_feedback'] > 0): ?>
                  <span class="badge badge-success"><i class="fa-solid fa-star"></i> Submitted</span>
                <?php elseif (in_array($c['status'], ['resolved','closed'], true)): ?>
                  <a href="<?= e(url('citizen/complaint-details.php?id=' . (int)$c['id'] . '#feedback')) ?>" class="badge badge-warning">Rate Service</a>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td class="text-right">
                <a href="<?= e(url('citizen/complaint-details.php?id=' . (int)$c['id'])) ?>" class="btn btn-outline btn-sm">
                  <i class="fa-regular fa-eye"></i> Details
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
