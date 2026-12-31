<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$pageTitle  = 'Track Complaint – ' . APP_NAME;
$activeNav  = 'track';
$useLeaflet = true;

$pdo = getDBConnection();
$code = strtoupper(trim((string)($_GET['code'] ?? '')));
$complaint = null;
$history   = [];
$searched  = ($code !== '');

if ($searched) {
    $stmt = $pdo->prepare(
        'SELECT c.id, c.complaint_code, c.title, c.description, c.location_address, c.ward_number,
                c.landmark, c.latitude, c.longitude, c.priority, c.status, c.resolution_summary,
                c.resolved_at, c.closed_at, c.created_at, c.updated_at,
                cat.name AS category_name, cat.icon AS category_icon,
                d.name AS department_name, d.code AS department_code
         FROM complaints c
         INNER JOIN complaint_categories cat ON cat.id = c.category_id
         LEFT JOIN departments d ON d.id = c.department_id
         WHERE UPPER(c.complaint_code) = ?
         LIMIT 1'
    );
    $stmt->execute([$code]);
    $complaint = $stmt->fetch() ?: null;

    if ($complaint) {
        $hStmt = $pdo->prepare(
            'SELECT h.old_status, h.new_status, h.changed_by_role, h.remarks, h.created_at, u.full_name
             FROM complaint_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.complaint_id = ?
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $hStmt->execute([(int)$complaint['id']]);
        $history = $hStmt->fetchAll();
    }
}

$stages = ['submitted', 'under_review', 'assigned', 'in_progress', 'resolved', 'closed'];
$stageIndex = $complaint ? array_search($complaint['status'], $stages, true) : false;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <div class="breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a> <i class="fa-solid fa-chevron-right"></i> <span>Track Complaint</span></div>
    <h1>Track Your Civic Complaint</h1>
    <p>Enter your unique Complaint ID to check live progress, assigned municipal department, and verified status history.</p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:960px;">
    <div class="card mb-3">
      <form method="GET" action="<?= e(url('track-complaint.php')) ?>" class="d-flex flex-wrap gap-2 align-center">
        <div class="input-icon-wrap" style="flex:1;min-width:240px;">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" name="code" class="form-control" value="<?= e($code) ?>"
                 placeholder="Enter Complaint ID (e.g. DVG-2026-0001)" required>
        </div>
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="fa-solid fa-location-crosshairs"></i> Track Status
        </button>
      </form>
      <div class="mt-2" style="font-size:0.8rem;color:var(--text-muted);">
        Try sample IDs:
        <a href="?code=DVG-2026-0001" class="code-chip">DVG-2026-0001</a>
        <a href="?code=DVG-2026-0002" class="code-chip">DVG-2026-0002</a>
        <a href="?code=DVG-2026-0003" class="code-chip">DVG-2026-0003</a>
        <a href="?code=DVG-2026-0004" class="code-chip">DVG-2026-0004</a>
      </div>
    </div>

    <?php if ($searched && !$complaint): ?>
      <div class="card text-center">
        <div class="empty-state">
          <i class="fa-solid fa-file-circle-question"></i>
          <h4>No Complaint Found</h4>
          <p>We could not find any complaint matching ID <strong><?= e($code) ?></strong>. Please double-check the code and try again.</p>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Register a New Complaint</a>
        </div>
      </div>
    <?php elseif ($complaint): ?>
      <div class="card mb-3">
        <div class="d-flex justify-between align-center flex-wrap gap-2 mb-2">
          <div>
            <span class="code-chip"><?= e($complaint['complaint_code']) ?></span>
            <h2 class="mt-1 mb-0" style="font-size:1.35rem;"><?= e($complaint['title']) ?></h2>
          </div>
          <div class="d-flex gap-1 align-center">
            <?= priorityBadge($complaint['priority']) ?>
            <?= statusBadge($complaint['status']) ?>
          </div>
        </div>

        <p style="font-size:0.93rem;"><?= e($complaint['description']) ?></p>

        <div class="grid-3 mt-2" style="background:var(--surface-alt);padding:16px;border-radius:12px;font-size:0.86rem;">
          <div>
            <strong class="text-navy d-block">Category</strong>
            <span><i class="fa-solid <?= e($complaint['category_icon']) ?> text-muted"></i> <?= e($complaint['category_name']) ?></span>
          </div>
          <div>
            <strong class="text-navy d-block">Assigned Department</strong>
            <span><?= e($complaint['department_name'] ?: 'Pending Assignment') ?></span>
          </div>
          <div>
            <strong class="text-navy d-block">Submitted On</strong>
            <span><?= e(formatDateTime($complaint['created_at'])) ?></span>
          </div>
          <div>
            <strong class="text-navy d-block">Location / Ward</strong>
            <span><?= e($complaint['location_address']) ?><?= $complaint['ward_number'] ? ' (' . e($complaint['ward_number']) . ')' : '' ?></span>
          </div>
          <div>
            <strong class="text-navy d-block">Landmark</strong>
            <span><?= e($complaint['landmark'] ?: '—') ?></span>
          </div>
          <div>
            <strong class="text-navy d-block">Last Updated</strong>
            <span><?= e(formatDateTime($complaint['updated_at'])) ?></span>
          </div>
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
              <div class="stepper-circle">
                <?= $cls === 'done' ? '<i class="fa-solid fa-check"></i>' : ($idx + 1) ?>
              </div>
              <span><?= e(statusLabel($st)) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
          <div class="alert alert-danger mt-2"><i class="fa-solid fa-ban"></i> This complaint was marked as Rejected. Check the timeline remarks below for details.</div>
        <?php endif; ?>

        <?php if (!empty($complaint['resolution_summary'])): ?>
          <div class="alert alert-success mt-2 mb-0">
            <i class="fa-solid fa-circle-check"></i>
            <div><strong>Resolution Summary:</strong> <?= e($complaint['resolution_summary']) ?></div>
          </div>
        <?php endif; ?>
      </div>

      <div class="grid-2">
        <div class="card">
          <h3 style="font-size:1.05rem;"><i class="fa-solid fa-clock-rotate-left"></i> Status History Timeline</h3>
          <p style="font-size:0.83rem;">Showing verified database status changes only.</p>
          <div class="timeline">
            <?php
              $totalH = count($history);
              foreach ($history as $i => $h):
                $cls = ($i === $totalH - 1) ? 'current' : 'completed';
            ?>
              <div class="timeline-item <?= e($cls) ?>">
                <div class="timeline-dot">
                  <i class="fa-solid <?= $cls === 'current' ? 'fa-circle-dot' : 'fa-check' ?>"></i>
                </div>
                <div class="timeline-body">
                  <div class="timeline-head">
                    <strong><?= e(statusLabel($h['new_status'])) ?></strong>
                    <span><?= e(formatDateTime($h['created_at'])) ?></span>
                  </div>
                  <p><?= e($h['remarks'] ?: 'Status updated.') ?></p>
                  <small class="text-muted">Updated by <?= e(roleLabel((string)$h['changed_by_role'])) ?></small>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="card">
          <h3 style="font-size:1.05rem;"><i class="fa-solid fa-map-location-dot"></i> Location Map</h3>
          <?php if ($complaint['latitude'] && $complaint['longitude']): ?>
            <div id="trackMap" class="civic-map mt-2"></div>
            <script>
              document.addEventListener('DOMContentLoaded', () => {
                if (window.DSCSMaps) {
                  DSCSMaps.initViewer('trackMap', <?= json_encode($complaint['latitude']) ?>, <?= json_encode($complaint['longitude']) ?>, <?= json_encode($complaint['complaint_code'] . ' - ' . $complaint['location_address']) ?>);
                }
              });
            </script>
          <?php else: ?>
            <div class="empty-state" style="padding:36px 16px;">
              <i class="fa-solid fa-map-pin"></i>
              <h4>No Map Pin Attached</h4>
              <p class="mb-0"><?= e($complaint['location_address']) ?></p>
            </div>
          <?php endif; ?>

          <div class="mt-3 text-center">
            <p style="font-size:0.84rem;" class="mb-1">Are you the citizen who filed this complaint?</p>
            <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-sm">Login to View Photos &amp; Give Feedback</a>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
