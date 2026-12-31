<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('citizen');
$citizenId  = (int)$dashUser['citizen_id'];
$id         = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
$useLeaflet = true;

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT c.*, cat.name AS category_name, cat.icon AS category_icon, d.name AS department_name
     FROM complaints c
     INNER JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments d ON d.id = c.department_id
     WHERE c.id = ? AND c.citizen_id = ?
     LIMIT 1'
);
$stmt->execute([$id, $citizenId]);
$complaint = $stmt->fetch();

if (!$complaint) {
    setFlash('danger', 'Complaint record not found or access denied.');
    redirect('citizen/my-complaints.php');
}

// Handle Feedback Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_feedback') {
    requireValidCsrf();
    if (!in_array($complaint['status'], ['resolved', 'closed'], true)) {
        setFlash('warning', 'Feedback can only be submitted after the complaint is resolved.');
        redirect('citizen/complaint-details.php?id=' . $id);
    }

    $rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $speed   = max(1, min(5, (int)($_POST['service_speed'] ?? $rating)));
    $quality = max(1, min(5, (int)($_POST['work_quality'] ?? $rating)));
    $comment = trim((string)($_POST['comments'] ?? ''));

    $fbUpsert = $pdo->prepare(
        'INSERT INTO feedback (complaint_id, citizen_id, rating, service_speed, work_quality, comments)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE rating = VALUES(rating), service_speed = VALUES(service_speed), work_quality = VALUES(work_quality), comments = VALUES(comments), updated_at = NOW()'
    );
    $fbUpsert->execute([$id, $citizenId, $rating, $speed, $quality, $comment]);
    logActivity($pdo, (int)$dashUser['id'], 'submit_feedback', 'complaint', $id, 'Rated complaint ' . $rating . '/5');
    setFlash('success', 'Thank you! Your feedback has been recorded.');
    redirect('citizen/complaint-details.php?id=' . $id);
}

$pageTitle  = $complaint['complaint_code'];
$activeMenu = 'complaints';

$hStmt = $pdo->prepare(
    'SELECT h.*, u.full_name FROM complaint_status_history h
     LEFT JOIN users u ON u.id = h.changed_by
     WHERE h.complaint_id = ? ORDER BY h.created_at ASC, h.id ASC'
);
$hStmt->execute([$id]);
$history = $hStmt->fetchAll();

$eStmt = $pdo->prepare('SELECT * FROM complaint_evidence WHERE complaint_id = ? ORDER BY created_at DESC');
$eStmt->execute([$id]);
$evidence = $eStmt->fetchAll();

$fbStmt = $pdo->prepare('SELECT * FROM feedback WHERE complaint_id = ? LIMIT 1');
$fbStmt->execute([$id]);
$feedback = $fbStmt->fetch();

$stages = ['submitted', 'under_review', 'assigned', 'in_progress', 'resolved', 'closed'];
$stageIndex = array_search($complaint['status'], $stages, true);

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="d-flex justify-between align-center flex-wrap gap-2 mb-2">
  <a href="<?= e(url('citizen/my-complaints.php')) ?>" class="btn btn-outline btn-sm">
    <i class="fa-solid fa-arrow-left"></i> Back to My Complaints
  </a>
  <div class="d-flex gap-1">
    <button type="button" onclick="window.print()" class="btn btn-outline btn-sm no-print">
      <i class="fa-solid fa-print"></i> Print Summary
    </button>
    <a href="<?= e(url('track-complaint.php?code=' . urlencode($complaint['complaint_code']))) ?>" class="btn btn-navy btn-sm no-print">
      <i class="fa-solid fa-arrow-up-right-from-square"></i> Public Tracking Link
    </a>
  </div>
</div>

