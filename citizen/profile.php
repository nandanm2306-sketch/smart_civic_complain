<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('citizen');
$pageTitle  = 'My Profile';
$activeMenu = 'profile';
$pdo        = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = (string)($_POST['action'] ?? 'update_profile');

    if ($action === 'update_profile') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone    = trim((string)($_POST['phone'] ?? ''));
        $ward     = trim((string)($_POST['ward_number'] ?? ''));
        $area     = trim((string)($_POST['area'] ?? ''));
        $address  = trim((string)($_POST['address'] ?? ''));
        $pincode  = trim((string)($_POST['pincode'] ?? ''));

        if (strlen($fullName) < 2) {
            setFlash('danger', 'Full name must be at least 2 characters.');
        } else {
            $profileImg = $dashUser['profile_image'];
            if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
                $up = handleImageUpload($_FILES['avatar'], 'profiles', 2);
                if (isset($up['error'])) {
                    setFlash('danger', $up['error']);
                    redirect('citizen/profile.php');
                }
                if (!empty($up['success'])) {
                    $profileImg = $up['file_path'];
                }
            }

            $uStmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, profile_image = ? WHERE id = ?');
            $uStmt->execute([$fullName, $phone, $profileImg, (int)$dashUser['id']]);

            $cStmt = $pdo->prepare('UPDATE citizens SET ward_number = ?, area = ?, address = ?, pincode = ? WHERE user_id = ?');
            $cStmt->execute([$ward ?: null, $area ?: null, $address ?: null, $pincode ?: null, (int)$dashUser['id']]);

            logActivity($pdo, (int)$dashUser['id'], 'update_profile', 'user', (int)$dashUser['id'], 'Updated citizen profile.');
            setFlash('success', 'Profile updated successfully.');
        }
        redirect('citizen/profile.php');
    }

    if ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $pwStmt->execute([(int)$dashUser['id']]);
        $hash = (string)$pwStmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            setFlash('danger', 'Current password is incorrect.');
        } elseif (strlen($newPass) < 8) {
            setFlash('danger', 'New password must be at least 8 characters.');
        } elseif ($newPass !== $confirm) {
            setFlash('danger', 'New passwords do not match.');
        } else {
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), (int)$dashUser['id']]);
            logActivity($pdo, (int)$dashUser['id'], 'change_password', 'user', (int)$dashUser['id'], 'Password changed.');
            setFlash('success', 'Password changed successfully.');
        }
        redirect('citizen/profile.php');
    }
}

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="grid-2" style="align-items:start;">
  <div class="panel-card">
    <div class="panel-header"><h3><i class="fa-solid fa-user-pen"></i> Personal Information</h3></div>
    <div class="panel-body">
      <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?= e($dashUser['full_name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" class="form-control" value="<?= e($dashUser['email']) ?>" disabled>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="text" name="phone" class="form-control" value="<?= e($dashUser['phone']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Ward Number</label>
            <input type="text" name="ward_number" class="form-control" value="<?= e($dashUser['ward_number']) ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Area / Locality</label>
            <input type="text" name="area" class="form-control" value="<?= e($dashUser['area']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Pincode</label>
            <input type="text" name="pincode" class="form-control" value="<?= e($dashUser['pincode']) ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Residential Address</label>
          <textarea name="address" class="form-control" rows="2"><?= e($dashUser['address']) ?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Profile Photo (Optional · Max 2 MB)</label>
          <input type="file" name="avatar" class="form-control" accept="image/jpeg,image/png,image/webp">
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
      </form>
    </div>
  </div>

  <div class="panel-card">
    <div class="panel-header"><h3><i class="fa-solid fa-lock"></i> Change Password</h3></div>
    <div class="panel-body">
      <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="change_password">
        <div class="form-group">
          <label class="form-label">Current Password</label>
          <input type="password" name="current_password" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">New Password</label>
          <input type="password" name="new_password" class="form-control" minlength="8" required>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-navy"><i class="fa-solid fa-key"></i> Update Password</button>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
