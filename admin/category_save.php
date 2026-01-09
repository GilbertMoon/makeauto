<?php
// /admin/category_save.php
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
$code = trim((string)($_POST['code'] ?? ''));
$name_ko = trim((string)($_POST['name_ko'] ?? ''));
$sort_order = (int)($_POST['sort_order'] ?? 0);

if ($code === '' || $name_ko === '') {
  $_SESSION['flash'] = '코드/이름을 입력하세요.';
  header('Location: /admin/categories.php');
  exit;
}

$pdo = db();

try {
  if ($category_id > 0) {
    $stmt = $pdo->prepare("
      UPDATE categories
      SET code=:code, name_ko=:name, sort_order=:sort
      WHERE category_id=:id
    ");
    $stmt->execute([
      ':code' => $code,
      ':name' => $name_ko,
      ':sort' => $sort_order,
      ':id' => $category_id,
    ]);
    $_SESSION['flash'] = '카테고리가 수정되었습니다.';
  } else {
    $stmt = $pdo->prepare("
      INSERT INTO categories (code, name_ko, sort_order, is_active)
      VALUES (:code, :name, :sort, 1)
    ");
    $stmt->execute([
      ':code' => $code,
      ':name' => $name_ko,
      ':sort' => $sort_order,
    ]);
    $_SESSION['flash'] = '카테고리가 추가되었습니다.';
  }
} catch (PDOException $e) {
  $_SESSION['flash'] = '저장 실패(코드 중복 등): ' . $e->getMessage();
}

header('Location: /admin/categories.php');
exit;
