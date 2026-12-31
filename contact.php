<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$pageTitle  = 'Contact Us – ' . APP_NAME;
$activeNav  = 'contact';
$useLeaflet = true;

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $old['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $old['email']     = trim((string)($_POST['email'] ?? ''));
    $old['phone']     = trim((string)($_POST['phone'] ?? ''));
    $old['subject']   = trim((string)($_POST['subject'] ?? ''));
    $old['message']   = trim((string)($_POST['message'] ?? ''));

    if ($old['full_name'] === '' || strlen($old['full_name']) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }
    if ($old['subject'] === '') {
        $errors[] = 'Please enter a subject.';
    }
    if (strlen($old['message']) < 10) {
        $errors[] = 'Message must be at least 10 characters long.';
    }

    if (empty($errors)) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (full_name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$old['full_name'], $old['email'], $old['phone'] ?: null, $old['subject'], $old['message']]);
        logActivity($pdo, currentUser()['id'] ?? null, 'contact_message', 'contact_messages', (int)$pdo->lastInsertId(), 'Inquiry submitted: ' . $old['subject']);
        setFlash('success', 'Thank you! Your message has been sent to the Davangere Smart Civic helpdesk.');
        redirect('contact.php');
    }
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <div class="breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a> <i class="fa-solid fa-chevron-right"></i> <span>Contact</span></div>
    <h1>Contact Municipal Helpdesk</h1>
    <p>Reach Davangere City Corporation for general inquiries, bulk waste scheduling, or portal support.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="grid-2" style="align-items:start;">
      <div class="card">
        <h3><i class="fa-solid fa-paper-plane"></i> Send Us a Message</h3>
        <p style="font-size:0.89rem;">For specific civic issues with photos and tracking, please <a href="<?= e(url('register.php')) ?>">register a complaint</a> through the Citizen Portal.</p>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div><?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>'; ?></div>
          </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('contact.php')) ?>">
          <?= csrfField() ?>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Full Name <span class="req">*</span></label>
              <input type="text" name="full_name" class="form-control" value="<?= e($old['full_name']) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Email Address <span class="req">*</span></label>
              <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Phone Number</label>
              <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>" placeholder="Optional">
            </div>
            <div class="form-group">
              <label class="form-label">Subject <span class="req">*</span></label>
              <input type="text" name="subject" class="form-control" value="<?= e($old['subject']) ?>" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Message <span class="req">*</span></label>
            <textarea name="message" class="form-control" rows="5" required><?= e($old['message']) ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-lg btn-block">
            <i class="fa-solid fa-paper-plane"></i> Submit Inquiry
          </button>
        </form>
      </div>

      <div>
        <div class="card mb-3">
          <h3><i class="fa-solid fa-building-columns"></i> Office Information</h3>
          <div class="d-flex gap-2 mt-2 align-center">
            <div class="icon-box mb-0" style="width:44px;height:44px;font-size:1.1rem;flex-shrink:0;"><i class="fa-solid fa-location-dot"></i></div>
            <div><strong class="text-navy d-block">Head Office</strong><span style="font-size:0.88rem;">Mahanagara Palike Building, PB Road, Davangere, Karnataka 577002</span></div>
          </div>
          <div class="d-flex gap-2 mt-2 align-center">
            <div class="icon-box cyan mb-0" style="width:44px;height:44px;font-size:1.1rem;flex-shrink:0;"><i class="fa-solid fa-phone-volume"></i></div>
            <div><strong class="text-navy d-block">Toll-Free Helpline</strong><span style="font-size:0.88rem;">1800-425-3456 · 08192-234100</span></div>
          </div>
          <div class="d-flex gap-2 mt-2 align-center">
            <div class="icon-box success mb-0" style="width:44px;height:44px;font-size:1.1rem;flex-shrink:0;"><i class="fa-solid fa-envelope"></i></div>
            <div><strong class="text-navy d-block">Official Email</strong><span style="font-size:0.88rem;">support@davangerecivic.gov.in</span></div>
          </div>
          <div class="d-flex gap-2 mt-2 align-center">
            <div class="icon-box warning mb-0" style="width:44px;height:44px;font-size:1.1rem;flex-shrink:0;"><i class="fa-solid fa-clock"></i></div>
            <div><strong class="text-navy d-block">Working Hours</strong><span style="font-size:0.88rem;">Mon – Sat: 9:30 AM – 6:00 PM (Online Portal 24&times;7)</span></div>
          </div>
        </div>

        <div class="card">
          <h4 class="mb-2"><i class="fa-solid fa-map"></i> Locate MCC Davangere</h4>
          <div id="contactMap" class="civic-map"></div>
          <script>
            document.addEventListener('DOMContentLoaded', () => {
              if (window.DSCSMaps) {
                DSCSMaps.initViewer('contactMap', 14.4644, 75.9218, 'Davangere City Corporation (MCC)');
              }
            });
          </script>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
