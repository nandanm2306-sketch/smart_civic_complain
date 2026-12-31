<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('department_officer');
$deptId     = (int)$dashUser['department_id'];
$pageTitle  = 'Allocate Field Task';
$activeMenu = 'allocate';
$useLeaflet = true;

$pdo = getDBConnection();

// Handle task allocation / resolution
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action      = (string)($_POST['action'] ?? '');
    $complaintId = (int)($_POST['complaint_id'] ?? 0);

    // Strictly verify complaint belongs to this department
    $chk = $pdo->prepare('SELECT * FROM complaints WHERE id = ? AND department_id = ? LIMIT 1');
    $chk->execute([$complaintId, $deptId]);
    $targetComp = $chk->fetch();

    if (!$targetComp) {
        setFlash('danger', 'Unauthorized: complaint does not belong to your department.');
        redirect('department/complaints.php');
    }

    if ($action === 'allocate_task') {
        $fieldOfficerId = (int)($_POST['field_officer_id'] ?? 0);
        $taskTitle      = trim((string)($_POST['task_title'] ?? ''));
        $instructions   = trim((string)($_POST['instructions'] ?? ''));
        $priority       = (string)($_POST['priority'] ?? $targetComp['priority']);
        $dueDate        = trim((string)($_POST['due_date'] ?? ''));

        // Verify field officer belongs to SAME department and is approved
        $foChk = $pdo->prepare(
            "SELECT id, full_name FROM users WHERE id = ? AND role = 'field_officer' AND department_id = ? AND approval_status = 'approved' AND account_status = 'active' LIMIT 1"
        );
        $foChk->execute([$fieldOfficerId, $deptId]);
        $fo = $foChk->fetch();

        if (!$fo || $taskTitle === '' || $instructions === '') {
            setFlash('danger', 'Select an authorized field officer from your department and enter task title & instructions.');
        } else {
            $assignStmt = $pdo->prepare("SELECT id FROM complaint_assignments WHERE complaint_id = ? AND department_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1");
            $assignStmt->execute([$complaintId, $deptId]);
            $assignId = $assignStmt->fetchColumn() ?: null;

            $ins = $pdo->prepare(
                'INSERT INTO field_tasks (complaint_id, assignment_id, department_id, field_officer_id, allocated_by, task_title, instructions, priority, due_date, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $complaintId,
                $assignId,
                $deptId,
                $fieldOfficerId,
                (int)$dashUser['id'],
                $taskTitle,
                $instructions,
                in_array($priority, ['low','medium','high','critical'], true) ? $priority : 'medium',
                $dueDate !== '' ? $dueDate : null,
                'assigned',
            ]);
            $taskId = (int)$pdo->lastInsertId();

            $pdo->prepare('UPDATE complaints SET priority = ?, updated_at = NOW() WHERE id = ?')
                ->execute([in_array($priority, ['low','medium','high','critical'], true) ? $priority : 'medium', $complaintId]);

            recordComplaintStatusChange(
                $pdo,
                $complaintId,
                $targetComp['status'] === 'in_progress' ? 'in_progress' : 'assigned',
                (int)$dashUser['id'],
                'department_officer',
                'Field task allocated to ' . $fo['full_name'] . ': ' . $taskTitle
            );

            createNotification(
                $pdo,
                $fieldOfficerId,
                $complaintId,
                'New Field Task Allocated',
                sprintf('Task "%s" assigned for complaint %s.', $taskTitle, $targetComp['complaint_code']),
                'info'
            );

            logActivity($pdo, (int)$dashUser['id'], 'allocate_task', 'field_task', $taskId, 'Allocated to ' . $fo['full_name']);
            setFlash('success', "Task allocated to {$fo['full_name']} successfully.");
        }
        redirect('department/allocate-task.php?complaint_id=' . $complaintId);
    }

    if ($action === 'mark_resolved') {
        $summary = trim((string)($_POST['resolution_summary'] ?? ''));
        if ($summary === '') {
            setFlash('danger', 'Please provide a resolution summary.');
        } elseif (!canTransitionComplaintStatus((string)$targetComp['status'], 'resolved', 'department_officer')) {
            setFlash('danger', 'Cannot mark resolved from current status.');
        } else {
            recordComplaintStatusChange($pdo, $complaintId, 'resolved', (int)$dashUser['id'], 'department_officer', 'Resolution verified by Department Officer. ' . $summary, $summary);
            $pdo->prepare("UPDATE field_tasks SET status = 'completed', progress_percent = 100, completed_at = COALESCE(completed_at, NOW()) WHERE complaint_id = ? AND department_id = ?")->execute([$complaintId, $deptId]);
            $pdo->prepare("UPDATE complaint_assignments SET status = 'completed' WHERE complaint_id = ? AND department_id = ? AND status = 'active'")->execute([$complaintId, $deptId]);
            logActivity($pdo, (int)$dashUser['id'], 'resolve_complaint', 'complaint', $complaintId, 'Marked resolved by department officer.');
            setFlash('success', 'Complaint marked as Resolved and citizen notified.');
        }
        redirect('department/allocate-task.php?complaint_id=' . $complaintId);
    }
}

