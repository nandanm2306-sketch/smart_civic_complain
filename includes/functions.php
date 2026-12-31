<?php
/**
 * Davangere Smart Civic System
 * Shared Helper, Security, Upload, Notification & Validation Functions
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Start a hardened PHP session once per request.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('DSCS_SESSID');
    session_start();

    // Idle timeout (45 minutes)
    $timeout = 2700;
    if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > $timeout) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['flash'][] = [
            'type'    => 'warning',
            'message' => 'Your session expired due to inactivity. Please log in again.',
        ];
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Escape string safely for HTML output (XSS protection).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate an application URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return (BASE_URL !== '' ? BASE_URL : '') . '/' . $clean;
}

/**
 * Redirect cleanly and exit.
 */
function redirect(string $path): never
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

/**
 * Flash message helpers.
 */
function setFlash(string $type, string $message): void
{
    startSecureSession();
    $_SESSION['flash'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlashes(): array
{
    startSecureSession();
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * CSRF Token Generation & Verification.
 */
function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(?string $token = null): bool
{
    startSecureSession();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $submitted    = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

    if ($sessionToken === '' || !is_string($submitted) || $submitted === '') {
        return false;
    }
    return hash_equals($sessionToken, $submitted);
}

function requireValidCsrf(): void
{
    if (!verifyCsrf()) {
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'Security token expired or invalid. Please refresh the page.'], 403);
        }
        setFlash('danger', 'Security token mismatch. Please try submitting the form again.');
        $back = $_SERVER['HTTP_REFERER'] ?? url('index.php');
        header('Location: ' . $back);
        exit;
    }
}

/**
 * Detect AJAX / Fetch JSON requests.
 */
function isAjaxRequest(): bool
{
    return (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && str_contains(strtolower($_SERVER['HTTP_ACCEPT']), 'application/json'));
}

function jsonResponse(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Retrieve client IP address safely.
 */
function getClientIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return substr((string)$ip, 0, 45);
}

/**
 * Format dates consistently.
 */
function formatDate(?string $datetime, string $format = 'd M Y'): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '—';
}

function formatDateTime(?string $datetime): string
{
    return formatDate($datetime, 'd M Y, h:i A');
}

