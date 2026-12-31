<?php
/**
 * Davangere Smart Civic System
 * Authentication & Role-Based Authorization Guard
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

startSecureSession();

/**
 * Check if a user is authenticated.
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

/**
 * Fetch the currently authenticated user record from MySQL (fresh per request).
 */
function currentUser(): ?array
{
    static $cached = false;

    if ($cached !== false) {
        return $cached;
    }

    if (!isLoggedIn()) {
        $cached = null;
        return null;
    }

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare(
            'SELECT u.id, u.full_name, u.email, u.phone, u.role, u.department_id, u.employee_id,
                    u.designation, u.profile_image, u.approval_status, u.account_status,
                    u.last_login_at, u.created_at,
                    d.name AS department_name, d.code AS department_code,
                    c.id AS citizen_id, c.ward_number, c.area, c.address, c.pincode,
                    c.date_of_birth, c.gender
             FROM users u
             LEFT JOIN departments d ON d.id = u.department_id
             LEFT JOIN citizens c ON c.user_id = u.id
             WHERE u.id = ?
             LIMIT 1'
        );
        $stmt->execute([(int)$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;

        // Immediately invalidate if account was deactivated or unapproved
        if (!$user || $user['account_status'] !== 'active' || $user['approval_status'] !== 'approved') {
            logoutUser(false);
            $cached = null;
            return null;
        }

        // Sync role from DB (never trust session/client role blindly)
        $_SESSION['user_role'] = $user['role'];
        $cached = $user;
        return $cached;
    } catch (Throwable $e) {
        error_log('[DSCS AUTH ERROR] ' . $e->getMessage());
        $cached = null;
        return null;
    }
}

/**
 * Require login and optionally restrict to specific role(s).
 */
function requireRole(string|array $allowedRoles): array
{
    $user = currentUser();
    if (!$user) {
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'Authentication required.'], 401);
        }
        setFlash('warning', 'Please sign in to access this portal.');
        redirect('login.php');
    }

    $allowed = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    if (!in_array($user['role'], $allowed, true)) {
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'You do not have permission to perform this action.'], 403);
        }
        setFlash('danger', 'Access denied. You do not have permission to access that dashboard.');
        redirect(roleDashboardPath($user['role']));
    }

    return $user;
}

/**
 * Establish an authenticated session securely (with session ID regeneration).
 */
function loginUser(array $user): void
{
    startSecureSession();
    session_regenerate_id(true);

    $_SESSION['user_id']       = (int)$user['id'];
    $_SESSION['user_role']     = (string)$user['role'];
    $_SESSION['user_name']     = (string)$user['full_name'];
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token']    = bin2hex(random_bytes(32));

    try {
        $pdo = getDBConnection();
        $upd = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
        $upd->execute([(int)$user['id']]);
        logActivity($pdo, (int)$user['id'], 'login', 'user', (int)$user['id'], 'Signed in as ' . roleLabel((string)$user['role']));
    } catch (Throwable $e) {
        error_log('[DSCS LOGIN LOG ERROR] ' . $e->getMessage());
    }
}

/**
 * Destroy session securely.
 */
function logoutUser(bool $recordLog = true): void
{
    startSecureSession();
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    if ($recordLog && $userId) {
        try {
            $pdo = getDBConnection();
            logActivity($pdo, $userId, 'logout', 'user', $userId, 'User signed out.');
        } catch (Throwable) {
            // Ignore
        }
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }

    session_destroy();
}
