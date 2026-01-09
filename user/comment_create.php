<?php
// /user/comment_create.php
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
$uid = (int)($_SESSION['user_id'] ?? 0);

// ✅ 현재 comments 스키마에 맞춰 content 사용
$content = trim((string)($_POST['content'] ?? ''));

if ($post_id <= 0 || $content === '') {
  $_SESSION['flash'] = '댓글 내용을 입력해 주세요.';
  header('Location: /user/post.php?post_id=' . $post_id);
  exit;
}

if (mb_strlen($content) > 1000) {
  $_SESSION['flash'] = '댓글은 1000자 이내로 작성해 주세요.';
  header('Location: /user/post.php?post_id=' . $post_id);
  exit;
}

$pdo->beginTransaction();
try {
  // comments: (post_id, user_id, content, visibility, is_deleted, created_at, updated_at)
  // visibility 기본값 PUBLIC, is_deleted 기본값 0 이면 아래 INSERT만으로 충분
  $stmt = $pdo->prepare("
    INSERT INTO comments (post_id, user_id, content)
    VALUES (:pid, :uid, :content)
  ");
  $stmt->execute([':pid' => $post_id, ':uid' => $uid, ':content' => $content]);

  // posts.comment_count 증가
  $pdo->prepare("UPDATE posts SET comment_count = comment_count + 1 WHERE post_id=:pid")->execute([':pid' => $post_id]);

  $pdo->commit();
  header('Location: /user/post.php?post_id=' . $post_id);
  exit;

} catch (PDOException $e) {
  $pdo->rollBack();
  $_SESSION['flash'] = '댓글 저장 실패: ' . $e->getMessage();
  header('Location: /user/post.php?post_id=' . $post_id);
  exit;
}
