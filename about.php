<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'About – ' . APP_NAME;
$activeNav = 'about';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <div class="breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a> <i class="fa-solid fa-chevron-right"></i> <span>About</span></div>
    <h1>About Davangere Smart Civic System</h1>
    <p>Bridging citizens and municipal departments through a centralized, secure, and transparent digital grievance redressal platform.</p>
  </div>
</section>

<section class="section">
  <div class="container about-split">
    <div>
      <span class="section-eyebrow"><i class="fa-solid fa-bullseye"></i> Overview &amp; Problem Statement</span>
      <h2>Replacing Manual Delays with Digital Accountability</h2>
      <p>
        In traditional municipal complaint handling, citizens often visit government offices in person, submit handwritten applications, or place phone calls. Complaints are forwarded manually, leading to poor visibility, slow resolution, and difficulty monitoring performance.
      </p>
      <p>
        The <strong>Davangere Smart Civic System (DSCS)</strong> solves these bottlenecks by connecting Citizens, Administrators, Department Officers, and Field Officers in a single MySQL-backed PHP web portal inspired by India's <strong>MyGov</strong> and <strong>CPGRAMS</strong> portals.
      </p>
      <ul class="check-list">
        <li><i class="fa-solid fa-circle-check"></i> Online Complaint Registration</li>
        <li><i class="fa-solid fa-circle-check"></i> Improved Transparency</li>
        <li><i class="fa-solid fa-circle-check"></i> Faster Complaint Resolution</li>
        <li><i class="fa-solid fa-circle-check"></i> Centralized Data Management</li>
        <li><i class="fa-solid fa-circle-check"></i> Department Coordination</li>
        <li><i class="fa-solid fa-circle-check"></i> Photographic Evidence Proof</li>
      </ul>
    </div>
    <div class="about-media">
      <img src="<?= e(url('assets/images/about-smart-city.jpg')) ?>" alt="Modern Smart Civic Municipal Building">
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow"><i class="fa-solid fa-list-check"></i> Project Objectives</span>
      <h2>Core System Goals</h2>
      <p>Six foundational objectives guiding the architecture and workflows of the platform.</p>
    </div>
    <div class="grid-3">
      <?php
        $objectives = [
          ['01', 'Easy Online Registration', 'Provide an intuitive web interface for citizens to lodge civic complaints with location details and photos anytime.'],
          ['02', 'Centralized Complaint Records', 'Maintain a normalized, auditable MySQL database capturing every complaint, assignment, and update.'],
          ['03', 'Role & Department Administration', 'Empower administrators to verify citizens, manage municipal departments, and approve authorized officers.'],
          ['04', 'Field Task Allocation', 'Enable department officers to review incoming queues, assign priorities, and dispatch field officers with instructions.'],
          ['05', 'Progress & Completion Proof', 'Equip field officers with mobile-friendly task boards to log progress and upload verifiable completion photos.'],
          ['06', 'Real-Time Status Tracking', 'Give citizens transparent status history from submission through resolution, closure, and feedback.'],
        ];
        foreach ($objectives as [$num, $title, $desc]):
      ?>
        <div class="card card-hover">
          <div class="code-chip mb-2" style="display:inline-block;">Objective <?= e($num) ?></div>
          <h3 style="font-size:1.06rem;"><?= e($title) ?></h3>
          <p class="mb-0" style="font-size:0.9rem;"><?= e($desc) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow"><i class="fa-solid fa-scale-balanced"></i> Comparison</span>
      <h2>Existing Manual Process vs. Proposed Smart System</h2>
    </div>
    <div class="grid-2">
      <div class="card" style="border-top:4px solid var(--danger);">
        <h3 class="text-danger"><i class="fa-solid fa-circle-xmark"></i> Traditional Manual System</h3>
        <ul class="check-list" style="grid-template-columns:1fr;">
          <li><i class="fa-solid fa-xmark text-danger"></i> Physical office visits, phone calls &amp; paper forms</li>
          <li><i class="fa-solid fa-xmark text-danger"></i> No live tracking or complaint reference number</li>
          <li><i class="fa-solid fa-xmark text-danger"></i> Slow manual forwarding between departments</li>
          <li><i class="fa-solid fa-xmark text-danger"></i> Limited photographic proof or accountability</li>
          <li><i class="fa-solid fa-xmark text-danger"></i> Difficult reporting and trend monitoring</li>
        </ul>
      </div>
      <div class="card" style="border-top:4px solid var(--success);">
        <h3 class="text-success"><i class="fa-solid fa-circle-check"></i> Davangere Smart Civic System</h3>
        <ul class="check-list" style="grid-template-columns:1fr;">
          <li><i class="fa-solid fa-check text-success"></i> 24&times;7 digital filing from desktop, tablet, or smartphone</li>
          <li><i class="fa-solid fa-check text-success"></i> Unique Complaint ID with chronological status timeline</li>
          <li><i class="fa-solid fa-check text-success"></i> Direct Admin &rarr; Department &rarr; Field Officer workflow</li>
          <li><i class="fa-solid fa-check text-success"></i> Verified before-and-after photographic evidence</li>
          <li><i class="fa-solid fa-check text-success"></i> Live Chart.js analytics, CSV export &amp; printable reports</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
