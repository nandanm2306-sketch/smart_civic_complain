<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if ($u = currentUser()) {
    redirect(roleDashboardPath($u['role']));
}

$pageTitle = 'Sign In – ' . APP_NAME;
$activeNav = 'login';

$requestedRole = (string)($_GET['role'] ?? 'citizen');
$validRoles = ['citizen', 'department_officer', 'field_officer', 'admin'];
if (!in_array($requestedRole, $validRoles, true)) {
    $requestedRole = 'citizen';
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $email    = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            $error = 'Invalid email address or password. Please verify your credentials.';
            logActivity($pdo, null, 'failed_login', 'user', null, 'Failed login attempt for email: ' . $email);
        } elseif ($user['account_status'] !== 'active') {
            $error = 'Your account has been deactivated. Please contact the Municipal Administrator.';
        } elseif ($user['approval_status'] === 'pending') {
            $error = 'Your ' . roleLabel((string)$user['role']) . ' account is pending administrator approval. Please check back once approved.';
        } elseif ($user['approval_status'] === 'rejected') {
            $error = 'Your registration request was rejected. Please contact support@davangerecivic.gov.in for assistance.';
        } else {
            loginUser($user);
            setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect(roleDashboardPath((string)$user['role']));
        }
    }
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="auth-page">
  <div class="auth-shell">
    <div class="auth-visual">
      <div>
        <div class="hero-badge" style="margin-bottom:14px;">
          <i class="fa-solid fa-lock"></i> Secure Role-Based Access
        </div>
        <h2>Welcome to Davangere Smart Civic Portal</h2>
        <p>Sign in to access your role-specific dashboard — Citizens, Administrators, Department Officers, and Field Officers authenticate securely through one unified gateway.</p>

        <ul class="auth-feature-list">
          <li><i class="fa-solid fa-user"></i> <span><strong>Citizens</strong> register complaints, attach photos &amp; track live progress.</span></li>
          <li><i class="fa-solid fa-shield-halved"></i> <span><strong>Administrators</strong> approve users, assign departments &amp; review analytics.</span></li>
          <li><i class="fa-solid fa-user-tie"></i> <span><strong>Department Officers</strong> prioritize queues &amp; allocate field tasks.</span></li>
          <li><i class="fa-solid fa-hard-hat"></i> <span><strong>Field Officers</strong> execute tasks &amp; submit completion evidence.</span></li>
        </ul>
      </div>

      <div style="font-size:0.8rem;color:rgba(255,255,255,0.68);">
        <i class="fa-solid fa-shield-check"></i> Protected with bcrypt hashing, CSRF tokens, prepared SQL &amp; session hardening.
      </div>
    </div>

    <div class="auth-form-panel">
      <h2 style="font-size:1.5rem;">Sign In to Your Account</h2>
      <p style="font-size:0.9rem;">Enter your registered email and password to continue.</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
          <i class="fa-solid fa-circle-exclamation"></i>
          <div><?= e($error) ?></div>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= e(url('login.php')) ?>">
        <?= csrfField() ?>

        <div class="form-group">
          <label class="form-label" for="loginEmail">Email Address</label>
          <div class="input-icon-wrap">
            <i class="fa-regular fa-envelope"></i>
            <input type="email" id="loginEmail" name="email" class="form-control"
                   value="<?= e($email) ?>" placeholder="you@example.com" required autofocus>
          </div>
        </div>

        <div class="form-group">
          <div class="d-flex justify-between align-center mb-1">
            <label class="form-label mb-0" for="loginPassword">Password</label>
            <a href="<?= e(url('forgot-password.php')) ?>" style="font-size:0.8rem;">Forgot Password?</a>
          </div>
          <div class="input-icon-wrap">
            <i class="fa-solid fa-lock"></i>
            <input type="password" id="loginPassword" name="password" class="form-control"
                   placeholder="Enter your password" required style="padding-right:42px;">
            <button type="button" class="password-toggle" data-target="loginPassword" aria-label="Toggle password visibility">
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block mt-2">
          <i class="fa-solid fa-right-to-bracket"></i> Sign In
        </button>
      </form>

      <div class="text-center mt-3" style="font-size:0.88rem;color:var(--text-secondary);">
        Don't have an account? <a href="<?= e(url('register.php')) ?>"><strong>Register Now</strong></a>
      </div>

      <div class="demo-creds-box">
        <div class="mb-1"><strong><i class="fa-solid fa-circle-info"></i> Seeded Demo Accounts (click to autofill):</strong></div>
        <div class="d-flex flex-wrap gap-1">
          <button type="button" class="btn btn-outline btn-sm fill-demo" data-email="ananya.citizen@example.com" data-pass="Demo@12345">Citizen</button>
          <button type="button" class="btn btn-outline btn-sm fill-demo" data-email="admin@davangerecivic.gov.in" data-pass="Admin@12345">Admin</button>
          <button type="button" class="btn btn-outline btn-sm fill-demo" data-email="roads.officer@davangerecivic.gov.in" data-pass="Demo@12345">Dept Officer</button>
          <button type="button" class="btn btn-outline btn-sm fill-demo" data-email="kiran.field@davangerecivic.gov.in" data-pass="Demo@12345">Field Officer</button>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
  document.querySelectorAll('.fill-demo').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('loginEmail').value = btn.dataset.email;
      document.getElementById('loginPassword').value = btn.dataset.pass;
    });
  });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
