<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('admin');
$pageTitle  = 'Complaint Management';
$activeMenu = 'complaints';

$pdo = getDBConnection();

$search   = trim((string)($_GET['q'] ?? ''));
$category = isset($_GET['category']) && ctype_digit($_GET['category']) ? (int)$_GET['category'] : 0;
$dept     = isset($_GET['department']) && ctype_digit($_GET['department']) ? (int)$_GET['department'] : 0;
$status   = (string)($_GET['status'] ?? '');

$where  = ['1 = 1'];
$params = [];

if ($search !== '') {
    $where[] = '(c.complaint_code LIKE ? OR c.title LIKE ? OR u.full_name LIKE ? OR c.location_address LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($category > 0) {
    $where[] = 'c.category_id = ?';
    $params[] = $category;
}
if ($dept > 0) {
    $where[] = 'c.department_id = ?';
    $params[] = $dept;
}
if ($status !== '' && in_array($status, ['submitted','under_review','assigned','in_progress','resolved','closed','rejected'], true)) {
    $where[] = 'c.status = ?';
    $params[] = $status;
}

$sql = 'SELECT c.*, cat.name AS category_name, d.name AS department_name, u.full_name AS citizen_name,
               (SELECT COUNT(*) FROM complaint_evidence ev WHERE ev.complaint_id = c.id) AS photo_count
        FROM complaints c
        INNER JOIN complaint_categories cat ON cat.id = c.category_id
        INNER JOIN citizens ct ON ct.id = c.citizen_id
        INNER JOIN users u ON u.id = ct.user_id
        LEFT JOIN departments d ON d.id = c.department_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY c.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$categories  = $pdo->query('SELECT id, name FROM complaint_categories ORDER BY name ASC')->fetchAll();
$departments = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name ASC")->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card">
  <div class="panel-header">
    <h2><i class="fa-solid fa-clipboard-list"></i> All Civic Complaints (<?= count($complaints) ?>)</h2>
    <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-outline btn-sm">
      <i class="fa-solid fa-file-csv"></i> Export Report
    </a>
  </div>

  <form method="GET" class="filter-bar">
    <input type="text" name="q" class="form-control search-field" value="<?= e($search) ?>" placeholder="Search ID, title, citizen, location...">
    <select name="category" class="form-select">
      <option value="">All Categories</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int)$cat['id'] ?>" <?= $category === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="department" class="form-select">
      <option value="">All Departments</option>
      <?php foreach ($departments as $d): ?>
        <option value="<?= (int)$d['id'] ?>" <?= $dept === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" class="form-select">
      <option value="">All Statuses</option>
      <?php foreach (['submitted','under_review','assigned','in_progress','resolved','closed','rejected'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(statusLabel($st)) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-navy btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
    <a href="<?= e(url('admin/complaints.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
  </form>

  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Title &amp; Citizen</th>
          <th>Category</th>
          <th>Department</th>
          <th>Priority</th>
          <th>Status</th>
          <th>Photos</th>
          <th>Date</th>
          <th class="text-right">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($complaints)): ?>
          <tr><td colspan="9" class="text-center text-muted" style="padding:36px;">No complaints match the selected filters.</td></tr>
        <?php else: ?>
          <?php foreach ($complaints as $c): ?>
            <tr>
              <td><span class="code-chip"><?= e($c['complaint_code']) ?></span></td>
              <td>
                <strong><?= e($c['title']) ?></strong><br>
                <small class="text-muted"><?= e($c['citizen_name']) ?> · <?= e($c['ward_number'] ?: 'Davangere') ?></small>
              </td>
              <td><?= e($c['category_name']) ?></td>
              <td><?= e($c['department_name'] ?: 'Unassigned') ?></td>
              <td><?= priorityBadge($c['priority']) ?></td>
              <td><?= statusBadge($c['status']) ?></td>
              <td><span class="badge badge-neutral"><i class="fa-regular fa-image"></i> <?= (int)$c['photo_count'] ?></span></td>
              <td><?= e(formatDate($c['created_at'])) ?></td>
              <td class="text-right">
                <a href="<?= e(url('admin/complaint-details.php?id=' . (int)$c['id'])) ?>" class="btn btn-primary btn-sm">Manage</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
