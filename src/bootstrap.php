<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/utils/response.php';
require_once __DIR__ . '/middleware/auth.php';

$authServicePath = __DIR__ . '/services/AuthService.php';
if (is_file($authServicePath)) {
    require_once $authServicePath;
}

ensureSessionStarted();
