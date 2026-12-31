<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('citizen');
$pageTitle  = 'Register Complaint';
$activeMenu = 'register';
$useLeaflet = true;

$pdo = getDBConnection();
$citizenId = (int)$dashUser['citizen_id'];

$categories = $pdo->query("SELECT id, name, department_id, default_priority, sla_hours FROM complaint_categories WHERE status = 'active' ORDER BY id ASC")->fetchAll();

$errors = [];
$old = [
    'title'            => '',
    'category_id'      => (string)($_GET['category'] ?? ''),
    'description'      => '',
    'location_address' => (string)($dashUser['address'] ?? ''),
    'ward_number'      => (string)($dashUser['ward_number'] ?? ''),
    'landmark'         => '',
    'latitude'         => '',
    'longitude'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    foreach ($old as $k => $_) {
        $old[$k] = trim((string)($_POST[$k] ?? ''));
    }

    if (strlen($old['title']) < 5) {
        $errors[] = 'Please enter a clear complaint title (at least 5 characters).';
    }
    if (!ctype_digit($old['category_id'])) {
        $errors[] = 'Please select a valid civic issue category.';
    }
    if (strlen($old['description']) < 15) {
        $errors[] = 'Detailed description must be at least 15 characters.';
    }
    if (strlen($old['location_address']) < 5) {
        $errors[] = 'Please provide the location or street address.';
    }

    $selectedCat = null;
    if (ctype_digit($old['category_id'])) {
        $cStmt = $pdo->prepare("SELECT * FROM complaint_categories WHERE id = ? AND status = 'active' LIMIT 1");
        $cStmt->execute([(int)$old['category_id']]);
        $selectedCat = $cStmt->fetch() ?: null;
        if (!$selectedCat) {
            $errors[] = 'Selected category does not exist.';
        }
    }

    $lat = ($old['latitude'] !== '' && is_numeric($old['latitude'])) ? round((float)$old['latitude'], 7) : null;
    $lng = ($old['longitude'] !== '' && is_numeric($old['longitude'])) ? round((float)$old['longitude'], 7) : null;

    // Validate photo upload before starting DB transaction
    $uploadResult = ['empty' => true];
    if (!empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = handleImageUpload($_FILES['photo'], 'complaint-evidence');
        if (isset($uploadResult['error'])) {
            $errors[] = $uploadResult['error'];
        }
    }

    if (empty($errors) && $selectedCat) {
        $pdo->beginTransaction();
        try {
            $complaintCode = generateComplaintCode($pdo);
            $ins = $pdo->prepare(
                'INSERT INTO complaints (complaint_code, citizen_id, category_id, department_id, title, description, location_address, ward_number, landmark, latitude, longitude, priority, status)
                 VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $complaintCode,
                $citizenId,
                (int)$selectedCat['id'],
                $old['title'],
                $old['description'],
                $old['location_address'],
                $old['ward_number'] ?: null,
                $old['landmark'] ?: null,
                $lat,
                $lng,
                $selectedCat['default_priority'],
                'submitted',
            ]);
            $complaintId = (int)$pdo->lastInsertId();

            // Record initial status history
            $hist = $pdo->prepare(
                'INSERT INTO complaint_status_history (complaint_id, old_status, new_status, changed_by, changed_by_role, remarks)
                 VALUES (?, NULL, ?, ?, ?, ?)'
            );
            $hist->execute([
                $complaintId,
                'submitted',
                (int)$dashUser['id'],
                'citizen',
                'Complaint registered online by citizen.',
            ]);

            // Save uploaded photo evidence record
            if (!empty($uploadResult['success'])) {
                $ev = $pdo->prepare(
                    'INSERT INTO complaint_evidence (complaint_id, uploaded_by, evidence_type, file_name, original_name, file_path, mime_type, file_size, caption, review_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ev->execute([
                    $complaintId,
                    (int)$dashUser['id'],
                    'complaint',
                    $uploadResult['file_name'],
                    $uploadResult['original_name'],
                    $uploadResult['file_path'],
                    $uploadResult['mime_type'],
                    $uploadResult['file_size'],
                    'Citizen complaint photograph',
                    'approved',
                ]);
            }

            // Notify administrators
            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND account_status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $adminId) {
                createNotification(
                    $pdo,
                    (int)$adminId,
                    $complaintId,
                    'New Complaint Submitted',
                    sprintf('%s (%s) requires review and department assignment.', $complaintCode, $old['title']),
                    'info'
                );
            }

            logActivity($pdo, (int)$dashUser['id'], 'register_complaint', 'complaint', $complaintId, 'Submitted ' . $complaintCode);
            $pdo->commit();

            setFlash('success', "Complaint submitted successfully! Your tracking ID is {$complaintCode}.");
            redirect('citizen/complaint-details.php?id=' . $complaintId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('[DSCS SUBMIT ERROR] ' . $e->getMessage());
            $errors[] = 'Failed to submit complaint. Please try again.';
        }
    }
}

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="panel-card" style="max-width:960px;">
  <div class="panel-header">
    <h2><i class="fa-solid fa-file-circle-plus"></i> Register a New Civic Complaint</h2>
    <a href="<?= e(url('citizen/my-complaints.php')) ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> My Complaints</a>
  </div>
  <div class="panel-body">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div><?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>'; ?></div>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('citizen/register-complaint.php')) ?>" enctype="multipart/form-data">
      <?= csrfField() ?>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Complaint Title <span class="req">*</span></label>
          <input type="text" name="title" class="form-control" value="<?= e($old['title']) ?>"
                 placeholder="e.g. Deep potholes near Vidyanagar bus stop" required>
        </div>
        <div class="form-group">
          <label class="form-label">Complaint Category <span class="req">*</span></label>
          <select name="category_id" class="form-select" required>
            <option value="">-- Select Civic Category --</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= (string)$cat['id'] === $old['category_id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?> (SLA: <?= (int)$cat['sla_hours'] ?>h)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Detailed Description <span class="req">*</span></label>
        <textarea name="description" class="form-control" rows="4" required
                  placeholder="Describe the civic problem, how long it has existed, and any safety hazards..."><?= e($old['description']) ?></textarea>
      </div>

      <div class="form-row-3">
        <div class="form-group" style="grid-column: span 2;">
          <label class="form-label">Location / Street Address <span class="req">*</span></label>
          <input type="text" name="location_address" class="form-control" value="<?= e($old['location_address']) ?>"
                 placeholder="Full street name, layout, area in Davangere" required>
        </div>
        <div class="form-group">
          <label class="form-label">Ward Number</label>
          <input type="text" name="ward_number" class="form-control" value="<?= e($old['ward_number']) ?>" placeholder="e.g. Ward 12">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Nearby Landmark</label>
        <input type="text" name="landmark" class="form-control" value="<?= e($old['landmark']) ?>" placeholder="e.g. Opposite Bapuji Hospital Gate">
      </div>

      <div class="form-group">
        <div class="d-flex justify-between align-center flex-wrap gap-1 mb-1">
          <label class="form-label mb-0"><i class="fa-solid fa-map-pin"></i> Optional Map Location (Click map to pin exact spot)</label>
          <button type="button" class="btn btn-outline btn-sm" id="btnUseLocation">
            <i class="fa-solid fa-location-crosshairs"></i> Use My Location
          </button>
        </div>
        <div id="pickerMap" class="civic-map"></div>
        <div class="form-row mt-1">
          <input type="text" name="latitude" id="latInput" class="form-control" value="<?= e($old['latitude']) ?>" placeholder="Latitude (auto-filled)" readonly>
          <input type="text" name="longitude" id="lngInput" class="form-control" value="<?= e($old['longitude']) ?>" placeholder="Longitude (auto-filled)" readonly>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label"><i class="fa-solid fa-camera"></i> Upload Complaint Photograph (JPG, PNG, WEBP · Max 5 MB)</label>
        <label class="upload-zone" for="photoInput" style="display:block;">
          <i class="fa-solid fa-cloud-arrow-up"></i>
          <div><strong>Click to choose a photograph</strong> of the civic issue</div>
          <span class="form-hint">Clear photos help departments verify and dispatch field teams faster.</span>
          <input type="file" id="photoInput" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="photoPreview" style="display:none;">
          <div class="upload-preview" id="photoPreview" style="justify-content:center;"></div>
        </label>
      </div>

      <div class="d-flex justify-between align-center flex-wrap gap-2 mt-3">
        <a href="<?= e(url('citizen/dashboard.php')) ?>" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="fa-solid fa-paper-plane"></i> Submit Complaint
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    if (window.DSCSMaps) {
      DSCSMaps.initPicker('pickerMap', 'latInput', 'lngInput', 'btnUseLocation');
    }
  });
</script>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