<div class="panel-card">
  <div class="panel-body">
    <div class="d-flex justify-between align-center flex-wrap gap-2 mb-2">
      <div>
        <span class="code-chip"><?= e($complaint['complaint_code']) ?></span>
        <h2 class="mt-1 mb-0"><?= e($complaint['title']) ?></h2>
      </div>
      <div class="d-flex gap-1">
        <?= priorityBadge($complaint['priority']) ?>
        <?= statusBadge($complaint['status']) ?>
      </div>
    </div>

    <p><?= nl2br(e($complaint['description'])) ?></p>

    <div class="grid-3 mt-2" style="background:var(--surface-alt);padding:16px;border-radius:12px;font-size:0.86rem;">
      <div><strong class="d-block text-navy">Category</strong><?= e($complaint['category_name']) ?></div>
      <div><strong class="d-block text-navy">Assigned Department</strong><?= e($complaint['department_name'] ?: 'Pending Assignment') ?></div>
      <div><strong class="d-block text-navy">Submitted Date</strong><?= e(formatDateTime($complaint['created_at'])) ?></div>
      <div><strong class="d-block text-navy">Location</strong><?= e($complaint['location_address']) ?><?= $complaint['ward_number'] ? ' (' . e($complaint['ward_number']) . ')' : '' ?></div>
      <div><strong class="d-block text-navy">Landmark</strong><?= e($complaint['landmark'] ?: '—') ?></div>
      <div><strong class="d-block text-navy">Last Updated</strong><?= e(formatDateTime($complaint['updated_at'])) ?></div>
    </div>

    <?php if ($complaint['status'] !== 'rejected'): ?>
      <div class="status-stepper mt-3">
        <?php foreach ($stages as $idx => $st): ?>
          <?php
            $cls = '';
            if ($stageIndex !== false) {
                if ($idx < $stageIndex) $cls = 'done';
                elseif ($idx === $stageIndex) $cls = 'active';
            }
          ?>
          <div class="stepper-node <?= e($cls) ?>">
            <div class="stepper-circle"><?= $cls === 'done' ? '<i class="fa-solid fa-check"></i>' : ($idx + 1) ?></div>
            <span><?= e(statusLabel($st)) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($complaint['resolution_summary'])): ?>
      <div class="alert alert-success mt-2 mb-0">
        <i class="fa-solid fa-circle-check"></i>
        <div><strong>Resolution Summary:</strong> <?= e($complaint['resolution_summary']) ?></div>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="grid-2">
  <div class="panel-card">
    <div class="panel-header"><h3><i class="fa-solid fa-images"></i> Uploaded &amp; Completion Evidence</h3></div>
    <div class="panel-body">
      <?php if (empty($evidence)): ?>
        <div class="empty-state" style="padding:28px 12px;">
          <i class="fa-regular fa-image"></i>
          <h4>No Evidence Photos Yet</h4>
          <p class="mb-0">Photographs submitted with your complaint and completion proof from field officers will appear here.</p>
        </div>
      <?php else: ?>
        <div class="evidence-grid">
          <?php foreach ($evidence as $ev): ?>
            <div class="evidence-card">
              <img src="<?= e(url($ev['file_path'])) ?>" alt="<?= e($ev['caption'] ?: 'Evidence') ?>"
                   class="evidence-lightbox" data-caption="<?= e(ucfirst($ev['evidence_type']) . ' Evidence – ' . ($ev['caption'] ?: '')) ?>">
              <div class="evidence-card-body">
                <div class="d-flex justify-between align-center mb-1">
                  <?= statusBadge($ev['evidence_type'] === 'completion' ? 'resolved' : 'submitted') ?>
                  <small class="text-muted"><?= e(ucfirst($ev['evidence_type'])) ?></small>
                </div>
                <div><?= e($ev['caption'] ?: $ev['original_name']) ?></div>
                <small class="text-muted"><?= e(formatDateTime($ev['created_at'])) ?></small>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($complaint['latitude'] && $complaint['longitude']): ?>
        <h4 class="mt-3 mb-1" style="font-size:0.95rem;"><i class="fa-solid fa-map-location-dot"></i> Pinned Location</h4>
        <div id="detailMap" class="civic-map" style="height:240px;"></div>
        <script>
          document.addEventListener('DOMContentLoaded', () => {
            if (window.DSCSMaps) {
              DSCSMaps.initViewer('detailMap', <?= json_encode($complaint['latitude']) ?>, <?= json_encode($complaint['longitude']) ?>, <?= json_encode($complaint['complaint_code']) ?>);
            }
          });
        </script>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel-card">
    <div class="panel-header"><h3><i class="fa-solid fa-clock-rotate-left"></i> Status History</h3></div>
    <div class="panel-body">
      <div class="timeline">
        <?php foreach ($history as $i => $h): $cls = ($i === count($history) - 1) ? 'current' : 'completed'; ?>
          <div class="timeline-item <?= e($cls) ?>">
            <div class="timeline-dot"><i class="fa-solid <?= $cls === 'current' ? 'fa-circle-dot' : 'fa-check' ?>"></i></div>
            <div class="timeline-body">
              <div class="timeline-head">
                <strong><?= e(statusLabel($h['new_status'])) ?></strong>
                <span><?= e(formatDateTime($h['created_at'])) ?></span>
              </div>
              <p><?= e($h['remarks']) ?></p>
              <small class="text-muted"><?= e(roleLabel((string)$h['changed_by_role'])) ?></small>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php if (in_array($complaint['status'], ['resolved', 'closed'], true)): ?>
<div class="panel-card" id="feedback">
  <div class="panel-header"><h3><i class="fa-solid fa-star"></i> Citizen Feedback</h3></div>
  <div class="panel-body">
    <?php if ($feedback): ?>
      <div class="alert alert-success mb-0">
        <i class="fa-solid fa-heart"></i>
        <div>
          <strong>Thank you for rating this resolution!</strong>
          <div class="mt-1">
            Overall: <strong><?= (int)$feedback['rating'] ?>/5</strong> ·
            Speed: <strong><?= (int)$feedback['service_speed'] ?>/5</strong> ·
            Quality: <strong><?= (int)$feedback['work_quality'] ?>/5</strong>
          </div>
          <p class="mb-0 mt-1"><?= e($feedback['comments']) ?></p>
        </div>
      </div>
    <?php else: ?>
      <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="submit_feedback">
        <div class="form-row-3">
          <div class="form-group">
            <label class="form-label">Overall Rating</label>
            <select name="rating" class="form-select" required>
              <option value="5">5 – Excellent</option>
              <option value="4">4 – Good</option>
              <option value="3">3 – Average</option>
              <option value="2">2 – Poor</option>
              <option value="1">1 – Very Unsatisfactory</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Resolution Speed</label>
            <select name="service_speed" class="form-select">
              <option value="5">5 – Very Fast</option>
              <option value="4">4 – Timely</option>
              <option value="3">3 – Acceptable</option>
              <option value="2">2 – Slow</option>
              <option value="1">1 – Delayed</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Work Quality</label>
            <select name="work_quality" class="form-select">
              <option value="5">5 – Outstanding</option>
              <option value="4">4 – Good</option>
              <option value="3">3 – Satisfactory</option>
              <option value="2">2 – Needs Improvement</option>
              <option value="1">1 – Poor</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Your Comments</label>
          <textarea name="comments" class="form-control" rows="3" placeholder="Share your experience with the resolution quality..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit Feedback</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
