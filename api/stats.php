<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$pdo = getDBConnection();

$total    = (int)$pdo->query('SELECT COUNT(*) FROM complaints')->fetchColumn();
$resolved = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('resolved','closed')")->fetchColumn();
$active   = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('submitted','under_review','assigned','in_progress')")->fetchColumn();
$citizens = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'citizen' AND account_status = 'active'")->fetchColumn();

jsonResponse([
    'success' => true,
    'data'    => [
        'total_complaints' => $total,
        'resolved'         => $resolved,
        'active'           => $active,
        'citizens'         => $citizens,
        'resolution_rate'  => $total > 0 ? round(($resolved / $total) * 100, 1) : 0,
        'updated_at'       => date('c'),
    ],
]);