$deptComplaintsStmt = $pdo->prepare('SELECT id, complaint_code, title, status, priority FROM complaints WHERE department_id = ? ORDER BY created_at DESC');
$deptComplaintsStmt->execute([$deptId]);
$deptComplaints = $deptComplaintsStmt->fetchAll();

$selectedId = isset($_GET['complaint_id']) && ctype_digit($_GET['complaint_id']) ? (int)$_GET['complaint_id'] : (int)($deptComplaints[0]['id'] ?? 0);
$complaint  = null;
$tasks      = [];
$evidence   = [];

if ($selectedId > 0) {
    $cStmt = $pdo->prepare(
        'SELECT c.*, cat.name AS category_name, u.full_name AS citizen_name, u.phone AS citizen_phone
         FROM complaints c
         INNER JOIN complaint_categories cat ON cat.id = c.category_id
         INNER JOIN citizens ct ON ct.id = c.citizen_id
         INNER JOIN users u ON u.id = ct.user_id
         WHERE c.id = ? AND c.department_id = ? LIMIT 1'
    );
    $cStmt->execute([$selectedId, $deptId]);
    $complaint = $cStmt->fetch() ?: null;

    if ($complaint) {
        $tStmt = $pdo->prepare(
            'SELECT ft.*, u.full_name AS officer_name FROM field_tasks ft
             INNER JOIN users u ON u.id = ft.field_officer_id
             WHERE ft.complaint_id = ? ORDER BY ft.created_at DESC'
        );
        $tStmt->execute([$selectedId]);
        $tasks = $tStmt->fetchAll();

        $eStmt = $pdo->prepare('SELECT * FROM complaint_evidence WHERE complaint_id = ? ORDER BY created_at DESC');
        $eStmt->execute([$selectedId]);
        $evidence = $eStmt->fetchAll();
    }
}

$fieldOfficersStmt = $pdo->prepare(
    "SELECT id, full_name, employee_id, designation FROM users
     WHERE role = 'field_officer' AND department_id = ? AND approval_status = 'approved' AND account_status = 'active'
     ORDER BY full_name ASC"
);
$fieldOfficersStmt->execute([$deptId]);
$fieldOfficers = $fieldOfficersStmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card mb-2">
  <div class="panel-body" style="padding:14px 20px;">
    <form method="GET" class="d-flex gap-2 align-center flex-wrap">
      <label class="form-label mb-0"><strong>Select Complaint:</strong></label>
      <select name="complaint_id" class="form-select" style="flex:1;min-width:240px;" onchange="this.form.submit()">
        <?php foreach ($deptComplaints as $dc): ?>
          <option value="<?= (int)$dc['id'] ?>" <?= $selectedId === (int)$dc['id'] ? 'selected' : '' ?>>
            <?= e($dc['complaint_code']) ?> – <?= e($dc['title']) ?> [<?= e(statusLabel($dc['status'])) ?>]
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
</div>

<?php if (!$complaint): ?>
  <div class="panel-card"><div class="empty-state"><i class="fa-solid fa-inbox"></i><h4>No Complaint Selected</h4><p>No complaints are assigned to your department yet.</p></div></div>
