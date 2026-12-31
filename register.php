<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if ($u = currentUser()) {
    redirect(roleDashboardPath($u['role']));
}

$pageTitle = 'Register – ' . APP_NAME;
$activeNav = 'register';

$pdo = getDBConnection();
$departments = $pdo->query("SELECT id, name, code FROM departments WHERE status = 'active' ORDER BY name ASC")->fetchAll();

// Strictly disallow public admin registration
$allowedRegRoles = ['citizen', 'department_officer', 'field_officer'];
$selectedRole = (string)($_POST['role'] ?? ($_GET['role'] ?? 'citizen'));
if (!in_array($selectedRole, $allowedRegRoles, true)) {
    $selectedRole = 'citizen';
}

$errors = [];
$old = [
    'full_name'     => '',
    'email'         => '',
    'phone'         => '',
    'ward_number'   => '',
    'area'          => '',
    'address'       => '',
    'pincode'       => '',
    'department_id' => '',
    'employee_id'   => '',
    'designation'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    foreach ($old as $k => $_) {
        $old[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $password        = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($old['full_name'] === '' || strlen($old['full_name']) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }
    if ($old['phone'] === '' || !preg_match('/^[0-9+\-\s]{10,15}$/', $old['phone'])) {
        $errors[] = 'Please provide a valid 10-digit phone number.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirm password do not match.';
    }

    if ($selectedRole === 'citizen') {
        if ($old['address'] === '') {
            $errors[] = 'Please enter your residential address.';
        }
    } else {
        if ($old['department_id'] === '' || !ctype_digit($old['department_id'])) {
            $errors[] = 'Please select your municipal department.';
        }
        if ($old['employee_id'] === '') {
            $errors[] = 'Please enter your official Employee ID.';
        }
    }

    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
        $chk->execute([strtolower($old['email'])]);
        if ($chk->fetchColumn()) {
            $errors[] = 'An account with this email address already exists.';
        }

        if ($selectedRole !== 'citizen' && $old['employee_id'] !== '') {
            $empChk = $pdo->prepare('SELECT id FROM users WHERE employee_id = ? LIMIT 1');
            $empChk->execute([$old['employee_id']]);
            if ($empChk->fetchColumn()) {
                $errors[] = 'That Employee ID is already registered.';
            }
        }
    }

    if (empty($errors)) {
        $autoApproveCitizen = getSetting('auto_approve_citizens', '0') === '1';
        $approvalStatus = ($selectedRole === 'citizen' && $autoApproveCitizen) ? 'approved' : 'pending';
        $deptId = ($selectedRole !== 'citizen') ? (int)$old['department_id'] : null;
        $empId  = ($selectedRole !== 'citizen') ? $old['employee_id'] : null;
        $desig  = ($selectedRole !== 'citizen') ? ($old['designation'] ?: roleLabel($selectedRole)) : 'Resident';

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare(
                'INSERT INTO users (full_name, email, phone, password_hash, role, department_id, employee_id, designation, approval_status, account_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $old['full_name'],
                strtolower($old['email']),
                $old['phone'],
                password_hash($password, PASSWORD_DEFAULT),
                $selectedRole,
                $deptId,
                $empId,
                $desig,
                $approvalStatus,
                'active',
            ]);
            $newUserId = (int)$pdo->lastInsertId();

            if ($selectedRole === 'citizen') {
                $cIns = $pdo->prepare(
                    'INSERT INTO citizens (user_id, ward_number, area, address, pincode) VALUES (?, ?, ?, ?, ?)'
                );
                $cIns->execute([
                    $newUserId,
                    $old['ward_number'] ?: null,
                    $old['area'] ?: null,
                    $old['address'],
                    $old['pincode'] ?: null,
                ]);
            }

            // Notify administrators about pending approval
            if ($approvalStatus === 'pending') {
                $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND account_status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($admins as $adminId) {
                    createNotification(
                        $pdo,
                        (int)$adminId,
                        null,
                        'New Registration Approval',
                        sprintf('%s registered as %s and awaits approval.', $old['full_name'], roleLabel($selectedRole)),
                        'warning'
                    );
                }
            }

            logActivity($pdo, $newUserId, 'register', 'user', $newUserId, 'Registered as ' . roleLabel($selectedRole));
            $pdo->commit();

            if ($approvalStatus === 'approved') {
                setFlash('success', 'Registration successful! You can now sign in with your account.');
            } else {
                setFlash('info', 'Registration submitted! Your ' . roleLabel($selectedRole) . ' account is pending Administrator approval before sign-in.');
            }
            redirect('login.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('[DSCS REG ERROR] ' . $e->getMessage());
            $errors[] = 'Could not complete registration due to a server error. Please try again.';
        }
    }
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="auth-page">
  <div class="auth-shell" style="max-width:1080px;">
    <div class="auth-visual">
      <div>
        <div class="hero-badge" style="margin-bottom:14px;">
          <i class="fa-solid fa-user-plus"></i> Create Account
        </div>
        <h2>Join Davangere Smart Civic System</h2>
        <p>Select your account type to register. Citizens gain access to report and track grievances; official accounts require administrator verification for security.</p>

        <ul class="auth-feature-list">
          <li><i class="fa-solid fa-circle-check"></i> <span><strong>Citizen Registration:</strong> Public registration open to all residents of Davangere.</span></li>
          <li><i class="fa-solid fa-user-tie"></i> <span><strong>Department Officers:</strong> Verified by Municipal Administrator before login.</span></li>
          <li><i class="fa-solid fa-hard-hat"></i> <span><strong>Field Officers:</strong> Verified by Administrator / Department authorization.</span></li>
          <li><i class="fa-solid fa-shield-halved"></i> <span><strong>Administrators:</strong> Created strictly via secure server setup script (not public).</span></li>
        </ul>
      </div>

      <div style="font-size:0.8rem;color:rgba(255,255,255,0.68);">
        Already registered? <a href="<?= e(url('login.php')) ?>" style="color:var(--cyan);font-weight:600;">Sign in here &rarr;</a>
      </div>
    </div>

    <div class="auth-form-panel">
      <h2 style="font-size:1.45rem;">Register an Account</h2>
      <p style="font-size:0.87rem;margin-bottom:16px;">Choose your role below and complete the registration form.</p>

      <div class="auth-role-tabs" role="tablist">
        <button type="button" class="auth-role-tab <?= $selectedRole === 'citizen' ? 'active' : '' ?>" data-role="citizen">
          <i class="fa-solid fa-user"></i> Citizen
        </button>
        <button type="button" class="auth-role-tab <?= $selectedRole === 'department_officer' ? 'active' : '' ?>" data-role="department_officer">
          <i class="fa-solid fa-user-tie"></i> Dept Officer
        </button>
        <button type="button" class="auth-role-tab <?= $selectedRole === 'field_officer' ? 'active' : '' ?>" data-role="field_officer">
          <i class="fa-solid fa-hard-hat"></i> Field Officer
        </button>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <i class="fa-solid fa-circle-exclamation"></i>
          <div><?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>'; ?></div>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= e(url('register.php')) ?>" id="registerForm">
        <?= csrfField() ?>
        <input type="hidden" name="role" id="roleInput" value="<?= e($selectedRole) ?>">

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Full Name <span class="req">*</span></label>
            <input type="text" name="full_name" class="form-control" value="<?= e($old['full_name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number <span class="req">*</span></label>
            <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>" placeholder="10-digit mobile" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Email Address <span class="req">*</span></label>
          <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
        </div>

        <!-- Citizen-specific fields -->
        <div id="citizenFields" style="<?= $selectedRole === 'citizen' ? '' : 'display:none;' ?>">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Ward Number</label>
              <input type="text" name="ward_number" class="form-control" value="<?= e($old['ward_number']) ?>" placeholder="e.g. Ward 12">
            </div>
            <div class="form-group">
              <label class="form-label">Area / Locality</label>
              <input type="text" name="area" class="form-control" value="<?= e($old['area']) ?>" placeholder="e.g. Vidyanagar">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Residential Address <span class="req">*</span></label>
              <input type="text" name="address" id="addressInput" class="form-control" value="<?= e($old['address']) ?>" <?= $selectedRole === 'citizen' ? 'required' : '' ?>>
            </div>
            <div class="form-group">
              <label class="form-label">Pincode</label>
              <input type="text" name="pincode" class="form-control" value="<?= e($old['pincode']) ?>" placeholder="577002">
            </div>
          </div>
        </div>

        <!-- Officer-specific fields -->
        <div id="officerFields" style="<?= $selectedRole !== 'citizen' ? '' : 'display:none;' ?>">
          <div class="alert alert-info" style="font-size:0.82rem;">
            <i class="fa-solid fa-info-circle"></i>
            Officer accounts require Administrator approval before sign-in is enabled.
          </div>
          <div class="form-group">
            <label class="form-label">Municipal Department <span class="req">*</span></label>
            <select name="department_id" id="deptInput" class="form-select" <?= $selectedRole !== 'citizen' ? 'required' : '' ?>>
              <option value="">-- Select Department --</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= (string)$d['id'] === $old['department_id'] ? 'selected' : '' ?>>
                  <?= e($d['name']) ?> (<?= e($d['code']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Employee ID <span class="req">*</span></label>
              <input type="text" name="employee_id" id="empInput" class="form-control" value="<?= e($old['employee_id']) ?>" placeholder="e.g. DVG-DO-112" <?= $selectedRole !== 'citizen' ? 'required' : '' ?>>
            </div>
            <div class="form-group">
              <label class="form-label">Designation</label>
              <input type="text" name="designation" class="form-control" value="<?= e($old['designation']) ?>" placeholder="e.g. Assistant Engineer">
            </div>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Password <span class="req">*</span></label>
            <input type="password" name="password" class="form-control" minlength="8" placeholder="Min. 8 characters" required>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm Password <span class="req">*</span></label>
            <input type="password" name="confirm_password" class="form-control" minlength="8" required>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block mt-1">
          <i class="fa-solid fa-user-check"></i> Submit Registration
        </button>
      </form>
    </div>
  </div>
</section>

<script>
  const tabs = document.querySelectorAll('.auth-role-tab');
  const roleInput = document.getElementById('roleInput');
  const citizenFields = document.getElementById('citizenFields');
  const officerFields = document.getElementById('officerFields');
  const addressInput = document.getElementById('addressInput');
  const deptInput = document.getElementById('deptInput');
  const empInput = document.getElementById('empInput');

  tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      tabs.forEach((t) => t.classList.remove('active'));
      tab.classList.add('active');
      const role = tab.dataset.role;
      roleInput.value = role;
      const isCitizen = role === 'citizen';
      citizenFields.style.display = isCitizen ? '' : 'none';
      officerFields.style.display = isCitizen ? 'none' : '';
      addressInput.required = isCitizen;
      deptInput.required = !isCitizen;
      empInput.required = !isCitizen;
    });
  });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
