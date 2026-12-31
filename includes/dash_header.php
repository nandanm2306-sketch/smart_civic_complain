<?php
declare(strict_types=1);
/**
 * Shared Dashboard Shell (Sidebar + Topbar) for all 4 roles.
 * Expects: $dashUser, $pageTitle, $activeMenu
 */

$pageTitle  = $pageTitle ?? 'Dashboard';
$activeMenu = $activeMenu ?? 'dashboard';
$useLeaflet = $useLeaflet ?? false;
$useCharts  = $useCharts ?? false;
$flashes    = getFlashes();

$role = (string)$dashUser['role'];
$portalLabel = match ($role) {
    'admin'              => 'Administrator Console',
    'department_officer' => 'Department Officer',
    'field_officer'      => 'Field Officer Portal',
    default              => 'Citizen Portal',
};

$initials = '';
foreach (preg_split('/\s+/', trim((string)$dashUser['full_name'])) ?: [] as $part) {
    if ($part !== '') {
        $initials .= strtoupper($part[0]);
    }
    if (strlen($initials) >= 2) break;
}

// Fetch recent notifications
$pdoNotif = getDBConnection();
$unreadCount = getUnreadNotificationCount((int)$dashUser['id']);
$notifStmt = $pdoNotif->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8');
$notifStmt->execute([(int)$dashUser['id']]);
$recentNotifs = $notifStmt->fetchAll();