<?php else: ?>
<div class="grid-2" style="grid-template-columns:1.35fr 1fr;align-items:start;">
  <div>
    <div class="panel-card">
      <div class="panel-header">
        <div><span class="code-chip"><?= e($complaint['complaint_code']) ?></span> <strong class="ml-1"><?= e($complaint['title']) ?></strong></div>
        <div class="d-flex gap-1"><?= priorityBadge($complaint['priority']) ?> <?= statusBadge($complaint['status']) ?></div>
      </div>
      <div class="panel-body">
        <p><?= nl2br(e($complaint['description'])) ?></p>
        <div class="grid-2" style="background:var(--surface-alt);padding:12px 14px;border-radius:10px;font-size:0.85rem;gap:10px;">
          <div><strong>Citizen:</strong> <?= e($complaint['citizen_name']) ?> (<?= e($complaint['citizen_phone'] ?: '—') ?>)</div>
          <div><strong>Category:</strong> <?= e($complaint['category_name']) ?></div>
          <div><strong>Address:</strong> <?= e($complaint['location_address']) ?></div>
          <div><strong>Ward / Landmark:</strong> <?= e(($complaint['ward_number'] ?: '—') . ' / ' . ($complaint['landmark'] ?: '—')) ?></div>
        </div>

        <?php if ($complaint['latitude'] && $complaint['longitude']): ?>
          <div id="deptMap" class="civic-map mt-2" style="height:230px;"></div>
          <script>
            document.addEventListener('DOMContentLoaded', () => {
              if (window.DSCSMaps) DSCSMaps.initViewer('deptMap', <?= json_encode($complaint['latitude']) ?>, <?= json_encode($complaint['longitude']) ?>, <?= json_encode($complaint['complaint_code']) ?>);
            });
          </script>
        <?php endif; ?>
      </div>
    </div>

    <div class="panel-card">
      <div class="panel-header"><h3><i class="fa-solid fa-images"></i> Complaint &amp; Completion Evidence</h3></div>
      <div class="panel-body">
        <?php if (empty($evidence)): ?>
          <p class="text-muted mb-0">No photographs uploaded yet.</p>
        <?php else: ?>
          <div class="evidence-grid">
            <?php foreach ($evidence as $ev): ?>
              <div class="evidence-card">
                <img src="<?= e(url($ev['file_path'])) ?>" class="evidence-lightbox" data-caption="<?= e(ucfirst($ev['evidence_type'])) ?>" alt="Evidence">
                <div class="evidence-card-body">
                  <strong><?= e(ucfirst($ev['evidence_type'])) ?></strong> · <?= statusBadge($ev['review_status']) ?><br>
                  <small class="text-muted"><?= e($ev['caption'] ?: $ev['original_name']) ?></small>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="panel-card">
      <div class="panel-header"><h3><i class="fa-solid fa-list-check"></i> Allocated Field Tasks</h3></div>
      <div class="table-responsive">
        <table class="data-table">
          <thead><tr><th>Task &amp; Officer</th><th>Progress</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($tasks)): ?>
              <tr><td colspan="3" class="text-center text-muted" style="padding:20px;">No field tasks allocated yet.</td></tr>
            <?php else: ?>
              <?php foreach ($tasks as $t): ?>
                <tr>
                  <td>
                    <strong><?= e($t['task_title']) ?></strong><br>
                    <small class="text-muted"><?= e($t['officer_name']) ?> · Due <?= e(formatDate($t['due_date'])) ?></small>
                    <?php if ($t['completion_notes']): ?><div style="font-size:0.8rem;margin-top:4px;"><?= e($t['completion_notes']) ?></div><?php endif; ?>
                  </td>
                  <td>
                    <div class="progress-bar-wrap"><div class="progress-bar-fill" style="width:<?= (int)$t['progress_percent'] ?>%"></div></div>
                    <small class="text-muted"><?= (int)$t['progress_percent'] ?>%</small>
                  </td>
                  <td><?= statusBadge($t['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div>
    <?php if (!in_array($complaint['status'], ['resolved', 'closed', 'rejected'], true)): ?>
    <div class="panel-card">
      <div class="panel-header"><h3><i class="fa-solid fa-user-plus"></i> Allocate New Field Task</h3></div>
      <div class="panel-body">
        <form method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="allocate_task">
          <input type="hidden" name="complaint_id" value="<?= (int)$complaint['id'] ?>">
          <div class="form-group">
            <label class="form-label">Select Field Officer *</label>
            <select name="field_officer_id" class="form-select" required>
              <option value="">-- Choose Authorized Officer --</option>
              <?php foreach ($fieldOfficers as $fo): ?>
                <option value="<?= (int)$fo['id'] ?>"><?= e($fo['full_name']) ?> (<?= e($fo['employee_id'] ?: $fo['designation']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Task Title *</label>
            <input type="text" name="task_title" class="form-control" placeholder="e.g. Inspect & Repair Site" required>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Priority</label>
              <select name="priority" class="form-select">
                <?php foreach (['low','medium','high','critical'] as $pr): ?>
                  <option value="<?= e($pr) ?>" <?= $complaint['priority'] === $pr ? 'selected' : '' ?>><?= e(ucfirst($pr)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Target Due Date</label>
              <input type="date" name="due_date" class="form-control" min="<?= date('Y-m-d') ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Field Instructions *</label>
            <textarea name="instructions" class="form-control" rows="3" placeholder="Specify exact action steps, materials, and safety instructions..." required></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-block"><i class="fa-solid fa-paper-plane"></i> Allocate Task</button>
        </form>
      </div>
    </div>

    <div class="panel-card">
      <div class="panel-header"><h3><i class="fa-solid fa-circle-check"></i> Mark Complaint Resolved</h3></div>
      <div class="panel-body">
        <form method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="mark_resolved">
          <input type="hidden" name="complaint_id" value="<?= (int)$complaint['id'] ?>">
          <div class="form-group">
            <label class="form-label">Resolution Summary *</label>
            <textarea name="resolution_summary" class="form-control" rows="3" placeholder="Summarize verified work completed for citizen review..." required></textarea>
          </div>
          <button type="submit" class="btn btn-success btn-block" data-confirm="Confirm completion proof is verified and mark this complaint as Resolved?">
            <i class="fa-solid fa-check-double"></i> Verify &amp; Mark Resolved
          </button>
        </form>
      </div>
    </div>
    <?php else: ?>
      <div class="panel-card">
        <div class="panel-body">
          <div class="alert alert-success mb-0">
            <i class="fa-solid fa-circle-check"></i>
            <div>This complaint is <strong><?= e(statusLabel($complaint['status'])) ?></strong>.<br><?= e($complaint['resolution_summary']) ?></div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
