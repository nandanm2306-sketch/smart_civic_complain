<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('field_officer');
$officerId  = (int)$dashUser['id'];
$taskId     = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
$useLeaflet = true;

$pdo = getDBConnection();

// Strictly enforce ownership: field officer can ONLY access their own tasks
$stmt = $pdo->prepare(
    'SELECT ft.*, c.complaint_code, c.title AS complaint_title, c.description AS complaint_desc,
            c.location_address, c.ward_number, c.landmark, c.latitude, c.longitude, c.status AS complaint_status,
            cat.name AS category_name, u.full_name AS allocated_by_name
     FROM field_tasks ft
     INNER JOIN complaints c ON c.id = ft.complaint_id
     INNER JOIN complaint_categories cat ON cat.id = c.category_id
     INNER JOIN users u ON u.id = ft.allocated_by
     WHERE ft.id = ? AND ft.field_officer_id = ?
     LIMIT 1'
);
$stmt->execute([$taskId, $officerId]);
$task = $stmt->fetch();

if (!$task) {
    setFlash('danger', 'Task not found or access denied.');
    redirect('field/my-tasks.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'accept_task') {
    requireValidCsrf();
    if ($task['status'] === 'assigned' || $task['status'] === 'returned') {
        $pdo->prepare("UPDATE field_tasks SET status = 'accepted', accepted_at = NOW(), progress_percent = GREATEST(progress_percent, 10) WHERE id = ? AND field_officer_id = ?")
            ->execute([$taskId, $officerId]);
        logActivity($pdo, $officerId, 'accept_task', 'field_task', $taskId, 'Accepted task for ' . $task['complaint_code']);
        setFlash('success', 'Task accepted! You can now update progress and upload completion proof.');
    }
    redirect('field/task-details.php?id=' . $taskId);
}

$pageTitle  = 'Task – ' . $task['complaint_code'];
$activeMenu = 'tasks';

$evStmt = $pdo->prepare('SELECT * FROM complaint_evidence WHERE complaint_id = ? ORDER BY created_at DESC');
$evStmt->execute([(int)$task['complaint_id']]);
$evidence = $evStmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="d-flex justify-between align-center flex-wrap gap-2 mb-2">
  <a href="<?= e(url('field/my-tasks.php')) ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to My Tasks</a>
  <div class="d-flex gap-1 flex-wrap">
    <?php if (in_array($task['status'], ['assigned', 'returned'], true)): ?>
      <form method="POST" style="display:inline;">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="accept_task">
        <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-check"></i> Accept Task</button>
      </form>
    <?php endif; ?>
    <?php if ($task['status'] !== 'completed'): ?>
      <a href="<?= e(url('field/update-progress.php?task_id=' . (int)$task['id'])) ?>" class="btn btn-navy btn-sm"><i class="fa-solid fa-bars-progress"></i> Update Progress</a>
      <a href="<?= e(url('field/submit-evidence.php?task_id=' . (int)$task['id'])) ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-cloud-arrow-up"></i> Submit Completion Proof</a>
    <?php endif; ?>
  </div>
</div>

<div class="grid-2" style="align-items:start;">
  <div class="panel-card">
    <div class="panel-header">
      <div><span class="code-chip"><?= e($task['complaint_code']) ?></span></div>
      <div class="d-flex gap-1"><?= priorityBadge($task['priority']) ?> <?= statusBadge($task['status']) ?></div>
    </div>
    <div class="panel-body">
      <h2 style="font-size:1.25rem;"><?= e($task['task_title']) ?></h2>
      <p><?= nl2br(e($task['instructions'])) ?></p>

      <div class="alert alert-info">
        <i class="fa-solid fa-clipboard"></i>
        <div>
          <strong>Citizen Complaint:</strong> <?= e($task['complaint_title']) ?><br>
          <span><?= e($task['complaint_desc']) ?></span>
        </div>
      </div>

      <div class="grid-2" style="background:var(--surface-alt);padding:14px;border-radius:10px;font-size:0.85rem;gap:10px;">
        <div><strong>Category:</strong> <?= e($task['category_name']) ?></div>
        <div><strong>Allocated By:</strong> <?= e($task['allocated_by_name']) ?></div>
        <div><strong>Location:</strong> <?= e($task['location_address']) ?></div>
        <div><strong>Due Date:</strong> <?= e(formatDate($task['due_date'])) ?></div>
      </div>

      <div class="mt-3">
        <div class="d-flex justify-between mb-1" style="font-size:0.85rem;">
          <strong>Work Progress</strong>
          <strong><?= (int)$task['progress_percent'] ?>%</strong>
        </div>
        <div class="progress-bar-wrap" style="height:12px;"><div class="progress-bar-fill" style="width:<?= (int)$task['progress_percent'] ?>%"></div></div>
      </div>

      <?php if ($task['completion_notes']): ?>
        <div class="alert alert-success mt-2 mb-0">
          <i class="fa-solid fa-note-sticky"></i>
          <div><strong>Latest Field Notes:</strong> <?= e($task['completion_notes']) ?></div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div>
    <div class="panel-card">
      <div class="panel-header"><h3><i class="fa-solid fa-images"></i> Site &amp; Evidence Photos</h3></div>
      <div class="panel-body">
        <?php if (empty($evidence)): ?>
          <p class="text-muted mb-0">No photos attached yet.</p>
        <?php else: ?>
          <div class="evidence-grid">
            <?php foreach ($evidence as $ev): ?>
              <div class="evidence-card">
                <img src="<?= e(url($ev['file_path'])) ?>" class="evidence-lightbox" data-caption="<?= e(ucfirst($ev['evidence_type'])) ?>" alt="Photo">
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

    <?php if ($task['latitude'] && $task['longitude']): ?>
    <div class="panel-card">
      <div class="panel-header"><h3><i class="fa-solid fa-map-location-dot"></i> Site Location Map</h3></div>
      <div class="panel-body">
        <div id="fieldMap" class="civic-map" style="height:240px;"></div>
        <a href="https://www.google.com/maps?q=<?= e($task['latitude']) ?>,<?= e($task['longitude']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm btn-block mt-2">
          <i class="fa-solid fa-diamond-turn-right"></i> Open in Google Maps
        </a>
        <script>
          document.addEventListener('DOMContentLoaded', () => {
            if (window.DSCSMaps) DSCSMaps.initViewer('fieldMap', <?= json_encode($task['latitude']) ?>, <?= json_encode($task['longitude']) ?>, <?= json_encode($task['complaint_code']) ?>);
          });
        </script>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
