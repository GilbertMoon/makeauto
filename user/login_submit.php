<?php
// /user/login_submit.php
declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /user/login.php');
  exit;
}
if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
  $_SESSION['flash'] = '요청이 올바르지 않습니다.';
  header('Location: /user/login.php');
  exit;
}

$email = strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');

$pdo = db();

$stmt = $pdo->prepare("SELECT user_id, email, password_hash, role, status FROM users WHERE email = :email LIMIT 1");
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

if (!$user || empty($user['password_hash']) || !password_verify($password, (string)$user['password_hash'])) {
  $_SESSION['flash'] = '이메일 또는 비밀번호가 올바르지 않습니다.';
  header('Location: /user/login.php');
  exit;
}

$status = (string)$user['status'];
if ($status !== 'ACTIVE') {
  if ($status === 'PENDING') $_SESSION['flash'] = '관리자 승인 대기 상태입니다.';
  else $_SESSION['flash'] = '현재 로그인할 수 없는 상태입니다.';
  header('Location: /user/login.php');
  exit;
}

// ✅ 세션 저장 (관리자와 공존 가능하도록 단순 키)
$_SESSION['user_id'] = (int)$user['user_id'];
$_SESSION['user_role'] = (string)$user['role'];

header('Location: /user/home.php');
exit;