function timeAgo(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return '—';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $m = (int)floor($diff / 60);
        return $m . ' min' . ($m === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 86400) {
        $h = (int)floor($diff / 3600);
        return $h . ' hour' . ($h === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 604800) {
        $d = (int)floor($diff / 86400);
        return $d . ' day' . ($d === 1 ? '' : 's') . ' ago';
    }
    return date('d M Y', $ts);
}

/**
 * Status & Priority display helpers.
 */
function statusLabel(string $status): string
{
    return match ($status) {
        'submitted'          => 'Submitted',
        'under_review'       => 'Under Review',
        'assigned'           => 'Assigned',
        'in_progress'        => 'In Progress',
        'evidence_submitted' => 'Evidence Submitted',
        'resolved'           => 'Resolved',
        'closed'             => 'Closed',
        'rejected'           => 'Rejected',
        'accepted'           => 'Accepted',
        'completed'          => 'Completed',
        'returned'           => 'Returned',
        'pending'            => 'Pending',
        'approved'           => 'Approved',
        'active'             => 'Active',
        'inactive'           => 'Inactive',
        default              => ucwords(str_replace('_', ' ', $status)),
    };
}

function statusBadge(string $status): string
{
    $class = match ($status) {
        'submitted'          => 'badge-submitted',
        'under_review'       => 'badge-review',
        'assigned'           => 'badge-assigned',
        'accepted'           => 'badge-assigned',
        'in_progress'        => 'badge-progress',
        'evidence_submitted' => 'badge-review',
        'resolved', 'completed', 'approved', 'active' => 'badge-success',
        'closed'             => 'badge-closed',
        'rejected', 'returned', 'inactive' => 'badge-danger',
        'pending'            => 'badge-warning',
        default              => 'badge-neutral',
    };
    return '<span class="badge ' . $class . '">' . e(statusLabel($status)) . '</span>';
}

function priorityBadge(string $priority): string
{
    $class = match ($priority) {
        'critical' => 'priority-critical',
        'high'     => 'priority-high',
        'medium'   => 'priority-medium',
        'low'      => 'priority-low',
        default    => 'priority-medium',
    };
    return '<span class="priority-pill ' . $class . '"><i class="fa-solid fa-flag"></i> ' . e(ucfirst($priority)) . '</span>';
}

function roleLabel(string $role): string
{
    return match ($role) {
        'citizen'            => 'Citizen',
        'admin'              => 'Administrator',
        'department_officer' => 'Department Officer',
        'field_officer'      => 'Field Officer',
        default              => ucwords(str_replace('_', ' ', $role)),
    };
}

/**
 * Valid complaint status transitions (enforced server-side).
 */
function canTransitionComplaintStatus(string $from, string $to, string $role): bool
{
    if ($from === $to) {
        return true;
    }

    $matrix = [
        'submitted'    => ['under_review', 'assigned', 'rejected'],
        'under_review' => ['assigned', 'rejected'],
        'assigned'     => ['in_progress', 'resolved', 'assigned', 'rejected'],
        'in_progress'  => ['resolved', 'assigned'],
        'resolved'     => ['closed', 'in_progress'],
        'closed'       => [],
        'rejected'     => ['under_review'],
    ];

    if (!in_array($to, $matrix[$from] ?? [], true)) {
        return false;
    }

    return match ($role) {
        'admin'              => true,
        'department_officer' => in_array($to, ['under_review', 'assigned', 'in_progress', 'resolved', 'closed'], true),
        'field_officer'      => in_array($to, ['in_progress'], true),
        default              => false,
    };
}

/**
 * Update complaint status with full audit history & notification.
 */
function recordComplaintStatusChange(
    PDO $pdo,
    int $complaintId,
    string $newStatus,
    int $userId,
    string $role,
    string $remarks = '',
    ?string $resolutionSummary = null
): bool {
    $stmt = $pdo->prepare('SELECT status, citizen_id, complaint_code FROM complaints WHERE id = ? LIMIT 1');
    $stmt->execute([$complaintId]);
    $complaint = $stmt->fetch();

    if (!$complaint) {
        return false;
    }

    $oldStatus = (string)$complaint['status'];
    if (!canTransitionComplaintStatus($oldStatus, $newStatus, $role)) {
        return false;
    }

    $fields = ['status = ?', 'updated_at = NOW()'];
    $params = [$newStatus];

    if ($newStatus === 'resolved') {
        $fields[] = 'resolved_at = NOW()';
        if ($resolutionSummary !== null && trim($resolutionSummary) !== '') {
            $fields[] = 'resolution_summary = ?';
            $params[] = trim($resolutionSummary);
        }
    } elseif ($newStatus === 'closed') {
        $fields[] = 'closed_at = NOW()';
    }

    $params[] = $complaintId;
    $upd = $pdo->prepare('UPDATE complaints SET ' . implode(', ', $fields) . ' WHERE id = ?');
    $upd->execute($params);

    $hist = $pdo->prepare(
        'INSERT INTO complaint_status_history (complaint_id, old_status, new_status, changed_by, changed_by_role, remarks, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())'
    );
    $hist->execute([$complaintId, $oldStatus, $newStatus, $userId, $role, $remarks !== '' ? $remarks : ('Status updated to ' . statusLabel($newStatus))]);

    // Notify citizen if status actually changed
    if ($oldStatus !== $newStatus) {
        $citStmt = $pdo->prepare('SELECT user_id FROM citizens WHERE id = ? LIMIT 1');
        $citStmt->execute([$complaint['citizen_id']]);
        $citUserId = $citStmt->fetchColumn();
        if ($citUserId) {
            $type = match ($newStatus) {
                'resolved', 'closed' => 'success',
                'rejected'           => 'danger',
                'in_progress'        => 'info',
                default              => 'info',
            };
            createNotification(
                $pdo,
                (int)$citUserId,
                $complaintId,
                'Complaint ' . statusLabel($newStatus),
                sprintf('Complaint %s is now %s. %s', $complaint['complaint_code'], statusLabel($newStatus), $remarks),
                $type
            );
        }
    }

    return true;
}

/**
 * Generate next unique complaint code: DVG-YYYY-NNNN
 */
function generateComplaintCode(PDO $pdo): string
{
    $year   = date('Y');
    $prefix = "DVG-{$year}-";
    $stmt   = $pdo->prepare('SELECT complaint_code FROM complaints WHERE complaint_code LIKE ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();

    $next = 1;
    if (is_string($last) && str_starts_with($last, $prefix)) {
        $num = (int)substr($last, strlen($prefix));
        $next = $num + 1;
    }

    do {
        $code = $prefix . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
        $chk  = $pdo->prepare('SELECT 1 FROM complaints WHERE complaint_code = ? LIMIT 1');
        $chk->execute([$code]);
        if (!$chk->fetchColumn()) {
            return $code;
        }
        $next++;
    } while (true);
}

/**
 * Create an in-app notification record.
 */
function createNotification(PDO $pdo, int $userId, ?int $complaintId, string $title, string $message, string $type = 'info'): void
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, complaint_id, title, message, type) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $complaintId, substr($title, 0, 160), $message, $type]);
    } catch (Throwable $e) {
        error_log('[DSCS NOTIF ERROR] ' . $e->getMessage());
    }
}

