<?php
// /lib/auth.php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function app_config(): array
{
  return require __DIR__ . '/../config/config.php';
}

function start_secure_session(): void
{
  $cfg = app_config();
  $secure = (bool)($cfg['session']['cookie_secure'] ?? false);
  $samesite = (string)($cfg['session']['cookie_samesite'] ?? 'Lax');

  if (session_status() === PHP_SESSION_ACTIVE) return;

  // PHP 7.3+ 기준
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => $samesite,
  ]);

  session_start();
}

function csrf_token(): string
{
  start_secure_session();
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
  }
  return (string)$_SESSION['csrf'];
}

function csrf_verify(string $token): bool
{
  start_secure_session();
  return isset($_SESSION['csrf']) && hash_equals((string)$_SESSION['csrf'], $token);
}

function login_admin(string $email, string $password): array
{
  $email = trim(mb_strtolower($email));
  if ($email === '' || $password === '') {
    return ['ok' => false, 'message' => '이메일과 비밀번호를 입력하세요.'];
  }

  $pdo = db();
  $stmt = $pdo->prepare("
    SELECT user_id, email, password_hash, role, status
    FROM users
    WHERE email = :email
    LIMIT 1
  ");
  $stmt->execute([':email' => $email]);
  $user = $stmt->fetch();

  if (!$user) {
    return ['ok' => false, 'message' => '로그인 정보가 올바르지 않습니다.'];
  }

  if (!password_verify($password, (string)$user['password_hash'])) {
    return ['ok' => false, 'message' => '로그인 정보가 올바르지 않습니다.'];
  }

  if ($user['status'] !== 'ACTIVE') {
    return ['ok' => false, 'message' => '승인되지 않았거나 사용중지된 계정입니다.'];
  }

  if ($user['role'] !== 'ADMIN') {
    return ['ok' => false, 'message' => '관리자 권한이 없습니다.'];
  }

  // 세션 고정 공격 방지
  start_secure_session();
  session_regenerate_id(true);

  $_SESSION['admin'] = [
    'user_id' => (int)$user['user_id'],
    'email' => (string)$user['email'],
    'role' => (string)$user['role'],
    'status' => (string)$user['status'],
    'logged_in_at' => time(),
  ];

  // last_login_at 업데이트(선택)
  $upd = $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE user_id = :id");
  $upd->execute([':id' => (int)$user['user_id']]);

  return ['ok' => true, 'message' => 'OK'];
}

function admin_user(): ?array
{
  start_secure_session();
  return $_SESSION['admin'] ?? null;
}

function is_admin_logged_in(): bool
{
  $a = admin_user();
  return is_array($a)
    && ($a['role'] ?? '') === 'ADMIN'
    && ($a['status'] ?? '') === 'ACTIVE'
    && !empty($a['user_id']);
}

function admin_logout(): void
{
  start_secure_session();
  unset($_SESSION['admin']);

  // 세션 전체 파기(원하면 전체 로그아웃)
  session_destroy();
}
