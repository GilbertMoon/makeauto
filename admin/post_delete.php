<?php
// /admin/post_delete.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /admin/posts.php');
  exit;
}

if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
  $_SESSION['flash'] = '요청이 올바르지 않습니다.';
  header('Location: /admin/posts.php');
  exit;
}

$post_id = (int)($_POST['post_id'] ?? 0);
if ($post_id <= 0) {
  $_SESSION['flash'] = '요청 값이 올바르지 않습니다.';
  header('Location: /admin/posts.php');
  exit;
}

$pdo = db();
$stmt = $pdo->prepare("
  UPDATE posts
  SET is_deleted=1, deleted_at=NOW()
  WHERE post_id=:id AND is_deleted=0
");
$stmt->execute([':id' => $post_id]);

$_SESSION['flash'] = '게시글이 삭제 처리되었습니다.';
header('Location: /admin/posts.php');
exit;
