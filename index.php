<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$pageTitle = APP_NAME . ' – ' . APP_SUBTITLE;
$activeNav = 'home';

$pdo = getDBConnection();

// Live database metrics (never fabricated)
$stats = [
    'total'       => (int)$pdo->query('SELECT COUNT(*) FROM complaints')->fetchColumn(),
    'resolved'    => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('resolved','closed')")->fetchColumn(),
    'departments' => (int)$pdo->query("SELECT COUNT(*) FROM departments WHERE status = 'active'")->fetchColumn(),
    'citizens'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'citizen' AND account_status = 'active'")->fetchColumn(),
];
$resolutionRate = $stats['total'] > 0 ? round(($stats['resolved'] / $stats['total']) * 100) : 0;

$categories = $pdo->query(
    "SELECT c.*, d.name AS department_name
     FROM complaint_categories c
     INNER JOIN departments d ON d.id = c.department_id
     WHERE c.status = 'active'
     ORDER BY c.id ASC"
)->fetchAll();

$departments = $pdo->query(
    "SELECT d.*, COUNT(c.id) AS total_complaints
     FROM departments d
     LEFT JOIN complaints c ON c.department_id = d.id
     WHERE d.status = 'active'
     GROUP BY d.id
     ORDER BY d.id ASC"
)->fetchAll();

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<!-- Hero Section -->
<section class="hero" style="background-image: url('<?= e(url('assets/images/hero-davangere.jpg')) ?>');">
  <div class="container hero-content">
    <div>
      <div class="hero-badge">
        <i class="fa-solid fa-shield-halved"></i> Official Digital Civic Portal · Davangere
      </div>
      <h1>Building a Smarter and More Responsive Civic System</h1>
      <p class="hero-subtitle">
        Report civic problems, track complaints and help make Davangere a better place to live. Connect directly with municipal departments and field teams through one transparent platform.
      </p>
      <div class="hero-actions">
        <a href="<?= e(url(isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'citizen' ? 'citizen/register-complaint.php' : 'register.php')) ?>" class="btn btn-cyan btn-lg">
          <i class="fa-solid fa-plus-circle"></i> Register a Complaint
        </a>
        <a href="<?= e(url('track-complaint.php')) ?>" class="btn btn-outline-light btn-lg">
          <i class="fa-solid fa-location-crosshairs"></i> Track Complaint
        </a>
      </div>
      <div class="hero-trust">
        <span><i class="fa-solid fa-circle-check"></i> 24&times;7 Online Reporting</span>
        <span><i class="fa-solid fa-camera"></i> Photo Evidence Proof</span>
        <span><i class="fa-solid fa-clock-rotate-left"></i> Full Audit Timeline</span>
      </div>
    </div>

    <div class="hero-stats-card">
      <h3><span class="live-dot"></span> Live Civic Snapshot</h3>
      <p>Real-time statistics from Davangere Smart Civic database</p>
      <div class="hero-kpi-grid">
        <div class="hero-kpi">
          <strong><?= number_format($stats['total']) ?></strong>
          <span>Total Complaints</span>
        </div>
        <div class="hero-kpi">
          <strong><?= number_format($stats['resolved']) ?></strong>
          <span>Resolved &amp; Closed</span>
        </div>
        <div class="hero-kpi">
          <strong><?= $resolutionRate ?>%</strong>
          <span>Resolution Rate</span>
        </div>
        <div class="hero-kpi">
          <strong><?= number_format($stats['departments']) ?></strong>
          <span>Active Departments</span>
        </div>
      </div>

      <form action="<?= e(url('track-complaint.php')) ?>" method="GET" class="hero-track-inline">
        <input type="text" name="code" placeholder="Enter ID (e.g. DVG-2026-0001)" required aria-label="Complaint Tracking ID">
        <button type="submit" class="btn btn-cyan btn-sm">Track</button>
      </form>
    </div>
  </div>
</section>

