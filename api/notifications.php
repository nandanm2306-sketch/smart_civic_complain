<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$user = currentUser();
if (!$user) {
    jsonResponse(['success' => false, 'message' => 'Authentication required.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

if (!verifyCsrf()) {
    jsonResponse(['success' => false, 'message' => 'Invalid CSRF token.'], 403);
}

$pdo = getDBConnection();
$stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
$stmt->execute([(int)$user['id']]);

jsonResponse(['success' => true, 'updated' => $stmt->rowCount()]);
