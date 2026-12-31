<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('admin');
$pageTitle  = 'Citizen Management';
$activeMenu = 'citizens';

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $userId = (int)($_POST['user_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');

    if ($userId > 0) {
        $check = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'citizen' LIMIT 1");
        $check->execute([$userId]);
        $target = $check->fetch();

        if ($target) {
            if ($action === 'approve') {
                $pdo->prepare("UPDATE users SET approval_status = 'approved', account_status = 'active' WHERE id = ?")->execute([$userId]);
                createNotification($pdo, $userId, null, 'Account Approved', 'Your Citizen account has been approved. You may now register complaints.', 'success');
                logActivity($pdo, (int)$dashUser['id'], 'approve_citizen', 'user', $userId, 'Approved citizen: ' . $target['full_name']);
                setFlash('success', 'Citizen account approved.');
            } elseif ($action === 'reject') {
                $pdo->prepare("UPDATE users SET approval_status = 'rejected' WHERE id = ?")->execute([$userId]);
                logActivity($pdo, (int)$dashUser['id'], 'reject_citizen', 'user', $userId, 'Rejected citizen: ' . $target['full_name']);
                setFlash('warning', 'Citizen registration rejected.');
            } elseif ($action === 'toggle_active') {
                $newState = (string)($_POST['new_state'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
                $pdo->prepare('UPDATE users SET account_status = ? WHERE id = ?')->execute([$newState, $userId]);
                logActivity($pdo, (int)$dashUser['id'], 'toggle_citizen', 'user', $userId, 'Set citizen account ' . $newState);
                setFlash('success', 'Citizen account marked ' . $newState . '.');
            }
        }
    }
    redirect('admin/citizens.php');
}

$statusFilter = (string)($_GET['status'] ?? '');
$search       = trim((string)($_GET['q'] ?? ''));

$where  = ["u.role = 'citizen'"];
$params = [];
if (in_array($statusFilter, ['pending','approved','rejected'], true)) {
    $where[] = 'u.approval_status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

$stmt = $pdo->prepare(
    'SELECT u.*, c.ward_number, c.area, c.address,
            (SELECT COUNT(*) FROM complaints cp WHERE cp.citizen_id = c.id) AS total_complaints
     FROM users u
     LEFT JOIN citizens c ON c.user_id = u.id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY FIELD(u.approval_status, "pending", "approved", "rejected"), u.created_at DESC'
);
$stmt->execute($params);
$citizens = $stmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card">
  <div class="panel-header">
    <h2><i class="fa-solid fa-users"></i> Registered Citizens (<?= count($citizens) ?>)</h2>
  </div>

  <form method="GET" class="filter-bar">
    <input type="text" name="q" class="form-control search-field" value="<?= e($search) ?>" placeholder="Search by name, email, phone...">
    <select name="status" class="form-select">
      <option value="">All Approval States</option>
      <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
      <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
      <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
    </select>
    <button type="submit" class="btn btn-navy btn-sm">Filter</button>
    <a href="<?= e(url('admin/citizens.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
  </form>

  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr><th>Citizen</th><th>Contact</th><th>Ward / Area</th><th>Complaints</th><th>Approval</th><th>Account</th><th class="text-right">Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($citizens as $ct): ?>
          <tr>
            <td><strong><?= e($ct['full_name']) ?></strong><br><small class="text-muted">Joined <?= e(formatDate($ct['created_at'])) ?></small></td>
            <td><?= e($ct['email']) ?><br><small class="text-muted"><?= e($ct['phone'] ?: '—') ?></small></td>
            <td><?= e($ct['ward_number'] ?: '—') ?><br><small class="text-muted"><?= e($ct['area'] ?: '—') ?></small></td>
            <td><span class="badge badge-neutral"><?= (int)$ct['total_complaints'] ?></span></td>
            <td><?= statusBadge($ct['approval_status']) ?></td>
            <td><?= statusBadge($ct['account_status']) ?></td>
            <td class="text-right">
              <form method="POST" style="display:inline-flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
                <?= csrfField() ?>
                <input type="hidden" name="user_id" value="<?= (int)$ct['id'] ?>">
                <?php if ($ct['approval_status'] === 'pending'): ?>
                  <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">Approve</button>
                  <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm" data-confirm="Reject this citizen registration?">Reject</button>
                <?php else: ?>
                  <input type="hidden" name="new_state" value="<?= $ct['account_status'] === 'active' ? 'inactive' : 'active' ?>">
                  <button type="submit" name="action" value="toggle_active" class="btn btn-outline btn-sm">
                    <?= $ct['account_status'] === 'active' ? 'Deactivate' : 'Activate' ?>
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

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
