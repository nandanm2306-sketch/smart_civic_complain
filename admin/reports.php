<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser = requireRole('admin');
$pdo      = getDBConnection();

$from   = (string)($_GET['from'] ?? '');
$to     = (string)($_GET['to'] ?? '');
$dept   = isset($_GET['department']) && ctype_digit($_GET['department']) ? (int)$_GET['department'] : 0;
$cat    = isset($_GET['category']) && ctype_digit($_GET['category']) ? (int)$_GET['category'] : 0;
$status = (string)($_GET['status'] ?? '');

$where = ['1 = 1'];
$params = [];

if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $where[] = 'DATE(c.created_at) >= ?';
    $params[] = $from;
}
if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $where[] = 'DATE(c.created_at) <= ?';
    $params[] = $to;
}
if ($dept > 0) {
    $where[] = 'c.department_id = ?';
    $params[] = $dept;
}
if ($cat > 0) {
    $where[] = 'c.category_id = ?';
    $params[] = $cat;
}
if ($status !== '' && in_array($status, ['submitted','under_review','assigned','in_progress','resolved','closed','rejected'], true)) {
    $where[] = 'c.status = ?';
    $params[] = $status;
}

$sql = 'SELECT c.complaint_code, c.title, cat.name AS category_name, d.name AS department_name,
               u.full_name AS citizen_name, c.ward_number, c.location_address, c.priority,
               c.status, c.created_at, c.resolved_at, c.closed_at
        FROM complaints c
        INNER JOIN complaint_categories cat ON cat.id = c.category_id
        INNER JOIN citizens ct ON ct.id = c.citizen_id
        INNER JOIN users u ON u.id = ct.user_id
        LEFT JOIN departments d ON d.id = c.department_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY c.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Handle real CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    logActivity($pdo, (int)$dashUser['id'], 'export_report_csv', 'reports', null, 'Exported ' . count($rows) . ' rows.');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="davangere_civic_report_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Complaint ID', 'Title', 'Category', 'Department', 'Citizen', 'Ward', 'Location', 'Priority', 'Status', 'Submitted At', 'Resolved At', 'Closed At']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['complaint_code'], $r['title'], $r['category_name'], $r['department_name'] ?: 'Unassigned',
            $r['citizen_name'], $r['ward_number'] ?: '', $r['location_address'], ucfirst($r['priority']),
            statusLabel($r['status']), $r['created_at'], $r['resolved_at'] ?: '', $r['closed_at'] ?: ''
        ]);
    }
    fclose($out);
    exit;
}

$pageTitle  = 'Reports & Analytics';
$activeMenu = 'reports';

$departments = $pdo->query('SELECT id, name FROM departments ORDER BY name ASC')->fetchAll();
$categories  = $pdo->query('SELECT id, name FROM complaint_categories ORDER BY name ASC')->fetchAll();

$totalCount    = count($rows);
$resolvedCount = count(array_filter($rows, fn($r) => in_array($r['status'], ['resolved', 'closed'], true)));
$pendingCount  = count(array_filter($rows, fn($r) => in_array($r['status'], ['submitted', 'under_review', 'assigned', 'in_progress'], true)));

$exportQuery = http_build_query(array_merge($_GET, ['export' => 'csv']));

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);">
  <div class="kpi-card">
    <div class="kpi-info"><span>Matching Complaints</span><strong><?= $totalCount ?></strong></div>
    <div class="kpi-icon blue"><i class="fa-solid fa-file-lines"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>Resolved / Closed</span><strong><?= $resolvedCount ?></strong></div>
    <div class="kpi-icon success"><i class="fa-solid fa-circle-check"></i></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-info"><span>Active / Pending</span><strong><?= $pendingCount ?></strong></div>
    <div class="kpi-icon warning"><i class="fa-solid fa-hourglass-half"></i></div>
  </div>
</div>

<div class="panel-card">
  <div class="panel-header">
    <h2><i class="fa-solid fa-file-csv"></i> Complaint Report Generator</h2>
    <div class="d-flex gap-1 no-print">
      <a href="?<?= e($exportQuery) ?>" class="btn btn-success btn-sm"><i class="fa-solid fa-download"></i> Export CSV</a>
      <button type="button" onclick="window.print()" class="btn btn-navy btn-sm"><i class="fa-solid fa-print"></i> Print Report</button>
    </div>
  </div>

  <form method="GET" class="filter-bar no-print">
    <input type="date" name="from" class="form-control" value="<?= e($from) ?>" title="From Date">
    <input type="date" name="to" class="form-control" value="<?= e($to) ?>" title="To Date">
    <select name="department" class="form-select">
      <option value="">All Departments</option>
      <?php foreach ($departments as $d): ?>
        <option value="<?= (int)$d['id'] ?>" <?= $dept === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="category" class="form-select">
      <option value="">All Categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" class="form-select">
      <option value="">All Statuses</option>
      <?php foreach (['submitted','under_review','assigned','in_progress','resolved','closed','rejected'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(statusLabel($st)) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Generate</button>
    <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
  </form>

  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr><th>ID</th><th>Title</th><th>Category</th><th>Department</th><th>Citizen</th><th>Priority</th><th>Status</th><th>Submitted</th></tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="8" class="text-center text-muted" style="padding:32px;">No records found for selected report filters.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><span class="code-chip"><?= e($r['complaint_code']) ?></span></td>
              <td><?= e($r['title']) ?></td>
              <td><?= e($r['category_name']) ?></td>
              <td><?= e($r['department_name'] ?: 'Unassigned') ?></td>
              <td><?= e($r['citizen_name']) ?></td>
              <td><?= priorityBadge($r['priority']) ?></td>
              <td><?= statusBadge($r['status']) ?></td>
              <td><?= e(formatDate($r['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
