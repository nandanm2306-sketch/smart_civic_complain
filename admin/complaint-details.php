<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('admin');
$id         = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
$useLeaflet = true;

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT c.*, cat.name AS category_name, d.name AS department_name,
            u.full_name AS citizen_name, u.email AS citizen_email, u.phone AS citizen_phone
     FROM complaints c
     INNER JOIN complaint_categories cat ON cat.id = c.category_id
     INNER JOIN citizens ct ON ct.id = c.citizen_id
     INNER JOIN users u ON u.id = ct.user_id
     LEFT JOIN departments d ON d.id = c.department_id
     WHERE c.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$complaint = $stmt->fetch();

if (!$complaint) {
    setFlash('danger', 'Complaint not found.');
    redirect('admin/complaints.php');
}

// Handle Admin Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'assign_department') {
        $deptId   = (int)($_POST['department_id'] ?? 0);
        $priority = (string)($_POST['priority'] ?? $complaint['priority']);
        $notes    = trim((string)($_POST['notes'] ?? ''));

        if ($deptId <= 0) {
            setFlash('danger', 'Please select a department to assign.');
        } else {
            if (!in_array($priority, ['low', 'medium', 'high', 'critical'], true)) {
                $priority = $complaint['priority'];
            }

            $pdo->beginTransaction();
            try {
                // Mark older assignments reassigned
                $pdo->prepare("UPDATE complaint_assignments SET status = 'reassigned' WHERE complaint_id = ? AND status = 'active'")->execute([$id]);

                $deptOfficerStmt = $pdo->prepare(
                    "SELECT id FROM users WHERE role = 'department_officer' AND department_id = ? AND approval_status = 'approved' AND account_status = 'active' LIMIT 1"
                );
                $deptOfficerStmt->execute([$deptId]);
                $deptOfficerId = $deptOfficerStmt->fetchColumn() ?: null;

                $insA = $pdo->prepare(
                    'INSERT INTO complaint_assignments (complaint_id, department_id, assigned_by, department_officer_id, notes, status)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $insA->execute([$id, $deptId, (int)$dashUser['id'], $deptOfficerId, $notes ?: null, 'active']);

                $pdo->prepare('UPDATE complaints SET department_id = ?, priority = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([$deptId, $priority, $id]);

                $deptNameStmt = $pdo->prepare('SELECT name FROM departments WHERE id = ?');
                $deptNameStmt->execute([$deptId]);
                $deptName = (string)$deptNameStmt->fetchColumn();

                recordComplaintStatusChange(
                    $pdo,
                    $id,
                    'assigned',
                    (int)$dashUser['id'],
                    'admin',
                    'Assigned to ' . $deptName . ($notes !== '' ? '. Note: ' . $notes : '.')
                );

                if ($deptOfficerId) {
                    createNotification(
                        $pdo,
                        (int)$deptOfficerId,
                        $id,
                        'New Complaint Assigned',
                        sprintf('%s (%s) has been assigned to %s.', $complaint['complaint_code'], $complaint['title'], $deptName),
                        'info'
                    );
                }

                logActivity($pdo, (int)$dashUser['id'], 'assign_complaint', 'complaint', $id, 'Assigned to ' . $deptName);
                $pdo->commit();
                setFlash('success', "Complaint assigned to {$deptName}.");
            } catch (Throwable $e) {
                $pdo->rollBack();
                error_log('[DSCS ASSIGN ERROR] ' . $e->getMessage());
                setFlash('danger', 'Could not assign complaint.');
            }
        }
        redirect('admin/complaint-details.php?id=' . $id);
    }

    if ($action === 'update_status') {
        $newStatus = (string)($_POST['new_status'] ?? '');
        $remarks   = trim((string)($_POST['remarks'] ?? ''));
        $summary   = trim((string)($_POST['resolution_summary'] ?? ''));

        if (!canTransitionComplaintStatus((string)$complaint['status'], $newStatus, 'admin')) {
            setFlash('danger', 'Invalid status transition from ' . statusLabel($complaint['status']) . ' to ' . statusLabel($newStatus) . '.');
        } else {
            recordComplaintStatusChange($pdo, $id, $newStatus, (int)$dashUser['id'], 'admin', $remarks, $summary !== '' ? $summary : null);
            logActivity($pdo, (int)$dashUser['id'], 'update_status', 'complaint', $id, 'Changed status to ' . $newStatus);
            setFlash('success', 'Complaint status updated to ' . statusLabel($newStatus) . '.');
        }
        redirect('admin/complaint-details.php?id=' . $id);
    }
}

