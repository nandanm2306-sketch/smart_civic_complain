<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('department_officer');
$deptId     = (int)$dashUser['department_id'];
$pageTitle  = 'Evidence Review';
$activeMenu = 'evidence';

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $evidenceId = (int)($_POST['evidence_id'] ?? 0);
    $decision   = (string)($_POST['decision'] ?? '');
    $notes      = trim((string)($_POST['review_notes'] ?? ''));

    // Verify ownership by department
    $chk = $pdo->prepare(
        'SELECT ev.*, c.id AS comp_id, c.complaint_code, c.status AS comp_status
         FROM complaint_evidence ev
         INNER JOIN complaints c ON c.id = ev.complaint_id
         WHERE ev.id = ? AND c.department_id = ? LIMIT 1'
    );
    $chk->execute([$evidenceId, $deptId]);
    $ev = $chk->fetch();

    if ($ev && in_array($decision, ['approved', 'rejected'], true)) {
        $pdo->prepare('UPDATE complaint_evidence SET review_status = ?, reviewed_by = ?, review_notes = ?, reviewed_at = NOW() WHERE id = ?')
            ->execute([$decision, (int)$dashUser['id'], $notes ?: null, $evidenceId]);

        if ($ev['evidence_type'] === 'completion') {
            if ($decision === 'approved') {
                if ($ev['field_task_id']) {
                    $pdo->prepare("UPDATE field_tasks SET status = 'completed', progress_percent = 100, completed_at = COALESCE(completed_at, NOW()) WHERE id = ?")->execute([$ev['field_task_id']]);
                }
                if (canTransitionComplaintStatus((string)$ev['comp_status'], 'resolved', 'department_officer')) {
                    recordComplaintStatusChange($pdo, (int)$ev['comp_id'], 'resolved', (int)$dashUser['id'], 'department_officer', 'Completion evidence verified & approved.', $notes ?: 'Completion work verified with photographic evidence.');
                }
                setFlash('success', 'Completion evidence approved and complaint marked Resolved.');
            } else {
                if ($ev['field_task_id']) {
                    $pdo->prepare("UPDATE field_tasks SET status = 'returned' WHERE id = ?")->execute([$ev['field_task_id']]);
                }
                createNotification($pdo, (int)$ev['uploaded_by'], (int)$ev['comp_id'], 'Evidence Returned for Rework', sprintf('Completion proof for %s was rejected: %s', $ev['complaint_code'], $notes ?: 'Please re-upload clearer proof.'), 'warning');
                setFlash('warning', 'Evidence rejected and field task returned for rework.');
            }
        } else {
            setFlash('success', 'Evidence review status updated.');
        }
    }
    redirect('department/evidence.php');
}

$stmt = $pdo->prepare(
    'SELECT ev.*, c.complaint_code, c.title, u.full_name AS uploader_name
     FROM complaint_evidence ev
     INNER JOIN complaints c ON c.id = ev.complaint_id
     INNER JOIN users u ON u.id = ev.uploaded_by
     WHERE c.department_id = ?
     ORDER BY FIELD(ev.review_status, "pending", "approved", "rejected"), ev.created_at DESC'
);
$stmt->execute([$deptId]);
$evidence = $stmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card">
  <div class="panel-header"><h2><i class="fa-solid fa-camera-retro"></i> Department Evidence Review (<?= count($evidence) ?>)</h2></div>
  <div class="panel-body">
    <?php if (empty($evidence)): ?>
      <div class="empty-state">
        <i class="fa-regular fa-images"></i>
        <h4>No Evidence Uploaded Yet</h4>
        <p class="mb-0">Complaint and completion photos for your department will appear here for inspection.</p>
      </div>
    <?php else: ?>
      <div class="grid-2">
        <?php foreach ($evidence as $ev): ?>
          <div class="card" style="padding:16px;">
            <div class="d-flex gap-2" style="align-items:flex-start;">
              <img src="<?= e(url($ev['file_path'])) ?>" class="evidence-lightbox"
                   data-caption="<?= e($ev['complaint_code'] . ' – ' . ucfirst($ev['evidence_type'])) ?>"
                   style="width:128px;height:105px;object-fit:cover;border-radius:10px;cursor:pointer;flex-shrink:0;" alt="Evidence">
              <div style="flex:1;min-width:0;">
                <div class="d-flex justify-between align-center flex-wrap gap-1 mb-1">
                  <span class="code-chip"><?= e($ev['complaint_code']) ?></span>
                  <?= statusBadge($ev['review_status']) ?>
                </div>
                <strong style="font-size:0.9rem;"><?= e(ucfirst($ev['evidence_type'])) ?> Evidence</strong>
                <div style="font-size:0.82rem;color:var(--text-secondary);"><?= e($ev['caption'] ?: $ev['original_name']) ?></div>
                <small class="text-muted">By <?= e($ev['uploader_name']) ?> · <?= e(formatDateTime($ev['created_at'])) ?></small>
              </div>
            </div>

            <?php if ($ev['review_status'] === 'pending' && $ev['evidence_type'] === 'completion'): ?>
              <form method="POST" class="mt-2" style="border-top:1px solid var(--border);padding-top:12px;">
                <?= csrfField() ?>
                <input type="hidden" name="evidence_id" value="<?= (int)$ev['id'] ?>">
                <input type="text" name="review_notes" class="form-control mb-1" placeholder="Verification notes / rework reason...">
                <div class="d-flex gap-1">
                  <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm">Approve &amp; Resolve</button>
                  <button type="submit" name="decision" value="rejected" class="btn btn-danger btn-sm">Return for Rework</button>
                </div>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
