<?php
// /user/signup_submit.php
declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /user/signup.php');
  exit;
}
if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
  $_SESSION['flash'] = '요청이 올바르지 않습니다.';
  header('Location: /user/signup.php');
  exit;
}

$email = strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $_SESSION['flash'] = '이메일 형식이 올바르지 않습니다.';
  header('Location: /user/signup.php');
  exit;
}
if (mb_strlen($password) < 6) {
  $_SESSION['flash'] = '비밀번호는 6자 이상으로 입력해 주세요.';
  header('Location: /user/signup.php');
  exit;
}

$pdo = db();

// 중복 체크
$stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
$stmt->execute([':email' => $email]);
if ($stmt->fetch()) {
  $_SESSION['flash'] = '이미 가입된 이메일입니다.';
  header('Location: /user/signup.php');
  exit;
}

// status 기본값: PENDING (관리자 승인 전)
$hash = password_hash($password, PASSWORD_DEFAULT);

try {
  $stmt = $pdo->prepare("
    INSERT INTO users (email, password_hash, role, status, created_at)
    VALUES (:email, :hash, 'USER', 'PENDING', NOW())
  ");
  $stmt->execute([':email' => $email, ':hash' => $hash]);

  $_SESSION['flash_ok'] = '가입 신청이 완료되었습니다. 관리자 승인 후 로그인 가능합니다.';
  header('Location: /user/login.php');
  exit;

} catch (PDOException $e) {
  $_SESSION['flash'] = '가입 실패: ' . $e->getMessage();
  header('Location: /user/signup.php');
  exit;
}
