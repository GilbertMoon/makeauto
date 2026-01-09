<?php
// /admin/logout.php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

admin_logout();

$cfg = app_config();
header('Location: ' . $cfg['admin_login']);
exit;
