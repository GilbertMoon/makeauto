<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$conn = db_connect();

$sql = "SELECT id, content, created_at FROM messages ORDER BY id DESC";
$result = $conn->query($sql);

$flash = flash_get();
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Message Board</title>
  <?php include __DIR__ . '/style.php'; ?>
</head>
<body>
  <div class="container">
    <div class="topbar">
      <div>
        <h1>Message Board</h1>
        <p class="sub">InfinityFree + PHP(mysqli) + MySQL CRUD 예제</p>
      </div>
      <div>
        <a class="btn" href="create.php">+ 새 글쓰기</a>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="flash <?php echo ($flash['type'] === 'err') ? 'err' : 'ok'; ?>">
        <?php echo h($flash['message']); ?>
      </div>
    <?php endif; ?>

    <div class="list">
      <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <div class="item">
            <div class="content"><?php echo h($row['content']); ?></div>
            <div class="meta">
              <span>#<?php echo (int)$row['id']; ?></span>
              <span><?php echo h($row['created_at']); ?></span>
            </div>
            <div class="actions">
              <a class="btn" href="edit.php?id=<?php echo (int)$row['id']; ?>">수정</a>

              <form method="post" action="delete.php" onsubmit="return confirm('정말 삭제할까요?');">
                <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>" />
                <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>" />
                <button class="btn danger" type="submit">삭제</button>
              </form>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="item">
          <p>데이터가 없습니다. 상단의 <b>새 글쓰기</b>로 첫 글을 작성해보세요.</p>
        </div>
      <?php endif; ?>
    </div>

    <div class="footer">
      팁: messages 테이블이 없다면 <b>schema.sql</b>을 참고해 phpMyAdmin에서 생성하세요.
    </div>
  </div>
</body>
</html>
<?php
$conn->close();
?>
