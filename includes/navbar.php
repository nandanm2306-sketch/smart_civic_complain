<?php
declare(strict_types=1);
$activeNav = $activeNav ?? 'home';
$loggedUser = currentUser();
?>
<div class="tricolor-bar"></div>
<div class="gov-strip">
  <div class="container gov-strip-inner">
    <div class="gov-strip-left">
      <span><i class="fa-solid fa-landmark"></i> Davangere City Corporation (MCC) · Smart Civic Initiative</span>
    </div>
    <div class="gov-strip-right">
      <a href="tel:18004253456"><i class="fa-solid fa-phone"></i> Helpline: 1800-425-3456</a>
      <a href="mailto:support@davangerecivic.gov.in"><i class="fa-solid fa-envelope"></i> support@davangerecivic.gov.in</a>
    </div>
  </div>
</div>

<header class="site-header">
  <div class="container navbar">
    <a href="<?= e(url('index.php')) ?>" class="brand">
      <div class="brand-mark"><i class="fa-solid fa-city"></i></div>
      <div class="brand-text">
        <strong>DAVANGERE SMART CIVIC</strong>
        <span>Complaint Management System</span>
      </div>
    </a>

    <button class="nav-toggle" id="navToggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
      <i class="fa-solid fa-bars"></i>
    </button>

    <div class="nav-menu-wrap" id="navMenuWrap">
      <ul class="nav-links">
        <li><a href="<?= e(url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Home</a></li>
        <li><a href="<?= e(url('about.php')) ?>" class="<?= $activeNav === 'about' ? 'active' : '' ?>">About</a></li>
        <li><a href="<?= e(url('services.php')) ?>" class="<?= $activeNav === 'services' ? 'active' : '' ?>">Services</a></li>
        <li><a href="<?= e(url('index.php#how-it-works')) ?>">How It Works</a></li>
        <li><a href="<?= e(url('index.php#departments')) ?>">Departments</a></li>
        <li><a href="<?= e(url('contact.php')) ?>" class="<?= $activeNav === 'contact' ? 'active' : '' ?>">Contact</a></li>
        <li><a href="<?= e(url('track-complaint.php')) ?>" class="<?= $activeNav === 'track' ? 'active' : '' ?>">Track Complaint</a></li>
      </ul>

      <div class="nav-actions">
        <?php if ($loggedUser): ?>
          <a href="<?= e(url(roleDashboardPath($loggedUser['role']))) ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-gauge-high"></i> Dashboard
          </a>
          <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
          </a>
        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-right-to-bracket"></i> Login
          </a>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-user-plus"></i> Register
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>