<!-- About Section -->
<section class="section" id="about">
  <div class="container about-split">
    <div class="about-media">
      <img src="<?= e(url('assets/images/about-smart-city.jpg')) ?>" alt="Davangere Smart City Command Center and Civic Infrastructure">
      <div class="about-floating-card">
        <div class="icon-box cyan mb-0" style="width:46px;height:46px;font-size:1.15rem;">
          <i class="fa-solid fa-users"></i>
        </div>
        <div>
          <strong><?= number_format($stats['citizens']) ?>+</strong>
          <span>Registered Citizens</span>
        </div>
      </div>
    </div>

    <div>
      <span class="section-eyebrow"><i class="fa-solid fa-city"></i> About The Platform</span>
      <h2>Modernizing Civic Grievance Redressal in Davangere</h2>
      <p>
        Traditional complaint processes rely on office visits, paper letters, and phone calls — causing communication delays, weak accountability, and poor visibility. The <strong>Davangere Smart Civic System</strong> replaces manual workflows with a unified, secure, role-based digital platform.
      </p>
      <p>
        Citizens report issues with exact locations and photographs, administrators coordinate departments, department officers prioritize and allocate tasks, and field officers resolve problems with verifiable completion evidence.
      </p>
      <ul class="check-list">
        <li><i class="fa-solid fa-circle-check"></i> Centralized Complaint Records</li>
        <li><i class="fa-solid fa-circle-check"></i> Transparent Status Tracking</li>
        <li><i class="fa-solid fa-circle-check"></i> Geo-Tagged Map Locations</li>
        <li><i class="fa-solid fa-circle-check"></i> Before &amp; After Photo Proof</li>
        <li><i class="fa-solid fa-circle-check"></i> Department-Wise Coordination</li>
        <li><i class="fa-solid fa-circle-check"></i> Citizen Feedback &amp; Analytics</li>
      </ul>
      <a href="<?= e(url('about.php')) ?>" class="btn btn-primary">
        Learn More About DSCS <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>
  </div>
</section>

<!-- Civic Services & Common Civic Issues -->
<section class="section section-alt" id="services">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow"><i class="fa-solid fa-grid-2"></i> Our Civic Services</span>
      <h2>Common Civic Issues We Resolve</h2>
      <p>Report any municipal infrastructure, sanitation, water, drainage, or lighting problem directly to the responsible Davangere department.</p>
    </div>

    <div class="grid-3">
      <?php
        $iconThemes = ['', 'cyan', 'success', 'warning', 'navy', 'danger'];
        foreach ($categories as $idx => $cat):
            $theme = $iconThemes[$idx % count($iconThemes)];
      ?>
        <div class="card card-hover service-card">
          <div class="icon-box <?= e($theme) ?>">
            <i class="fa-solid <?= e($cat['icon']) ?>"></i>
          </div>
          <h3><?= e($cat['name']) ?></h3>
          <p><?= e($cat['description']) ?></p>
          <div class="service-meta">
            <span><i class="fa-solid fa-building"></i> <?= e($cat['department_name']) ?></span>
            <span><i class="fa-regular fa-clock"></i> SLA <?= (int)$cat['sla_hours'] ?>h</span>
          </div>
          <a href="<?= e(url('citizen/register-complaint.php?category=' . (int)$cat['id'])) ?>" class="btn btn-outline btn-sm mt-2">
            Report Issue <i class="fa-solid fa-arrow-right"></i>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- How It Works / Complaint Lifecycle -->
<section class="section" id="how-it-works">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow"><i class="fa-solid fa-route"></i> Complaint Management Process</span>
      <h2>How It Works – End-to-End Resolution</h2>
      <p>Every complaint follows a verified, auditable lifecycle with timestamps, responsible officers, and photographic proof at completion.</p>
    </div>

    <div class="steps-grid">
      <div class="step-card">
        <div class="step-num">1</div>
        <h4>Citizen Registers</h4>
        <p>Submit issue title, description, map location, and complaint photograph online.</p>
      </div>
      <div class="step-card">
        <div class="step-num">2</div>
        <h4>Admin Reviews</h4>
        <p>Administrator verifies details and assigns the complaint to the right department.</p>
      </div>
      <div class="step-card">
        <div class="step-num">3</div>
        <h4>Task Allocated</h4>
        <p>Department officer prioritizes the issue and assigns a field officer with instructions.</p>
      </div>
      <div class="step-card">
        <div class="step-num">4</div>
        <h4>Field Resolution</h4>
        <p>Field officer executes work, updates progress, and uploads completion evidence.</p>
      </div>
      <div class="step-card">
        <div class="step-num">5</div>
        <h4>Verified &amp; Closed</h4>
        <p>Officers verify proof, mark resolved, and citizens review evidence &amp; share feedback.</p>
      </div>
    </div>
  </div>
</section>

