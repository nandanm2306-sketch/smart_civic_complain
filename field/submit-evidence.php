<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('field_officer');
$officerId  = (int)$dashUser['id'];
$pageTitle  = 'Submit Completion Evidence';
$activeMenu = 'submit';

$pdo = getDBConnection();

$tasksStmt = $pdo->prepare(
    "SELECT ft.id, ft.task_title, ft.complaint_id, c.complaint_code, ft.department_id
     FROM field_tasks ft
     INNER JOIN complaints c ON c.id = ft.complaint_id
     WHERE ft.field_officer_id = ? AND ft.status IN ('assigned','accepted','in_progress','returned')
     ORDER BY ft.id DESC"
);
$tasksStmt->execute([$officerId]);
$openTasks = $tasksStmt->fetchAll();

$selectedId = isset($_GET['task_id']) && ctype_digit($_GET['task_id']) ? (int)$_GET['task_id'] : (int)($openTasks[0]['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $taskId  = (int)($_POST['task_id'] ?? 0);
    $caption = trim((string)($_POST['completion_notes'] ?? ''));

    $chk = $pdo->prepare('SELECT ft.*, c.complaint_code FROM field_tasks ft INNER JOIN complaints c ON c.id = ft.complaint_id WHERE ft.id = ? AND ft.field_officer_id = ? LIMIT 1');
    $chk->execute([$taskId, $officerId]);
    $task = $chk->fetch();

    if (!$task) {
        setFlash('danger', 'Unauthorized submission attempt.');
        redirect('field/my-tasks.php');
    }

    if ($caption === '') {
        setFlash('danger', 'Please describe the completed work.');
        redirect('field/submit-evidence.php?task_id=' . $taskId);
    }

    if (empty($_FILES['completion_photo']) || $_FILES['completion_photo']['error'] === UPLOAD_ERR_NO_FILE) {
        setFlash('danger', 'Please upload a completion photograph as proof.');
        redirect('field/submit-evidence.php?task_id=' . $taskId);
    }

    $upload = handleImageUpload($_FILES['completion_photo'], 'completion-evidence');
    if (isset($upload['error'])) {
        setFlash('danger', $upload['error']);
        redirect('field/submit-evidence.php?task_id=' . $taskId);
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'INSERT INTO complaint_evidence (complaint_id, field_task_id, uploaded_by, evidence_type, file_name, original_name, file_path, mime_type, file_size, caption, review_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            (int)$task['complaint_id'], $taskId, $officerId, 'completion',
            $upload['file_name'], $upload['original_name'], $upload['file_path'],
            $upload['mime_type'], $upload['file_size'], $caption, 'pending'
        ]);

        $pdo->prepare("UPDATE field_tasks SET status = 'evidence_submitted', progress_percent = 100, completion_notes = ?, completed_at = NOW(), updated_at = NOW() WHERE id = ? AND field_officer_id = ?")
            ->execute([$caption, $taskId, $officerId]);

        $pdo->prepare(
            'INSERT INTO complaint_status_history (complaint_id, old_status, new_status, changed_by, changed_by_role, remarks)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            (int)$task['complaint_id'], 'in_progress', 'in_progress', $officerId, 'field_officer',
            'Completion evidence uploaded for review: ' . $caption
        ]);

        // Notify department officers
        $doStmt = $pdo->prepare("SELECT id FROM users WHERE role = 'department_officer' AND department_id = ? AND approval_status = 'approved' AND account_status = 'active'");
        $doStmt->execute([(int)$task['department_id']]);
        foreach ($doStmt->fetchAll(PDO::FETCH_COLUMN) as $doId) {
            createNotification(
                $pdo,
                (int)$doId,
                (int)$task['complaint_id'],
                'Completion Evidence Ready for Review',
                sprintf('Field officer %s uploaded completion proof for %s.', $dashUser['full_name'], $task['complaint_code']),
                'success'
            );
        }

        logActivity($pdo, $officerId, 'submit_completion_evidence', 'field_task', $taskId, 'Uploaded proof for ' . $task['complaint_code']);
        $pdo->commit();
        setFlash('success', 'Completion evidence submitted! Your Department Officer has been notified for final verification.');
        redirect('field/task-details.php?id=' . $taskId);
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('[DSCS EVIDENCE ERROR] ' . $e->getMessage());
        setFlash('danger', 'Could not save completion evidence. Please try again.');
        redirect('field/submit-evidence.php?task_id=' . $taskId);
    }
}

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card" style="max-width:740px;">
  <div class="panel-header"><h2><i class="fa-solid fa-cloud-arrow-up"></i> Submit Completion Evidence</h2></div>
  <div class="panel-body">
    <?php if (empty($openTasks)): ?>
      <div class="empty-state">
        <i class="fa-solid fa-circle-check text-success"></i>
        <h4>No Tasks Pending Proof</h4>
        <p class="mb-0">You have no open tasks awaiting completion evidence upload.</p>
      </div>
    <?php else: ?>
      <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <div class="form-group">
          <label class="form-label">Select Task *</label>
          <select name="task_id" class="form-select" required>
            <?php foreach ($openTasks as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= $selectedId === (int)$t['id'] ? 'selected' : '' ?>>
                <?= e($t['complaint_code']) ?> – <?= e($t['task_title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Completion Photograph * (JPG, PNG, WEBP · Max 5 MB)</label>
          <label class="upload-zone" for="compPhoto" style="display:block;">
            <i class="fa-solid fa-camera"></i>
            <div><strong>Tap to capture or choose completion photo</strong></div>
            <span class="form-hint">Upload clear after-repair evidence showing the resolved site.</span>
            <input type="file" id="compPhoto" name="completion_photo" accept="image/jpeg,image/png,image/webp" data-preview="compPreview" style="display:none;" required>
            <div class="upload-preview" id="compPreview" style="justify-content:center;"></div>
          </label>
        </div>

        <div class="form-group">
          <label class="form-label">Completion Description *</label>
          <textarea name="completion_notes" class="form-control" rows="4" placeholder="Describe the exact repair work completed, parts replaced, and site verification..." required></textarea>
        </div>

        <button type="submit" class="btn btn-success btn-lg btn-block">
          <i class="fa-solid fa-paper-plane"></i> Submit Evidence for Review
        </button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
