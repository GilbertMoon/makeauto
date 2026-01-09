<?php
// /admin/category_toggle.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /admin/categories.php');
  exit;
}

if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
  $_SESSION['flash'] = '요청이 올바르지 않습니다.';
  header('Location: /admin/categories.php');
  exit;
}

$category_id = (int)($_POST['category_id'] ?? 0);
$to = (int)($_POST['to'] ?? 0);

if ($category_id <= 0 || !in_array($to, [0,1], true)) {
  $_SESSION['flash'] = '요청 값이 올바르지 않습니다.';
  header('Location: /admin/categories.php');
  exit;
}

$pdo = db();
$stmt = $pdo->prepare("UPDATE categories SET is_active=:to WHERE category_id=:id");
$stmt->execute([':to' => $to, ':id' => $category_id]);

$_SESSION['flash'] = ($to === 1) ? '카테고리가 활성화되었습니다.' : '카테고리가 비활성화되었습니다.';
header('Location: /admin/categories.php');
exit;
