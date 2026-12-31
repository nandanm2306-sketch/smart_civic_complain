<?php
/**
 * Secure Administrator Setup / Reset Script (CLI Only by default)
 *
 * Usage (from terminal in project root):
 *   php database/setup_admin.php
 * Or pass custom credentials:
 *   php database/setup_admin.php "System Administrator" "admin@davangerecivic.gov.in" "StrongPass@123"
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: This setup script must be run from the command line (CLI).');
}

require_once __DIR__ . '/../config/database.php';

$fullName = $argv[1] ?? 'Commissioners Admin Office';
$email    = strtolower(trim($argv[2] ?? 'admin@davangerecivic.gov.in'));
$password = $argv[3] ?? 'Admin@12345';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Error: Invalid email address.\n");
    exit(1);
}

if (strlen($password) < 8) {
    fwrite(STDERR, "Error: Password must be at least 8 characters long.\n");
    exit(1);
}

try {
    $pdo = getDBConnection();
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        $upd = $pdo->prepare(
            "UPDATE users
             SET full_name = ?, password_hash = ?, role = 'admin',
                 approval_status = 'approved', account_status = 'active', updated_at = NOW()
             WHERE id = ?"
        );
        $upd->execute([$fullName, $hash, $existing['id']]);
        echo "Administrator account updated successfully for: {$email}\n";
    } else {
        $ins = $pdo->prepare(
            "INSERT INTO users (full_name, email, phone, password_hash, role, employee_id, designation, approval_status, account_status)
             VALUES (?, ?, '08192234100', ?, 'admin', 'DVG-ADM-001', 'System Administrator', 'approved', 'active')"
        );
        $ins->execute([$fullName, $email, $hash]);
        echo "Administrator account created successfully for: {$email}\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Database error: ' . $e->getMessage() . "\n");
    exit(1);
}