// Sidebar menu definitions per role
$menuGroups = match ($role) {
    'citizen' => [
        'Portal' => [
            ['key' => 'dashboard',  'label' => 'Overview',            'icon' => 'fa-gauge-high',           'url' => 'citizen/dashboard.php'],
            ['key' => 'register',   'label' => 'Register Complaint',  'icon' => 'fa-plus-circle',          'url' => 'citizen/register-complaint.php'],
            ['key' => 'complaints', 'label' => 'My Complaints',       'icon' => 'fa-clipboard-list',       'url' => 'citizen/my-complaints.php'],
            ['key' => 'track',      'label' => 'Track Complaint',     'icon' => 'fa-location-crosshairs',  'url' => 'track-complaint.php'],
            ['key' => 'completed',  'label' => 'Completed Complaints','icon' => 'fa-circle-check',         'url' => 'citizen/my-complaints.php?filter=completed'],
        ],
        'Account' => [
            ['key' => 'feedback',   'label' => 'Feedback',            'icon' => 'fa-star',                 'url' => 'citizen/feedback.php'],
            ['key' => 'profile',    'label' => 'Profile',             'icon' => 'fa-user-gear',            'url' => 'citizen/profile.php'],
        ],
    ],
    'admin' => [
        'Overview' => [
            ['key' => 'dashboard',   'label' => 'Dashboard',            'icon' => 'fa-chart-line',       'url' => 'admin/dashboard.php'],
            ['key' => 'complaints',  'label' => 'Complaint Management', 'icon' => 'fa-clipboard-list',   'url' => 'admin/complaints.php'],
            ['key' => 'assignments', 'label' => 'Complaint Assignments','icon' => 'fa-share-nodes',      'url' => 'admin/assignments.php'],
            ['key' => 'evidence',    'label' => 'Evidence Management',  'icon' => 'fa-images',           'url' => 'admin/evidence.php'],
        ],
        'Directory' => [
            ['key' => 'citizens',    'label' => 'Citizen Management',   'icon' => 'fa-users',            'url' => 'admin/citizens.php'],
            ['key' => 'departments', 'label' => 'Departments',          'icon' => 'fa-building-columns', 'url' => 'admin/departments.php'],
            ['key' => 'dept_off',    'label' => 'Department Officers',  'icon' => 'fa-user-tie',         'url' => 'admin/officers.php?type=department_officer'],
            ['key' => 'field_off',   'label' => 'Field Officers',       'icon' => 'fa-hard-hat',         'url' => 'admin/officers.php?type=field_officer'],
        ],
        'Analytics & System' => [
            ['key' => 'reports',     'label' => 'Reports & Analytics',  'icon' => 'fa-file-csv',         'url' => 'admin/reports.php'],
            ['key' => 'settings',    'label' => 'Settings',             'icon' => 'fa-sliders',          'url' => 'admin/settings.php'],
        ],
    ],
    'department_officer' => [
        'Department Desk' => [
            ['key' => 'dashboard',  'label' => 'Dashboard',            'icon' => 'fa-gauge-high',      'url' => 'department/dashboard.php'],
            ['key' => 'complaints', 'label' => 'Assigned Complaints',  'icon' => 'fa-inbox',           'url' => 'department/complaints.php'],
            ['key' => 'priority',   'label' => 'Priority Management',  'icon' => 'fa-flag',            'url' => 'department/complaints.php?view=priority'],
            ['key' => 'allocate',   'label' => 'Allocate Field Tasks', 'icon' => 'fa-list-check',      'url' => 'department/allocate-task.php'],
        ],
        'Field Operations' => [
            ['key' => 'officers',   'label' => 'Field Officers',       'icon' => 'fa-users-gear',      'url' => 'department/field-officers.php'],
            ['key' => 'evidence',   'label' => 'Evidence Review',      'icon' => 'fa-camera-retro',    'url' => 'department/evidence.php'],
            ['key' => 'completed',  'label' => 'Completed Complaints', 'icon' => 'fa-circle-check',    'url' => 'department/complaints.php?status=resolved'],
            ['key' => 'profile',    'label' => 'Profile',              'icon' => 'fa-user-gear',       'url' => 'department/profile.php'],
        ],
    ],
    'field_officer' => [
        'Field Operations' => [
            ['key' => 'dashboard',  'label' => 'Dashboard',                'icon' => 'fa-gauge-high',   'url' => 'field/dashboard.php'],
            ['key' => 'tasks',      'label' => 'My Assigned Tasks',        'icon' => 'fa-list-check',   'url' => 'field/my-tasks.php'],
            ['key' => 'progress',   'label' => 'Update Progress',          'icon' => 'fa-bars-progress','url' => 'field/update-progress.php'],
            ['key' => 'submit',     'label' => 'Submit Completion Proof',  'icon' => 'fa-cloud-arrow-up','url' => 'field/submit-evidence.php'],
            ['key' => 'completed',  'label' => 'Completed Tasks',          'icon' => 'fa-circle-check', 'url' => 'field/my-tasks.php?filter=completed'],
        ],
        'Account' => [
            ['key' => 'profile',    'label' => 'Profile',                  'icon' => 'fa-user-gear',    'url' => 'field/profile.php'],
        ],
    ],
    default => [],
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> – <?= e(APP_NAME) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">

  <?php if ($useLeaflet): ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <?php endif; ?>

  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.css')) ?>">
</head>
<body class="dash-body">

<?php if (!empty($flashes)): ?>
<div class="toast-container" id="toastContainer">
  <?php foreach ($flashes as $f): ?>
    <?php
      $t = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
      $icon = match ($t) {
          'success' => 'fa-circle-check text-success',
          'danger'  => 'fa-circle-xmark text-danger',
          'warning' => 'fa-triangle-exclamation',
          default   => 'fa-circle-info',
      };
    ?>
    <div class="toast <?= e($t) ?>" role="alert">
      <i class="fa-solid <?= e($icon) ?>"></i>
      <div><?= e($f['message']) ?></div>
      <button type="button" class="toast-close" aria-label="Close">&times;</button>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="dash-sidebar" id="dashSidebar">
  <div class="sidebar-brand">
    <a href="<?= e(url('index.php')) ?>" class="brand-mark" title="Public Home"><i class="fa-solid fa-city"></i></a>
    <div>
      <strong>DSCS Davangere</strong>
      <span><?= e($portalLabel) ?></span>
    </div>
    <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close sidebar">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>

  <nav class="sidebar-nav" aria-label="Dashboard navigation">
    <?php foreach ($menuGroups as $groupLabel => $menuItems): ?>
      <div class="sidebar-section-label"><?= e($groupLabel) ?></div>
      <?php foreach ($menuItems as $menuItem): ?>
        <a href="<?= e(url($menuItem['url'])) ?>" class="sidebar-link <?= $activeMenu === $menuItem['key'] ? 'active' : '' ?>">
          <i class="fa-solid <?= e($menuItem['icon']) ?>"></i>
          <span><?= e($menuItem['label']) ?></span>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>

    <div class="sidebar-section-label">System</div>
    <a href="<?= e(url('index.php')) ?>" class="sidebar-link">
      <i class="fa-solid fa-globe"></i>
      <span>Public Website</span>
    </a>
    <a href="<?= e(url('logout.php')) ?>" class="sidebar-link" data-confirm="Sign out from your account?" data-confirm-title="Logout">
      <i class="fa-solid fa-right-from-bracket"></i>
      <span>Logout</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="user-avatar">
        <?php if (!empty($dashUser['profile_image'])): ?>
          <img src="<?= e(url($dashUser['profile_image'])) ?>" alt="Avatar">
        <?php else: ?>
          <?= e($initials ?: 'U') ?>
        <?php endif; ?>
      </div>
      <div class="sidebar-user-meta">
        <strong><?= e($dashUser['full_name']) ?></strong>
        <span><?= e($dashUser['department_name'] ?: roleLabel($role)) ?></span>
      </div>
    </div>
  </div>
</aside>

<div class="dash-main">
  <header class="dash-topbar">
    <div class="dash-topbar-left">
      <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Open sidebar">
        <i class="fa-solid fa-bars"></i>
      </button>
      <div class="dash-page-title">
        <h1><?= e($pageTitle) ?></h1>
        <span><?= e(APP_NAME) ?> · <?= e(date('D, d M Y')) ?></span>
      </div>
    </div>

    <div class="dash-topbar-right">
      <div class="notif-dropdown">
        <button type="button" class="topbar-icon-btn" id="notifBtn" aria-label="Notifications">
          <i class="fa-regular fa-bell"></i>
          <?php if ($unreadCount > 0): ?>
            <span class="notif-count"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
          <?php endif; ?>
        </button>
        <div class="notif-panel" id="notifPanel">
          <div class="notif-panel-head">
            <span>Notifications</span>
            <?php if ($unreadCount > 0): ?>
              <button type="button" class="btn btn-ghost btn-sm" id="markAllNotifRead"
                data-url="<?= e(url('api/notifications.php')) ?>"
                data-csrf="<?= e(csrfToken()) ?>">Mark all read</button>
            <?php endif; ?>
          </div>
          <div class="notif-list">
            <?php if (empty($recentNotifs)): ?>
              <div class="notif-item text-center text-muted">No notifications yet.</div>
            <?php else: ?>
              <?php foreach ($recentNotifs as $n): ?>
                <div class="notif-item <?= !(int)$n['is_read'] ? 'unread' : '' ?>">
                  <strong><?= e($n['title']) ?></strong>
                  <div><?= e($n['message']) ?></div>
                  <small><?= e(timeAgo($n['created_at'])) ?></small>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline btn-sm hide-mobile" data-confirm="Sign out from your account?" data-confirm-title="Logout">
        <i class="fa-solid fa-right-from-bracket"></i> Logout
      </a>
    </div>
  </header>

  <main class="dash-content">
