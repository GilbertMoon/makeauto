<?php
// /user/interests_save.php
declare(strict_types=1);

require_once __DIR__ . '/require_login.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

$pdo = db();
require_login();
start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /user/interests.php');
  exit;
}
if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
  $_SESSION['flash'] = '요청이 올바르지 않습니다.';
  header('Location: /user/interests.php');
  exit;
}

$uid = (int)$_SESSION['user_id'];
$ids = $_POST['category_ids'] ?? [];
$ids = array_values(array_unique(array_map('intval', is_array($ids) ? $ids : [])));
$ids = array_filter($ids, fn($v) => $v > 0);

$pdo->beginTransaction();
try {
  $pdo->prepare("DELETE FROM user_interest_categories WHERE user_id = :uid")->execute([':uid' => $uid]);

  if (count($ids) > 0) {
    $ins = $pdo->prepare("INSERT INTO user_interest_categories (user_id, category_id) VALUES (:uid, :cid)");
    foreach ($ids as $cid) {
      $ins->execute([':uid' => $uid, ':cid' => $cid]);
    }
  }

  $pdo->commit();
  header('Location: /user/home.php');
  exit;

} catch (PDOException $e) {
  $pdo->rollBack();
  $_SESSION['flash'] = '저장 실패: ' . $e->getMessage();
  header('Location: /user/interests.php');
  exit;
}
