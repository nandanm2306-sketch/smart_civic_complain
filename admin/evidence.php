<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('admin');
$pageTitle  = 'Evidence Management';
$activeMenu = 'evidence';

$pdo  = getDBConnection();
$type = (string)($_GET['type'] ?? '');

$where = ['1 = 1'];
$params = [];
if (in_array($type, ['complaint', 'progress', 'completion'], true)) {
    $where[] = 'ev.evidence_type = ?';
    $params[] = $type;
}

$stmt = $pdo->prepare(
    'SELECT ev.*, c.complaint_code, c.title AS complaint_title, u.full_name AS uploader_name, u.role AS uploader_role
     FROM complaint_evidence ev
     INNER JOIN complaints c ON c.id = ev.complaint_id
     INNER JOIN users u ON u.id = ev.uploaded_by
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY ev.created_at DESC'
);
$stmt->execute($params);
$evidenceItems = $stmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card">
  <div class="panel-header">
    <h2><i class="fa-solid fa-images"></i> Uploaded Evidence Repository (<?= count($evidenceItems) ?>)</h2>
    <div class="d-flex gap-1 flex-wrap">
      <a href="?" class="btn <?= $type === '' ? 'btn-navy' : 'btn-outline' ?> btn-sm">All</a>
      <a href="?type=complaint" class="btn <?= $type === 'complaint' ? 'btn-navy' : 'btn-outline' ?> btn-sm">Complaint Photos</a>
      <a href="?type=progress" class="btn <?= $type === 'progress' ? 'btn-navy' : 'btn-outline' ?> btn-sm">Progress Photos</a>
      <a href="?type=completion" class="btn <?= $type === 'completion' ? 'btn-navy' : 'btn-outline' ?> btn-sm">Completion Proof</a>
    </div>
  </div>
  <div class="panel-body">
    <?php if (empty($evidenceItems)): ?>
      <div class="empty-state">
        <i class="fa-regular fa-images"></i>
        <h4>No Evidence Photographs Yet</h4>
        <p class="mb-0">Photographs uploaded by citizens and field officers will appear here automatically.</p>
      </div>
    <?php else: ?>
      <div class="evidence-grid">
        <?php foreach ($evidenceItems as $ev): ?>
          <div class="evidence-card">
            <img src="<?= e(url($ev['file_path'])) ?>" class="evidence-lightbox" data-caption="<?= e($ev['complaint_code'] . ' – ' . ($ev['caption'] ?: ucfirst($ev['evidence_type']))) ?>" alt="Evidence">
            <div class="evidence-card-body">
              <div class="d-flex justify-between align-center mb-1">
                <a href="<?= e(url('admin/complaint-details.php?id=' . (int)$ev['complaint_id'])) ?>" class="code-chip"><?= e($ev['complaint_code']) ?></a>
                <?= statusBadge($ev['review_status']) ?>
              </div>
              <div><strong><?= e(ucfirst($ev['evidence_type'])) ?>:</strong> <?= e($ev['caption'] ?: $ev['original_name']) ?></div>
              <small class="text-muted d-block mt-1">By <?= e($ev['uploader_name']) ?> · <?= e(formatDate($ev['created_at'])) ?></small>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