/**
 * Record an audit activity log entry.
 */
function logActivity(PDO $pdo, ?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
{
    try {
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'CLI'), 0, 255);
        $stmt = $pdo->prepare(
            'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $action, $entityType, $entityId, $details, getClientIp(), $ua]);
    } catch (Throwable $e) {
        error_log('[DSCS LOG ERROR] ' . $e->getMessage());
    }
}

/**
 * Fetch a system setting value from MySQL.
 */
function getSetting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $pdo = getDBConnection();
            $rows = $pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll();
            foreach ($rows as $row) {
                $cache[$row['setting_key']] = (string)($row['setting_value'] ?? '');
            }
        } catch (Throwable) {
            // Fallback to default
        }
    }
    return $cache[$key] ?? $default;
}

/**
 * Securely validate and save an uploaded image file.
 * Returns array with file metadata on success, or ['error' => '...'] on failure.
 */
function handleImageUpload(array $file, string $subFolder = 'complaint-evidence', ?int $maxMb = null): array
{
    $allowedFolders = ['complaint-evidence', 'completion-evidence', 'profiles'];
    if (!in_array($subFolder, $allowedFolders, true)) {
        return ['error' => 'Invalid upload target directory.'];
    }

    if (!isset($file['error']) || is_array($file['error'])) {
        return ['error' => 'Invalid file upload payload.'];
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['empty' => true];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded file exceeds maximum allowed size.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded. Please try again.',
            default => 'File upload failed with error code ' . (int)$file['error'] . '.',
        }];
    }

    $maxBytes = ($maxMb !== null ? $maxMb : (int)getSetting('max_upload_mb', '5')) * 1024 * 1024;
    if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
        return ['error' => 'File must be smaller than ' . round($maxBytes / (1024 * 1024), 1) . ' MB.'];
    }

    $tmpPath = (string)$file['tmp_name'];
    if (!is_uploaded_file($tmpPath)) {
        return ['error' => 'Security check failed for uploaded file.'];
    }

    // Strict MIME verification via finfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string)$finfo->file($tmpPath);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!array_key_exists($mime, $allowedMimes)) {
        return ['error' => 'Only JPG, PNG, and WEBP image photographs are permitted.'];
    }

    // Verify real image dimensions
    if (@getimagesize($tmpPath) === false) {
        return ['error' => 'Uploaded file is not a valid image photograph.'];
    }

    $ext        = $allowedMimes[$mime];
    $safeName   = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $targetDir  = UPLOAD_ROOT . DIRECTORY_SEPARATOR . $subFolder;

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['error' => 'Upload directory could not be created.'];
    }

    $destPath = $targetDir . DIRECTORY_SEPARATOR . $safeName;
    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['error' => 'Could not save uploaded file to server storage.'];
    }

    @chmod($destPath, 0644);

    return [
        'success'       => true,
        'file_name'     => $safeName,
        'original_name' => substr(basename((string)$file['name']), 0, 200),
        'file_path'     => 'uploads/' . $subFolder . '/' . $safeName,
        'mime_type'     => $mime,
        'file_size'     => (int)$file['size'],
    ];
}

/**
 * Get unread notification count for current user.
 */
function getUnreadNotificationCount(int $userId): int
{
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    } catch (Throwable) {
        return 0;
    }
}

/**
 * Return dashboard route for a given role.
 */
function roleDashboardPath(string $role): string
{
    return match ($role) {
        'admin'              => 'admin/dashboard.php',
        'department_officer' => 'department/dashboard.php',
        'field_officer'      => 'field/dashboard.php',
        default              => 'citizen/dashboard.php',
    };
}
