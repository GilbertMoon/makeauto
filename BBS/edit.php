<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$conn = db_connect();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    die('잘못된 접근입니다.');
}

$error = '';
$content = '';

// 기존 글 로드
$stmt = $conn->prepare('SELECT content, created_at FROM messages WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$row) {
    http_response_code(404);
    die('해당 글을 찾을 수 없습니다.');
}

$content = (string)$row['content'];
$created_at = (string)$row['created_at'];

if (is_post()) {
    csrf_verify();

    $newContent = trim($_POST['content'] ?? '');

    if ($newContent === '') {
        $error = '내용을 입력해 주세요.';
    } elseif (mb_strlen($newContent, 'UTF-8') > 2000) {
        $error = '내용이 너무 깁니다. (최대 2000자)';
    } else {
        $stmt = $conn->prepare('UPDATE messages SET content = ? WHERE id = ?');
        if (!$stmt) {
            $error = 'UPDATE 준비 실패: ' . h($conn->error);
        } else {
            $stmt->bind_param('si', $newContent, $id);
            if ($stmt->execute()) {
                flash_set('글이 수정되었습니다.');
                $stmt->close();
                $conn->close();
                redirect('index.php');
            } else {
                $error = '수정 실패: ' . h($stmt->error);
                $stmt->close();
            }
        }
    }

    $content = $newContent;
}
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>글 수정</title>
  <?php include __DIR__ . '/style.php'; ?>
</head>
<body>
  <div class="container">
    <div class="topbar">
      <div>
        <h1>글 수정</h1>
        <p class="sub">#<?php echo (int)$id; ?> · <?php echo h($created_at); ?></p>
      </div>
      <div>
        <a class="btn" href="index.php">목록으로</a>
      </div>
    </div>

    <?php if ($error): ?>
      <div class="flash err"><?php echo h($error); ?></div>
    <?php endif; ?>

    <form method="post" action="edit.php">
      <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>" />
      <input type="hidden" name="id" value="<?php echo (int)$id; ?>" />

      <div class="field">
        <textarea name="content"><?php echo h($content); ?></textarea>
        <div class="hint">최대 2000자. (줄바꿈 가능)</div>
      </div>

      <div class="field" style="margin-top:14px;">
        <button class="btn" type="submit">저장</button>
        <a class="btn" href="index.php">취소</a>
      </div>
    </form>
  </div>
</body>
</html>
<?php $conn->close(); ?>