<!-- Four Roles Architecture Banner -->
<section class="section section-navy">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow"><i class="fa-solid fa-layer-group"></i> Four Roles. One System.</span>
      <h2>Role-Based Civic Governance Platform</h2>
      <p>Dedicated dashboards with strict access controls keep every stakeholder focused on their exact responsibility.</p>
    </div>

    <div class="grid-4">
      <div class="role-card">
        <div class="role-icon"><i class="fa-solid fa-user"></i></div>
        <h4>Citizen</h4>
        <ul>
          <li><i class="fa-solid fa-check"></i> Register complaints &amp; photos</li>
          <li><i class="fa-solid fa-check"></i> Track live status timeline</li>
          <li><i class="fa-solid fa-check"></i> View completion evidence</li>
          <li><i class="fa-solid fa-check"></i> Submit service feedback</li>
        </ul>
      </div>
      <div class="role-card">
        <div class="role-icon"><i class="fa-solid fa-shield-halved"></i></div>
        <h4>Administrator</h4>
        <ul>
          <li><i class="fa-solid fa-check"></i> Approve citizens &amp; officers</li>
          <li><i class="fa-solid fa-check"></i> Assign departments</li>
          <li><i class="fa-solid fa-check"></i> Live Chart.js analytics</li>
          <li><i class="fa-solid fa-check"></i> CSV &amp; printable reports</li>
        </ul>
      </div>
      <div class="role-card">
        <div class="role-icon"><i class="fa-solid fa-user-tie"></i></div>
        <h4>Department Officer</h4>
        <ul>
          <li><i class="fa-solid fa-check"></i> Review department queue</li>
          <li><i class="fa-solid fa-check"></i> Set complaint priorities</li>
          <li><i class="fa-solid fa-check"></i> Allocate field tasks</li>
          <li><i class="fa-solid fa-check"></i> Verify completion proof</li>
        </ul>
      </div>
      <div class="role-card">
        <div class="role-icon"><i class="fa-solid fa-hard-hat"></i></div>
        <h4>Field Officer</h4>
        <ul>
          <li><i class="fa-solid fa-check"></i> Mobile-friendly task view</li>
          <li><i class="fa-solid fa-check"></i> View site photos &amp; map</li>
          <li><i class="fa-solid fa-check"></i> Update work progress</li>
          <li><i class="fa-solid fa-check"></i> Upload completion proof</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- Department Information -->
<section class="section section-alt" id="departments">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow"><i class="fa-solid fa-building-columns"></i> Municipal Departments</span>
      <h2>Davangere City Corporation Wings</h2>
      <p>Coordinated municipal departments working together to resolve civic issues swiftly across all wards.</p>
    </div>

    <div class="grid-3">
      <?php foreach ($departments as $dept): ?>
        <div class="card card-hover">
          <div class="d-flex justify-between align-center mb-2">
            <div class="icon-box mb-0" style="width:46px;height:46px;font-size:1.15rem;">
              <i class="fa-solid <?= e($dept['icon']) ?>"></i>
            </div>
            <span class="code-chip"><?= e($dept['code']) ?></span>
          </div>
          <h3 style="font-size:1.05rem;"><?= e($dept['name']) ?></h3>
          <p style="font-size:0.87rem;"><?= e($dept['description']) ?></p>
          <div class="service-meta">
            <span><i class="fa-solid fa-phone"></i> <?= e($dept['phone']) ?></span>
            <span><strong><?= (int)$dept['total_complaints'] ?></strong> complaints</span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Why Choose Our Platform -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow"><i class="fa-solid fa-award"></i> Key Advantages</span>
      <h2>Why Choose Davangere Smart Civic System</h2>
      <p>Built for transparency, accountability, and speed across municipal administration.</p>
    </div>

    <div class="grid-3">
      <div class="card">
        <div class="icon-box"><i class="fa-solid fa-bolt"></i></div>
        <h4>Faster Complaint Resolution</h4>
        <p class="mb-0" style="font-size:0.9rem;">Instant digital routing eliminates manual paperwork and pushes critical problems straight to the right wing.</p>
      </div>
      <div class="card">
        <div class="icon-box success"><i class="fa-solid fa-eye"></i></div>
        <h4>Complete Transparency</h4>
        <p class="mb-0" style="font-size:0.9rem;">Track every status update, officer remark, and timestamp publicly using your unique complaint ID.</p>
      </div>
      <div class="card">
        <div class="icon-box cyan"><i class="fa-solid fa-camera"></i></div>
        <h4>Photographic Evidence</h4>
        <p class="mb-0" style="font-size:0.9rem;">Before-and-after site photographs ensure work quality is verified prior to closing any grievance.</p>
      </div>
      <div class="card">
        <div class="icon-box navy"><i class="fa-solid fa-shield"></i></div>
        <h4>Secure &amp; Role-Protected</h4>
        <p class="mb-0" style="font-size:0.9rem;">Password hashing, CSRF protection, prepared SQL statements, and strict role authorization safeguard records.</p>
      </div>
      <div class="card">
        <div class="icon-box warning"><i class="fa-solid fa-map-location-dot"></i></div>
        <h4>Interactive Map Pinning</h4>
        <p class="mb-0" style="font-size:0.9rem;">OpenStreetMap integration lets citizens pinpoint exact locations so field crews arrive accurately.</p>
      </div>
      <div class="card">
        <div class="icon-box danger"><i class="fa-solid fa-chart-pie"></i></div>
        <h4>Data-Driven Analytics</h4>
        <p class="mb-0" style="font-size:0.9rem;">Live charts, trend tracking, and exportable CSV reports empower municipal leaders to allocate resources wisely.</p>
      </div>
    </div>
  </div>
