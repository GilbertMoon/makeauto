<?php
// /user/logout.php
declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
start_secure_session();

unset($_SESSION['user_id'], $_SESSION['user_role']);
header('Location: /user/login.php');
exit;
