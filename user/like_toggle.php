<?php
// /user/like_toggle.php
declare(strict_types=1);

require_once __DIR__ . '/require_login.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

$pdo = db();
require_login();
start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /user/home.php');
  exit;
}
if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
  $_SESSION['flash'] = '요청이 올바르지 않습니다.';
  header('Location: /user/home.php');
  exit;
}

$post_id = (int)($_POST['post_id'] ?? 0);
$uid = (int)$_SESSION['user_id'];

if ($post_id <= 0) {
  header('Location: /user/home.php');
  exit;
}

$pdo->beginTransaction();
try {
  // 이미 좋아요가 있나?
  $chk = $pdo->prepare("SELECT 1 FROM post_likes WHERE post_id=:pid AND user_id=:uid LIMIT 1");
  $chk->execute([':pid' => $post_id, ':uid' => $uid]);
  $liked = (bool)$chk->fetchColumn();

  if ($liked) {
    $pdo->prepare("DELETE FROM post_likes WHERE post_id=:pid AND user_id=:uid")->execute([':pid'=>$post_id, ':uid'=>$uid]);
    $pdo->prepare("UPDATE posts SET like_count = GREATEST(like_count - 1, 0) WHERE post_id=:pid")->execute([':pid'=>$post_id]);
  } else {
    $pdo->prepare("INSERT INTO post_likes (post_id, user_id) VALUES (:pid, :uid)")->execute([':pid'=>$post_id, ':uid'=>$uid]);
    $pdo->prepare("UPDATE posts SET like_count = like_count + 1 WHERE post_id=:pid")->execute([':pid'=>$post_id]);
  }

  $pdo->commit();
  header('Location: /user/post.php?post_id=' . $post_id);
  exit;

} catch (PDOException $e) {
  $pdo->rollBack();
  $_SESSION['flash'] = '처리 실패: ' . $e->getMessage();
  header('Location: /user/post.php?post_id=' . $post_id);
  exit;
}
