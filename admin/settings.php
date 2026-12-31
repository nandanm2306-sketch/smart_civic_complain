<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$dashUser   = requireRole('admin');
$pageTitle  = 'System Settings & Logs';
$activeMenu = 'settings';

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $allowedKeys = ['site_name', 'municipality_name', 'contact_email', 'contact_phone', 'office_address', 'auto_approve_citizens', 'max_upload_mb', 'default_sla_hours'];
    $upd = $pdo->prepare(
        'INSERT INTO system_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
    );
    foreach ($allowedKeys as $key) {
        if (isset($_POST[$key])) {
            $upd->execute([$key, trim((string)$_POST[$key]), (int)$dashUser['id']]);
        }
    }
    logActivity($pdo, (int)$dashUser['id'], 'update_settings', 'system_settings', null, 'Updated portal configuration.');
    setFlash('success', 'System settings saved successfully.');
    redirect('admin/settings.php');
}

$settingsRows = $pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll();
$cfg = [];
foreach ($settingsRows as $sr) {
    $cfg[$sr['setting_key']] = $sr['setting_value'];
}

$messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 15')->fetchAll();
$logs = $pdo->query(
    'SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.created_at DESC LIMIT 20'
)->fetchAll();

require __DIR__ . '/../includes/dash_header.php';
?>

<div class="grid-2" style="align-items:start;">
  <div class="panel-card">
    <div class="panel-header"><h3><i class="fa-solid fa-sliders"></i> Portal Configuration</h3></div>
    <div class="panel-body">
      <form method="POST">
        <?= csrfField() ?>
        <div class="form-group">
          <label class="form-label">Portal Name</label>
          <input type="text" name="site_name" class="form-control" value="<?= e($cfg['site_name'] ?? APP_NAME) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Municipality Name</label>
          <input type="text" name="municipality_name" class="form-control" value="<?= e($cfg['municipality_name'] ?? '') ?>">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Support Email</label>
            <input type="email" name="contact_email" class="form-control" value="<?= e($cfg['contact_email'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Helpline Phone</label>
            <input type="text" name="contact_phone" class="form-control" value="<?= e($cfg['contact_phone'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Office Address</label>
          <textarea name="office_address" class="form-control" rows="2"><?= e($cfg['office_address'] ?? '') ?></textarea>
        </div>
        <div class="form-row-3">
          <div class="form-group">
            <label class="form-label">Auto-Approve Citizens</label>
            <select name="auto_approve_citizens" class="form-select">
              <option value="0" <?= ($cfg['auto_approve_citizens'] ?? '0') === '0' ? 'selected' : '' ?>>No (Admin Approves)</option>
              <option value="1" <?= ($cfg['auto_approve_citizens'] ?? '0') === '1' ? 'selected' : '' ?>>Yes (Instant)</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Max Upload (MB)</label>
            <input type="number" name="max_upload_mb" min="1" max="15" class="form-control" value="<?= e($cfg['max_upload_mb'] ?? '5') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Default SLA (hrs)</label>
            <input type="number" name="default_sla_hours" min="6" max="240" class="form-control" value="<?= e($cfg['default_sla_hours'] ?? '48') ?>">
          </div>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Configuration</button>
      </form>
    </div>
  </div>

  <div class="panel-card">
    <div class="panel-header"><h3><i class="fa-solid fa-envelope-open-text"></i> Public Contact Messages</h3></div>
    <div class="panel-body">
      <?php if (empty($messages)): ?>
        <p class="text-muted mb-0">No contact inquiries received yet.</p>
      <?php else: ?>
        <?php foreach ($messages as $m): ?>
          <div style="padding:12px 0;border-bottom:1px solid #F1F5F9;">
            <div class="d-flex justify-between">
              <strong><?= e($m['subject']) ?></strong>
              <small class="text-muted"><?= e(formatDate($m['created_at'])) ?></small>
            </div>
            <div style="font-size:0.84rem;color:var(--text-secondary);"><?= e($m['message']) ?></div>
            <small class="text-muted"><?= e($m['full_name']) ?> · <?= e($m['email']) ?> <?= $m['phone'] ? '· ' . e($m['phone']) : '' ?></small>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="panel-card">
  <div class="panel-header"><h3><i class="fa-solid fa-shield-halved"></i> Recent System Activity Logs</h3></div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>Timestamp</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $l): ?>
          <tr>
            <td><?= e(formatDateTime($l['created_at'])) ?></td>
            <td><?= e($l['full_name'] ?: 'Guest / System') ?></td>
            <td><span class="code-chip"><?= e($l['action']) ?></span></td>
            <td><?= e(($l['entity_type'] ?: '—') . ($l['entity_id'] ? ' #' . $l['entity_id'] : '')) ?></td>
            <td><?= e($l['details']) ?></td>
            <td><small class="text-muted"><?= e($l['ip_address']) ?></small></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
