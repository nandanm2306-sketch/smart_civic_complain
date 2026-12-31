<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('admin');
$pageTitle  = 'Department Management';
$activeMenu = 'departments';

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id     = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
        $name   = trim((string)($_POST['name'] ?? ''));
        $code   = strtoupper(trim((string)($_POST['code'] ?? '')));
        $head   = trim((string)($_POST['head_name'] ?? ''));
        $phone  = trim((string)($_POST['phone'] ?? ''));
        $email  = trim((string)($_POST['email'] ?? ''));
        $office = trim((string)($_POST['office_location'] ?? ''));
        $desc   = trim((string)($_POST['description'] ?? ''));
        $icon   = trim((string)($_POST['icon'] ?? 'fa-building-columns'));
        $status = (string)($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '' || $code === '') {
            setFlash('danger', 'Department name and code are required.');
        } else {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE departments SET name=?, code=?, description=?, head_name=?, phone=?, email=?, office_location=?, icon=?, status=? WHERE id=?'
                    );
                    $stmt->execute([$name, $code, $desc, $head, $phone, $email, $office, $icon, $status, $id]);
                    logActivity($pdo, (int)$dashUser['id'], 'edit_department', 'department', $id, 'Updated ' . $name);
                    setFlash('success', 'Department updated successfully.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO departments (name, code, description, head_name, phone, email, office_location, icon, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$name, $code, $desc, $head, $phone, $email, $office, $icon, $status]);
                    logActivity($pdo, (int)$dashUser['id'], 'add_department', 'department', (int)$pdo->lastInsertId(), 'Added ' . $name);
                    setFlash('success', 'Department added successfully.');
                }
            } catch (PDOException $e) {
                setFlash('danger', 'Department name or code already exists.');
            }
        }
        redirect('admin/departments.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        // Safeguard: Prevent deletion if linked to complaints, categories, or officers
        $linkedComplaints = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE department_id = {$id}")->fetchColumn();
        $linkedCategories = (int)$pdo->query("SELECT COUNT(*) FROM complaint_categories WHERE department_id = {$id}")->fetchColumn();
        if ($linkedComplaints > 0 || $linkedCategories > 0) {
            setFlash('danger', "Cannot delete: this department is linked to {$linkedComplaints} complaint(s) and {$linkedCategories} category record(s). Deactivate it instead.");
        } else {
            $pdo->prepare('DELETE FROM departments WHERE id = ?')->execute([$id]);
            logActivity($pdo, (int)$dashUser['id'], 'delete_department', 'department', $id, 'Deleted empty department.');
            setFlash('success', 'Department deleted successfully.');
        }
        redirect('admin/departments.php');
    }
}

$editDept = null;
if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $es = $pdo->prepare('SELECT * FROM departments WHERE id = ? LIMIT 1');
    $es->execute([(int)$_GET['edit']]);
    $editDept = $es->fetch() ?: null;
}

$departments = $pdo->query(
    'SELECT d.*,
            (SELECT COUNT(*) FROM complaints c WHERE c.department_id = d.id) AS complaint_count,
            (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.role IN ("department_officer","field_officer")) AS officer_count
     FROM departments d
     ORDER BY d.id ASC'
)->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="grid-2" style="grid-template-columns:1fr 1.55fr;align-items:start;">
  <div class="panel-card">
    <div class="panel-header"><h3><i class="fa-solid fa-plus-circle"></i> <?= $editDept ? 'Edit Department' : 'Add New Department' ?></h3></div>
    <div class="panel-body">
      <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editDept['id'] ?? 0) ?>">

        <div class="form-group">
          <label class="form-label">Department Name <span class="req">*</span></label>
          <input type="text" name="name" class="form-control" value="<?= e($editDept['name'] ?? '') ?>" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Code <span class="req">*</span></label>
            <input type="text" name="code" class="form-control" value="<?= e($editDept['code'] ?? '') ?>" placeholder="e.g. PWD-RD" required>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="active" <?= ($editDept['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
              <option value="inactive" <?= ($editDept['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Department Head</label>
          <input type="text" name="head_name" class="form-control" value="<?= e($editDept['head_name'] ?? '') ?>">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= e($editDept['phone'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= e($editDept['email'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Office Location</label>
          <input type="text" name="office_location" class="form-control" value="<?= e($editDept['office_location'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Font Awesome Icon Class</label>
          <input type="text" name="icon" class="form-control" value="<?= e($editDept['icon'] ?? 'fa-building-columns') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"><?= e($editDept['description'] ?? '') ?></textarea>
        </div>
        <div class="d-flex gap-1">
          <button type="submit" class="btn btn-primary"><?= $editDept ? 'Update Department' : 'Create Department' ?></button>
          <?php if ($editDept): ?>
            <a href="<?= e(url('admin/departments.php')) ?>" class="btn btn-outline">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="panel-card">
    <div class="panel-header"><h3><i class="fa-solid fa-building-columns"></i> Municipal Departments (<?= count($departments) ?>)</h3></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Department</th><th>Head / Contact</th><th>Load</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($departments as $d): ?>
            <tr>
              <td>
                <span class="code-chip"><?= e($d['code']) ?></span><br>
                <strong><?= e($d['name']) ?></strong>
              </td>
              <td><?= e($d['head_name'] ?: '—') ?><br><small class="text-muted"><?= e($d['phone'] ?: '') ?></small></td>
              <td>
                <small><?= (int)$d['complaint_count'] ?> complaints</small><br>
                <small class="text-muted"><?= (int)$d['officer_count'] ?> officers</small>
              </td>
              <td><?= statusBadge($d['status']) ?></td>
              <td class="text-right">
                <a href="?edit=<?= (int)$d['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                <form method="POST" style="display:inline;">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete department <?= e($d['name']) ?>?">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
