<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$conn = db_connect();

$content = '';
$error = '';

if (is_post()) {
    csrf_verify();

    $content = trim($_POST['content'] ?? '');

    if ($content === '') {
        $error = '내용을 입력해 주세요.';
    } elseif (mb_strlen($content, 'UTF-8') > 2000) {
        $error = '내용이 너무 깁니다. (최대 2000자)';
    } else {
        $stmt = $conn->prepare('INSERT INTO messages (content, created_at) VALUES (?, NOW())');
        if (!$stmt) {
            $error = 'INSERT 준비 실패: ' . h($conn->error);
        } else {
            $stmt->bind_param('s', $content);
            if ($stmt->execute()) {
                flash_set('글이 등록되었습니다.');
                $stmt->close();
                $conn->close();
                redirect('index.php');
            } else {
                $error = '등록 실패: ' . h($stmt->error);
                $stmt->close();
            }
        }
    }
}
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>새 글쓰기</title>
  <?php include __DIR__ . '/style.php'; ?>
</head>
<body>
  <div class="container">
    <div class="topbar">
      <div>
        <h1>새 글쓰기</h1>
        <p class="sub">내용을 입력하고 저장하세요.</p>
      </div>
      <div>
        <a class="btn" href="index.php">목록으로</a>
      </div>
    </div>

    <?php if ($error): ?>
      <div class="flash err"><?php echo h($error); ?></div>
    <?php endif; ?>

    <form method="post" action="create.php">
      <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>" />

      <div class="field">
        <textarea name="content" placeholder="내용을 입력하세요..."><?php echo h($content); ?></textarea>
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