$pageTitle  = 'Manage ' . $complaint['complaint_code'];
$activeMenu = 'complaints';

$departments = $pdo->query("SELECT id, name, code FROM departments WHERE status = 'active' ORDER BY name ASC")->fetchAll();

$hStmt = $pdo->prepare('SELECT h.*, u.full_name FROM complaint_status_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.complaint_id = ? ORDER BY h.created_at ASC, h.id ASC');
$hStmt->execute([$id]);
$history = $hStmt->fetchAll();

$eStmt = $pdo->prepare('SELECT * FROM complaint_evidence WHERE complaint_id = ? ORDER BY created_at DESC');
$eStmt->execute([$id]);
$evidence = $eStmt->fetchAll();

$tStmt = $pdo->prepare(
    'SELECT ft.*, u.full_name AS field_officer_name
     FROM field_tasks ft INNER JOIN users u ON u.id = ft.field_officer_id
     WHERE ft.complaint_id = ? ORDER BY ft.created_at DESC'
);
$tStmt->execute([$id]);
$tasks = $tStmt->fetchAll();

$allowedNextStatuses = array_filter(
    ['under_review', 'assigned', 'in_progress', 'resolved', 'closed', 'rejected'],
    fn($st) => $st !== $complaint['status'] && canTransitionComplaintStatus((string)$complaint['status'], $st, 'admin')
);

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="d-flex justify-between align-center flex-wrap gap-2 mb-2">
  <a href="<?= e(url('admin/complaints.php')) ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Complaints</a>
  <button type="button" onclick="window.print()" class="btn btn-outline btn-sm no-print"><i class="fa-solid fa-print"></i> Print Case</button>
</div>

