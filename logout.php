<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

logoutUser(true);
startSecureSession();
setFlash('success', 'You have been signed out securely.');
redirect('login.php');
