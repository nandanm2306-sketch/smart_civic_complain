<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('department_officer');
$pageTitle  = 'Officer Profile';
$activeMenu = 'profile';
$pdo        = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = (string)($_POST['action'] ?? 'update_profile');

    if ($action === 'update_profile') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone    = trim((string)($_POST['phone'] ?? ''));
        $desig    = trim((string)($_POST['designation'] ?? ''));
        if ($fullName !== '') {
            $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, designation = ? WHERE id = ?')
                ->execute([$fullName, $phone, $desig, (int)$dashUser['id']]);
            setFlash('success', 'Profile updated.');
        }
        redirect('department/profile.php');
    }

    if ($action === 'change_password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $con = (string)($_POST['confirm_password'] ?? '');
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([(int)$dashUser['id']]);
        if (!password_verify($cur, (string)$stmt->fetchColumn())) {
            setFlash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8 || $new !== $con) {
            setFlash('danger', 'New password must be at least 8 characters and match confirmation.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), (int)$dashUser['id']]);
            setFlash('success', 'Password updated successfully.');
        }
        redirect('department/profile.php');
    }
}

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="grid-2" style="align-items:start;">
  <div class="panel-card">
    <div class="panel-header"><h3><i class="fa-solid fa-user-tie"></i> Official Details</h3></div>
    <div class="panel-body">
      <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="form-group"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" value="<?= e($dashUser['full_name']) ?>" required></div>
        <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-control" value="<?= e($dashUser['email']) ?>" disabled></div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Department</label><input type="text" class="form-control" value="<?= e($dashUser['department_name']) ?>" disabled></div>
          <div class="form-group"><label class="form-label">Employee ID</label><input type="text" class="form-control" value="<?= e($dashUser['employee_id']) ?>" disabled></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($dashUser['phone']) ?>"></div>
          <div class="form-group"><label class="form-label">Designation</label><input type="text" name="designation" class="form-control" value="<?= e($dashUser['designation']) ?>"></div>
        </div>
        <button type="submit" class="btn btn-primary">Save Details</button>
      </form>
    </div>
  </div>

  <div class="panel-card">
    <div class="panel-header"><h3><i class="fa-solid fa-lock"></i> Change Password</h3></div>
    <div class="panel-body">
      <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="change_password">
        <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
        <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" minlength="8" required></div>
        <div class="form-group"><label class="form-label">Confirm Password</label><input type="password" name="confirm_password" class="form-control" minlength="8" required></div>
        <button type="submit" class="btn btn-navy">Update Password</button>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
