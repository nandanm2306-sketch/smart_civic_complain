<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('citizen');
$citizenId  = (int)$dashUser['citizen_id'];
$pageTitle  = 'Feedback';
$activeMenu = 'feedback';

$pdo = getDBConnection();

$awaitingStmt = $pdo->prepare(
    "SELECT c.id, c.complaint_code, c.title, c.resolved_at, c.status, d.name AS department_name
     FROM complaints c
     LEFT JOIN departments d ON d.id = c.department_id
     LEFT JOIN feedback f ON f.complaint_id = c.id
     WHERE c.citizen_id = ? AND c.status IN ('resolved','closed') AND f.id IS NULL
     ORDER BY c.updated_at DESC"
);
$awaitingStmt->execute([$citizenId]);
$awaiting = $awaitingStmt->fetchAll();

$givenStmt = $pdo->prepare(
    'SELECT f.*, c.complaint_code, c.title
     FROM feedback f
     INNER JOIN complaints c ON c.id = f.complaint_id
     WHERE f.citizen_id = ?
     ORDER BY f.created_at DESC'
);
$givenStmt->execute([$citizenId]);
$given = $givenStmt->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card">
  <div class="panel-header"><h3><i class="fa-regular fa-star"></i> Complaints Awaiting Your Feedback</h3></div>
  <div class="panel-body">
    <?php if (empty($awaiting)): ?>
      <div class="empty-state" style="padding:26px;">
        <i class="fa-solid fa-circle-check text-success"></i>
        <h4>You're All Caught Up!</h4>
        <p class="mb-0">No resolved complaints are currently waiting for your rating.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr><th>Complaint ID</th><th>Title</th><th>Department</th><th>Status</th><th class="text-right">Action</th></tr>
          </thead>
          <tbody>
            <?php foreach ($awaiting as $a): ?>
              <tr>
                <td><span class="code-chip"><?= e($a['complaint_code']) ?></span></td>
                <td><?= e($a['title']) ?></td>
                <td><?= e($a['department_name'] ?: '—') ?></td>
                <td><?= statusBadge($a['status']) ?></td>
                <td class="text-right">
                  <a href="<?= e(url('citizen/complaint-details.php?id=' . (int)$a['id'] . '#feedback')) ?>" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-star"></i> Give Feedback
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="panel-card">
  <div class="panel-header"><h3><i class="fa-solid fa-comments"></i> My Submitted Feedback</h3></div>
  <div class="panel-body">
    <?php if (empty($given)): ?>
      <p class="text-muted mb-0">You have not submitted any feedback yet.</p>
    <?php else: ?>
      <div class="grid-2">
        <?php foreach ($given as $g): ?>
          <div class="card">
            <div class="d-flex justify-between align-center mb-1">
              <span class="code-chip"><?= e($g['complaint_code']) ?></span>
              <span style="color:#F59E0B;font-weight:700;">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                  <i class="fa-<?= $s <= (int)$g['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                <?php endfor; ?>
              </span>
            </div>
            <h4 style="font-size:0.98rem;"><?= e($g['title']) ?></h4>
            <p style="font-size:0.87rem;"><?= e($g['comments'] ?: 'No comment provided.') ?></p>
            <small class="text-muted">Submitted <?= e(formatDateTime($g['created_at'])) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
