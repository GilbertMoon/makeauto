<?php
// /admin/login_process.php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /admin/login.php');
  exit;
}

$csrf = (string)($_POST['csrf'] ?? '');
if (!csrf_verify($csrf)) {
  $_SESSION['login_error'] = '요청이 올바르지 않습니다. 다시 시도하세요.';
  header('Location: /admin/login.php');
  exit;
}

$email = (string)($_POST['email'] ?? '');
$password = (string)($_POST['password'] ?? '');

$result = login_admin($email, $password);

if (!$result['ok']) {
  $_SESSION['login_error'] = $result['message'] ?? '로그인에 실패했습니다.';
  header('Location: /admin/login.php');
  exit;
}

// 원래 가려던 곳이 있으면 그쪽으로
$cfg = app_config();
$redirect = $_SESSION['redirect_after_login'] ?? $cfg['admin_home'];
unset($_SESSION['redirect_after_login']);

header('Location: ' . $redirect);
exit;
