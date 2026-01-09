<?php
// /user/comment_delete.php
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
$comment_id = (int)($_POST['comment_id'] ?? 0);
$uid = (int)($_SESSION['user_id'] ?? 0);

if ($post_id <= 0 || $comment_id <= 0) {
  header('Location: /user/home.php');
  exit;
}

$pdo->beginTransaction();
try {
  // 내 댓글만 삭제 가능 + 삭제되지 않은 댓글만
  $stmt = $pdo->prepare("
    SELECT comment_id
    FROM comments
    WHERE comment_id = :cid
      AND post_id = :pid
      AND user_id = :uid
      AND is_deleted = 0
    LIMIT 1
  ");
  $stmt->execute([':cid'=>$comment_id, ':pid'=>$post_id, ':uid'=>$uid]);

  if (!$stmt->fetch()) {
    $pdo->rollBack();
    $_SESSION['flash'] = '삭제할 수 없습니다.';
    header('Location: /user/post.php?post_id=' . $post_id);
    exit;
  }

  // 소프트 삭제
  $pdo->prepare("
    UPDATE comments
    SET is_deleted = 1, deleted_at = NOW()
    WHERE comment_id = :cid
  ")->execute([':cid'=>$comment_id]);

  // posts.comment_count 감소
  $pdo->prepare("UPDATE posts SET comment_count = GREATEST(comment_count - 1, 0) WHERE post_id=:pid")->execute([':pid'=>$post_id]);

  $pdo->commit();
  header('Location: /user/post.php?post_id=' . $post_id);
  exit;

} catch (PDOException $e) {
  $pdo->rollBack();
  $_SESSION['flash'] = '삭제 실패: ' . $e->getMessage();
  header('Location: /user/post.php?post_id=' . $post_id);
  exit;
}
