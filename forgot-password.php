<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Forgot Password – ' . APP_NAME;
$activeNav = 'login';

$message = '';
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msgType = 'danger';
        $message = 'Please enter a valid registered email address.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
        $stmt->execute([$email]);
        $userId = $stmt->fetchColumn();

        if ($userId) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $ins = $pdo->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
            );
            $ins->execute([(int)$userId, $tokenHash]);
            logActivity($pdo, (int)$userId, 'password_reset_request', 'user', (int)$userId, 'Password reset token generated.');
        }

        // Prevent user enumeration with generic response
        $msgType = 'success';
        $message = 'If that email is registered in our system, a password reset request has been logged. Note: Localhost XAMPP deployments require SMTP mail configuration to deliver reset emails automatically; Administrators may also reset accounts securely via CLI.';
    }
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="auth-page">
  <div class="card" style="max-width:480px;width:100%;padding:36px;">
    <div class="text-center mb-3">
      <div class="icon-box cyan" style="margin:0 auto 14px;"><i class="fa-solid fa-key"></i></div>
      <h2 style="font-size:1.45rem;">Forgot Password</h2>
      <p style="font-size:0.89rem;">Enter your registered email address to request a password reset.</p>
    </div>

    <?php if ($message !== ''): ?>
      <div class="alert alert-<?= e($msgType) ?>">
        <i class="fa-solid fa-circle-info"></i>
        <div><?= e($message) ?></div>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('forgot-password.php')) ?>">
      <?= csrfField() ?>
      <div class="form-group">
        <label class="form-label">Registered Email Address</label>
        <div class="input-icon-wrap">
          <i class="fa-regular fa-envelope"></i>
          <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-lg btn-block">
        <i class="fa-solid fa-paper-plane"></i> Request Reset Link
      </button>
    </form>

    <div class="text-center mt-3" style="font-size:0.86rem;">
      <a href="<?= e(url('login.php')) ?>"><i class="fa-solid fa-arrow-left"></i> Back to Sign In</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
