<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser = requireRole('admin');
$pdo      = getDBConnection();

$type = (string)($_GET['type'] ?? 'all');
if (!in_array($type, ['department_officer', 'field_officer', 'all'], true)) {
    $type = 'all';
}

$pageTitle  = match ($type) {
    'department_officer' => 'Department Officers',
    'field_officer'      => 'Field Officers',
    default              => 'Officer Management',
};
$activeMenu = $type === 'field_officer' ? 'field_off' : 'dept_off';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create_officer') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $phone    = trim((string)($_POST['phone'] ?? ''));
        $role     = (string)($_POST['role'] ?? 'field_officer');
        $deptId   = (int)($_POST['department_id'] ?? 0);
        $empId    = trim((string)($_POST['employee_id'] ?? ''));
        $desig    = trim((string)($_POST['designation'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if (!in_array($role, ['department_officer', 'field_officer'], true) || $deptId <= 0 || strlen($password) < 8 || $fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('danger', 'Please complete all required fields with a valid email and min 8-char password.');
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, email, phone, password_hash, role, department_id, employee_id, designation, approval_status, account_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'approved', 'active')"
                );
                $stmt->execute([$fullName, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role, $deptId, $empId ?: null, $desig ?: roleLabel($role)]);
                logActivity($pdo, (int)$dashUser['id'], 'create_officer', 'user', (int)$pdo->lastInsertId(), 'Created ' . roleLabel($role) . ': ' . $fullName);
                setFlash('success', roleLabel($role) . ' account created and approved.');
            } catch (PDOException) {
                setFlash('danger', 'Email address or Employee ID already exists.');
            }
        }
        redirect('admin/officers.php?type=' . urlencode($type));
    }

    $userId = (int)($_POST['user_id'] ?? 0);
    if ($userId > 0) {
        $chk = $pdo->prepare("SELECT id, full_name, role FROM users WHERE id = ? AND role IN ('department_officer','field_officer') LIMIT 1");
        $chk->execute([$userId]);
        $target = $chk->fetch();
        if ($target) {
            if ($action === 'approve') {
                $pdo->prepare("UPDATE users SET approval_status = 'approved', account_status = 'active' WHERE id = ?")->execute([$userId]);
                createNotification($pdo, $userId, null, 'Officer Account Approved', 'Your official portal account has been approved by the Administrator.', 'success');
                logActivity($pdo, (int)$dashUser['id'], 'approve_officer', 'user', $userId, 'Approved ' . $target['full_name']);
                setFlash('success', 'Officer account approved.');
            } elseif ($action === 'reject') {
                $pdo->prepare("UPDATE users SET approval_status = 'rejected' WHERE id = ?")->execute([$userId]);
                logActivity($pdo, (int)$dashUser['id'], 'reject_officer', 'user', $userId, 'Rejected ' . $target['full_name']);
                setFlash('warning', 'Officer registration rejected.');
            } elseif ($action === 'toggle_active') {
                $newState = (string)($_POST['new_state'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
                $pdo->prepare('UPDATE users SET account_status = ? WHERE id = ?')->execute([$newState, $userId]);
                logActivity($pdo, (int)$dashUser['id'], 'toggle_officer', 'user', $userId, 'Set account ' . $newState);
                setFlash('success', 'Officer account set to ' . $newState . '.');
            }
        }
    }
    redirect('admin/officers.php?type=' . urlencode($type));
}

$statusFilter = (string)($_GET['status'] ?? '');
$where = ["u.role IN ('department_officer','field_officer')"];
$params = [];
if ($type !== 'all') {
    $where[] = 'u.role = ?';
    $params[] = $type;
}
if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
    $where[] = 'u.approval_status = ?';
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare(
    'SELECT u.*, d.name AS department_name, d.code AS department_code
     FROM users u
     LEFT JOIN departments d ON d.id = u.department_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY FIELD(u.approval_status, "pending", "approved", "rejected"), u.role ASC, u.full_name ASC'
);
$stmt->execute($params);
$officers = $stmt->fetchAll();

$departments = $pdo->query("SELECT id, name, code FROM departments WHERE status = 'active' ORDER BY name ASC")->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="d-flex gap-1 mb-2 flex-wrap">
  <a href="?type=all" class="btn <?= $type === 'all' ? 'btn-navy' : 'btn-outline' ?> btn-sm">All Officers</a>
  <a href="?type=department_officer" class="btn <?= $type === 'department_officer' ? 'btn-navy' : 'btn-outline' ?> btn-sm">Department Officers</a>
  <a href="?type=field_officer" class="btn <?= $type === 'field_officer' ? 'btn-navy' : 'btn-outline' ?> btn-sm">Field Officers</a>
  <a href="?type=all&status=pending" class="btn <?= $statusFilter === 'pending' ? 'btn-warning' : 'btn-outline' ?> btn-sm">Pending Only</a>
</div>

<div class="panel-card">
  <div class="panel-header"><h3><i class="fa-solid fa-users-gear"></i> <?= e($pageTitle) ?> (<?= count($officers) ?>)</h3></div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>Officer</th><th>Role &amp; Emp ID</th><th>Department</th><th>Approval</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($officers as $o): ?>
          <tr>
            <td><strong><?= e($o['full_name']) ?></strong><br><small class="text-muted"><?= e($o['email']) ?> · <?= e($o['phone'] ?: '—') ?></small></td>
            <td><?= e(roleLabel($o['role'])) ?><br><span class="code-chip"><?= e($o['employee_id'] ?: 'N/A') ?></span></td>
            <td><?= e($o['department_name'] ?: 'Unassigned') ?></td>
            <td><?= statusBadge($o['approval_status']) ?></td>
            <td><?= statusBadge($o['account_status']) ?></td>
            <td class="text-right">
              <form method="POST" style="display:inline-flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
                <?= csrfField() ?>
                <input type="hidden" name="user_id" value="<?= (int)$o['id'] ?>">
                <?php if ($o['approval_status'] === 'pending'): ?>
                  <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">Approve</button>
                  <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm" data-confirm="Reject this officer account?">Reject</button>
                <?php else: ?>
                  <input type="hidden" name="new_state" value="<?= $o['account_status'] === 'active' ? 'inactive' : 'active' ?>">
                  <button type="submit" name="action" value="toggle_active" class="btn btn-outline btn-sm">
                    <?= $o['account_status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                  </button>
                <?php endif; ?>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel-card">
  <div class="panel-header"><h3><i class="fa-solid fa-user-plus"></i> Add Authorized Officer Directly</h3></div>
  <div class="panel-body">
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="create_officer">
      <div class="form-row-3">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Official Email *</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control">
        </div>
      </div>
      <div class="form-row-3">
        <div class="form-group">
          <label class="form-label">Role *</label>
          <select name="role" class="form-select" required>
            <option value="department_officer">Department Officer</option>
            <option value="field_officer" <?= $type === 'field_officer' ? 'selected' : '' ?>>Field Officer</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Department *</label>
          <select name="department_id" class="form-select" required>
            <option value="">-- Select --</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Employee ID</label>
          <input type="text" name="employee_id" class="form-control" placeholder="e.g. DVG-FO-215">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Designation</label>
          <input type="text" name="designation" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Initial Password * (min 8 chars)</label>
          <input type="password" name="password" class="form-control" minlength="8" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create &amp; Approve Officer</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