</section>

<!-- FAQ Section -->
<section class="section section-alt" id="faq">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow"><i class="fa-solid fa-circle-question"></i> Help &amp; FAQs</span>
      <h2>Frequently Asked Questions</h2>
      <p>Quick answers about registering complaints, officer approvals, tracking status, and resolution verification.</p>
    </div>

    <div class="faq-list">
      <div class="faq-item open">
        <button type="button" class="faq-question">
          <span>How do I register a civic complaint?</span>
          <i class="fa-solid fa-chevron-down"></i>
        </button>
        <div class="faq-answer">
          Create a free citizen account using the Register button. Once logged in, click <strong>Register Complaint</strong> in your dashboard, choose the civic issue category, enter the description and address (optionally pin it on the map), attach a photograph, and submit. You will immediately receive a unique Complaint ID such as <code>DVG-2026-0013</code>.
        </div>
      </div>

      <div class="faq-item">
        <button type="button" class="faq-question">
          <span>Can I track a complaint without logging in?</span>
          <i class="fa-solid fa-chevron-down"></i>
        </button>
        <div class="faq-answer">
          Yes. Visit the <strong>Track Complaint</strong> page and enter your unique Complaint ID to view its current status, assigned department, progress stepper, and chronological status history recorded in our database.
        </div>
      </div>

      <div class="faq-item">
        <button type="button" class="faq-question">
          <span>How are Department Officer and Field Officer accounts activated?</span>
          <i class="fa-solid fa-chevron-down"></i>
        </button>
        <div class="faq-answer">
          Officers can submit a registration request selecting their department and employee ID. For security, accounts remain in <strong>Pending</strong> status until verified and approved by the Municipal Administrator. Public administrator registration is disabled.
        </div>
      </div>

      <div class="faq-item">
        <button type="button" class="faq-question">
          <span>What photo formats are accepted for evidence uploads?</span>
          <i class="fa-solid fa-chevron-down"></i>
        </button>
        <div class="faq-answer">
          You can securely upload JPG, PNG, or WEBP photographs up to 5 MB each. All uploads are verified server-side for file type, image integrity, and stored with randomized filenames in protected directories.
        </div>
      </div>

      <div class="faq-item">
        <button type="button" class="faq-question">
          <span>How do I provide feedback once my complaint is resolved?</span>
          <i class="fa-solid fa-chevron-down"></i>
        </button>
        <div class="faq-answer">
          After the field officer uploads completion evidence and the department marks your complaint as <strong>Resolved</strong> or <strong>Closed</strong>, log in to your Citizen Dashboard, open the complaint details to inspect the completion proof, and rate the service speed and quality under Feedback.
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Contact CTA Banner -->
<section class="section">
  <div class="container">
    <div class="welcome-banner" style="padding:40px 44px;margin:0;">
      <div style="max-width:640px;">
        <h2 style="font-size:1.75rem;">Have a Civic Issue or Need Assistance?</h2>
        <p style="font-size:1rem;">Report a problem right now or reach out to the Davangere City Corporation helpdesk for support.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('register.php')) ?>" class="btn btn-cyan btn-lg">
          <i class="fa-solid fa-file-circle-plus"></i> Register Now
        </a>
        <a href="<?= e(url('contact.php')) ?>" class="btn btn-outline-light btn-lg">
          <i class="fa-solid fa-headset"></i> Contact Support
        </a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
