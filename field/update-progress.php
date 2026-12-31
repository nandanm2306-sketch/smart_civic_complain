<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('field_officer');
$officerId  = (int)$dashUser['id'];
$pageTitle  = 'Update Task Progress';
$activeMenu = 'progress';

$pdo = getDBConnection();

$tasksStmt = $pdo->prepare(
    "SELECT ft.id, ft.task_title, ft.progress_percent, ft.status, ft.complaint_id, c.complaint_code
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
    $taskId   = (int)($_POST['task_id'] ?? 0);
    $progress = max(0, min(100, (int)($_POST['progress_percent'] ?? 0)));
    $remarks  = trim((string)($_POST['remarks'] ?? ''));

    // Ownership verification
    $chk = $pdo->prepare('SELECT ft.*, c.complaint_code FROM field_tasks ft INNER JOIN complaints c ON c.id = ft.complaint_id WHERE ft.id = ? AND ft.field_officer_id = ? LIMIT 1');
    $chk->execute([$taskId, $officerId]);
    $task = $chk->fetch();

    if (!$task) {
        setFlash('danger', 'Unauthorized task update blocked.');
        redirect('field/my-tasks.php');
    }

    if ($remarks === '') {
        setFlash('danger', 'Please enter a brief work progress update.');
        redirect('field/update-progress.php?task_id=' . $taskId);
    }

    $upload = ['empty' => true];
    if (!empty($_FILES['progress_photo']) && $_FILES['progress_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = handleImageUpload($_FILES['progress_photo'], 'completion-evidence');
        if (isset($upload['error'])) {
            setFlash('danger', $upload['error']);
            redirect('field/update-progress.php?task_id=' . $taskId);
        }
    }

    $pdo->prepare(
        "UPDATE field_tasks SET status = 'in_progress', progress_percent = ?, started_at = COALESCE(started_at, NOW()), completion_notes = ?, updated_at = NOW() WHERE id = ? AND field_officer_id = ?"
    )->execute([$progress, $remarks, $taskId, $officerId]);

    recordComplaintStatusChange(
        $pdo,
        (int)$task['complaint_id'],
        'in_progress',
        $officerId,
        'field_officer',
        sprintf('Progress %d%%: %s', $progress, $remarks)
    );

    if (!empty($upload['success'])) {
        $pdo->prepare(
            'INSERT INTO complaint_evidence (complaint_id, field_task_id, uploaded_by, evidence_type, file_name, original_name, file_path, mime_type, file_size, caption, review_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            (int)$task['complaint_id'], $taskId, $officerId, 'progress',
            $upload['file_name'], $upload['original_name'], $upload['file_path'],
            $upload['mime_type'], $upload['file_size'], $remarks, 'approved'
        ]);
    }

    logActivity($pdo, $officerId, 'update_progress', 'field_task', $taskId, "Updated progress to {$progress}%");
    setFlash('success', "Task progress updated to {$progress}%.");
    redirect('field/task-details.php?id=' . $taskId);
}

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card" style="max-width:740px;">
  <div class="panel-header"><h2><i class="fa-solid fa-bars-progress"></i> Log Field Work Progress</h2></div>
  <div class="panel-body">
    <?php if (empty($openTasks)): ?>
      <div class="empty-state">
        <i class="fa-solid fa-circle-check text-success"></i>
        <h4>No Active Tasks</h4>
        <p class="mb-0">All your assigned field tasks are either submitted for review or completed.</p>
      </div>
    <?php else: ?>
      <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <div class="form-group">
          <label class="form-label">Select Assigned Task *</label>
          <select name="task_id" class="form-select" required>
            <?php foreach ($openTasks as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= $selectedId === (int)$t['id'] ? 'selected' : '' ?>>
                <?= e($t['complaint_code']) ?> – <?= e($t['task_title']) ?> (<?= (int)$t['progress_percent'] ?>%)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Completion Percentage: <strong id="pctLabel">50%</strong></label>
          <input type="range" name="progress_percent" id="pctSlider" min="10" max="95" step="5" value="50" style="width:100%;" oninput="document.getElementById('pctLabel').textContent = this.value + '%';">
        </div>

        <div class="form-group">
          <label class="form-label">Work Progress Update / Remarks *</label>
          <textarea name="remarks" class="form-control" rows="4" placeholder="Describe work completed so far, materials used, or next step..." required></textarea>
        </div>

        <div class="form-group">
          <label class="form-label">Optional Progress Photograph (JPG, PNG, WEBP · Max 5 MB)</label>
          <input type="file" name="progress_photo" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview="progPreview">
          <div class="upload-preview" id="progPreview"></div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg"><i class="fa-solid fa-floppy-disk"></i> Save Progress Update</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
