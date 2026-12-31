<?php
/**
 * Davangere Smart Civic System
 * Database & Application Configuration (PDO)
 */

declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Davangere Smart Civic System');
    define('APP_SUBTITLE', 'Smart Civic Complaint Management System');
    define('APP_SHORT_NAME', 'DSCS');
    define('APP_CITY', 'Davangere, Karnataka');
    define('APP_VERSION', '1.0.0');
}

// Configure timezone
date_default_timezone_set('Asia/Kolkata');

// Database credentials (override via environment variables in production)
define('DB_HOST', getenv('DSCS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DSCS_DB_PORT') ?: '3306');
define('DB_NAME', getenv('DSCS_DB_NAME') ?: 'davangere_smart_civic');
define('DB_USER', getenv('DSCS_DB_USER') ?: 'root');
define('DB_PASS', getenv('DSCS_DB_PASS') !== false ? getenv('DSCS_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Root filesystem path
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_SIZE_BYTES', 5 * 1024 * 1024); // 5 MB

// Dynamic base URL detection (works in /davangere-smart-civic/, /smart_civic_complain/, or /)
if (!defined('BASE_URL')) {
    $docRoot   = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';
    $appRootFs = str_replace('\\', '/', realpath(APP_ROOT) ?: APP_ROOT);
    $baseUrl   = '';

    if ($docRoot !== '' && strpos(strtolower($appRootFs), strtolower($docRoot)) === 0) {
        $baseUrl = rtrim(substr($appRootFs, strlen($docRoot)), '/');
    } elseif (!empty($_SERVER['SCRIPT_NAME'])) {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $scriptDir = preg_replace('#/(citizen|admin|department|field|api|includes|config|database)$#', '', $scriptDir) ?? $scriptDir;
        $baseUrl   = rtrim($scriptDir, '/');
    }

    define('BASE_URL', $baseUrl);
}

/**
 * Return a shared PDO database connection.
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET time_zone = '+05:30'");
    } catch (PDOException $e) {
        error_log('[DSCS DB ERROR] ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            throw $e;
        }
        http_response_code(500);
        die(
            '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Database Connection Error</title>'
            . '<style>body{font-family:Inter,system-ui,sans-serif;background:#F5F8FC;color:#172B4D;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}'
            . '.box{max-width:540px;background:#fff;border-radius:16px;padding:32px;box-shadow:0 12px 32px rgba(16,42,67,.1);border-top:4px solid #1769AA;}'
            . 'h1{font-size:20px;margin:0 0 10px;color:#102A43;}p{line-height:1.6;color:#486581;font-size:14px;}'
            . 'code{background:#EDF2F7;padding:2px 6px;border-radius:4px;font-size:13px;color:#102A43;}</style></head><body>'
            . '<div class="box"><h1>Unable to Connect to Database</h1>'
            . '<p>Please ensure MySQL Server is running in XAMPP/WAMP and that <code>database/database.sql</code> has been imported into database <code>'
            . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>'
            . '<p>Check your connection settings in <code>config/database.php</code>.</p></div></body></html>'
        );
    }

    return $pdo;
}