<div class="grid-2" style="grid-template-columns:1.45fr 1fr;align-items:start;">
  <div>
    <div class="panel-card">
      <div class="panel-body">
        <div class="d-flex justify-between align-center flex-wrap gap-2 mb-2">
          <div>
            <span class="code-chip"><?= e($complaint['complaint_code']) ?></span>
            <h2 class="mt-1 mb-0"><?= e($complaint['title']) ?></h2>
          </div>
          <div class="d-flex gap-1"><?= priorityBadge($complaint['priority']) ?> <?= statusBadge($complaint['status']) ?></div>
        </div>
        <p><?= nl2br(e($complaint['description'])) ?></p>
        <div class="grid-2" style="background:var(--surface-alt);padding:14px;border-radius:10px;font-size:0.86rem;gap:12px;">
          <div><strong class="d-block text-navy">Citizen</strong><?= e($complaint['citizen_name']) ?> (<?= e($complaint['citizen_phone'] ?: $complaint['citizen_email']) ?>)</div>
          <div><strong class="d-block text-navy">Category</strong><?= e($complaint['category_name']) ?></div>
          <div><strong class="d-block text-navy">Assigned Department</strong><?= e($complaint['department_name'] ?: 'Not yet assigned') ?></div>
          <div><strong class="d-block text-navy">Location</strong><?= e($complaint['location_address']) ?> <?= $complaint['ward_number'] ? '(' . e($complaint['ward_number']) . ')' : '' ?></div>
        </div>
        <?php if (!empty($complaint['resolution_summary'])): ?>
          <div class="alert alert-success mt-2 mb-0"><i class="fa-solid fa-circle-check"></i> <div><strong>Resolution:</strong> <?= e($complaint['resolution_summary']) ?></div></div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($tasks)): ?>
    <div class="panel-card">
      <div class="panel-header"><h3><i class="fa-solid fa-hard-hat"></i> Allocated Field Tasks</h3></div>
      <div class="table-responsive">
        <table class="data-table">
          <thead><tr><th>Task</th><th>Field Officer</th><th>Progress</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($tasks as $t): ?>
              <tr>
                <td><strong><?= e($t['task_title']) ?></strong><br><small class="text-muted">Due: <?= e(formatDate($t['due_date'])) ?></small></td>
                <td><?= e($t['field_officer_name']) ?></td>
                <td>
                  <div class="progress-bar-wrap"><div class="progress-bar-fill" style="width:<?= (int)$t['progress_percent'] ?>%"></div></div>
                  <small class="text-muted"><?= (int)$t['progress_percent'] ?>%</small>
                </td>
                <td><?= statusBadge($t['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <div class="panel-card">
      <div class="panel-header"><h3><i class="fa-solid fa-images"></i> Evidence Photographs</h3></div>
      <div class="panel-body">
        <?php if (empty($evidence)): ?>
          <p class="text-muted mb-0">No evidence photos attached yet.</p>
        <?php else: ?>
          <div class="evidence-grid">
            <?php foreach ($evidence as $ev): ?>
              <div class="evidence-card">
                <img src="<?= e(url($ev['file_path'])) ?>" class="evidence-lightbox" data-caption="<?= e(ucfirst($ev['evidence_type']) . ' – ' . ($ev['caption'] ?: '')) ?>" alt="Evidence">
                <div class="evidence-card-body">
                  <strong><?= e(ucfirst($ev['evidence_type'])) ?></strong> · <?= statusBadge($ev['review_status']) ?><br>
                  <small class="text-muted"><?= e($ev['caption'] ?: $ev['original_name']) ?></small>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($complaint['latitude'] && $complaint['longitude']): ?>
          <div id="adminCompMap" class="civic-map mt-3" style="height:240px;"></div>
          <script>
            document.addEventListener('DOMContentLoaded', () => {
              if (window.DSCSMaps) DSCSMaps.initViewer('adminCompMap', <?= json_encode($complaint['latitude']) ?>, <?= json_encode($complaint['longitude']) ?>, <?= json_encode($complaint['complaint_code']) ?>);
            });
          </script>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div>
    <div class="panel-card no-print">
      <div class="panel-header"><h3><i class="fa-solid fa-share-nodes"></i> Assign to Department</h3></div>
      <div class="panel-body">
        <form method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="assign_department">
          <div class="form-group">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-select" required>
              <option value="">-- Select Department --</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= (int)$complaint['department_id'] === (int)$d['id'] ? 'selected' : '' ?>>
                  <?= e($d['name']) ?> (<?= e($d['code']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-select">
              <?php foreach (['low','medium','high','critical'] as $pr): ?>
                <option value="<?= e($pr) ?>" <?= $complaint['priority'] === $pr ? 'selected' : '' ?>><?= e(ucfirst($pr)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Assignment Notes</label>
            <textarea name="notes" class="form-control" rows="2" placeholder="Instructions for the department officer..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-block"><i class="fa-solid fa-check"></i> Assign Department</button>
        </form>
      </div>
    </div>

    <?php if (!empty($allowedNextStatuses)): ?>
    <div class="panel-card no-print">
      <div class="panel-header"><h3><i class="fa-solid fa-arrows-rotate"></i> Update Status</h3></div>
      <div class="panel-body">
        <form method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="update_status">
          <div class="form-group">
            <label class="form-label">Next Status</label>
            <select name="new_status" class="form-select" required>
              <?php foreach ($allowedNextStatuses as $st): ?>
                <option value="<?= e($st) ?>"><?= e(statusLabel($st)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Remarks</label>
            <textarea name="remarks" class="form-control" rows="2" placeholder="Audit remark recorded in timeline..."></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Resolution Summary (if marking Resolved)</label>
            <textarea name="resolution_summary" class="form-control" rows="2"></textarea>
          </div>
          <button type="submit" class="btn btn-navy btn-block"><i class="fa-solid fa-floppy-disk"></i> Save Status Change</button>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <div class="panel-card">
      <div class="panel-header"><h3><i class="fa-solid fa-clock-rotate-left"></i> Audit History</h3></div>
      <div class="panel-body">
        <div class="timeline">
          <?php foreach ($history as $i => $h): $cls = ($i === count($history) - 1) ? 'current' : 'completed'; ?>
            <div class="timeline-item <?= e($cls) ?>">
              <div class="timeline-dot"><i class="fa-solid fa-check"></i></div>
              <div class="timeline-body">
                <div class="timeline-head">
                  <strong><?= e(statusLabel($h['new_status'])) ?></strong>
                  <span><?= e(formatDateTime($h['created_at'])) ?></span>
                </div>
                <p><?= e($h['remarks']) ?></p>
                <small class="text-muted"><?= e($h['full_name'] ?: 'System') ?> · <?= e(roleLabel((string)$h['changed_by_role'])) ?></small>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
