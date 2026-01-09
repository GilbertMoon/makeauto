<?php
// /admin/user_update.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /admin/users.php');
  exit;
}

if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
  $_SESSION['flash'] = '요청이 올바르지 않습니다.';
  header('Location: /admin/users.php');
  exit;
}

$user_id = (int)($_POST['user_id'] ?? 0);
$action = (string)($_POST['action'] ?? '');

if ($user_id <= 0 || !in_array($action, ['approve','suspend','activate'], true)) {
  $_SESSION['flash'] = '요청 값이 올바르지 않습니다.';
  header('Location: /admin/users.php');
  exit;
}

$pdo = db();

switch ($action) {
  case 'approve':
  case 'activate':
    $stmt = $pdo->prepare("UPDATE users SET status='ACTIVE' WHERE user_id=:id");
    $stmt->execute([':id' => $user_id]);
    $_SESSION['flash'] = '회원이 활성화되었습니다.';
    break;

  case 'suspend':
    $stmt = $pdo->prepare("UPDATE users SET status='SUSPENDED' WHERE user_id=:id");
    $stmt->execute([':id' => $user_id]);
    $_SESSION['flash'] = '회원이 중지되었습니다.';
    break;
}

header('Location: /admin/users.php?filter=all');
exit;
