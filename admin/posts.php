<?php
// /user/post.php
declare(strict_types=1);

require_once __DIR__ . '/require_login.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

// 본문은 (1) 한글 번역본(ko_body) 또는 (2) 원문(original_body) 중 하나를 보여줍니다.
// 관리자 화면에서 DHTML 에디터로 저장한 HTML을 렌더링할 수 있도록,
// 출력 전에 최소한의 XSS 방어(위험 태그/속성 제거)를 적용합니다.
function sanitize_editor_html(string $html): string {
  $html = str_replace("\0", '', $html);
  $html = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\\1>#is', '', $html) ?? '';
  $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[\s\S]*?\'|[^\s>]+)/i', '', $html) ?? '';
  $html = preg_replace('/\s(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', ' $1="#"', $html) ?? '';
  $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><a><blockquote><pre><code><h1><h2><h3><h4><h5><h6><hr><span><div>';
  return strip_tags($html, $allowed);
}

function looks_like_html(string $text): bool {
  return (bool)preg_match('/<\s*(p|br|div|span|ul|ol|li|h[1-6]|blockquote|pre|code|a|strong|em|b|i|u|hr)\b/i', $text);
}

$pdo = db();
require_login();
require_interests($pdo);

$page_title = '글 보기';
$post_id = (int)($_GET['post_id'] ?? 0);
if ($post_id <= 0) {
  header('Location: /user/home.php');
  exit;
}

$uid = (int)($_SESSION['user_id'] ?? 0);

// 글 조회 (공개/삭제만 필터)
$stmt = $pdo->prepare("
  SELECT p.*,
         c.code AS category_code, c.name_ko AS category_name
  FROM posts p
  INNER JOIN categories c ON c.category_id = p.category_id
  WHERE p.post_id = :id AND p.is_deleted = 0 AND p.visibility = 'PUBLIC'
  LIMIT 1
");
$stmt->execute([':id' => $post_id]);
$post = $stmt->fetch();

if (!$post) {
  header('Location: /user/home.php');
  exit;
}

// 조회수 증가 (단순)
$pdo->prepare("UPDATE posts SET view_count = view_count + 1 WHERE post_id = :id")->execute([':id' => $post_id]);
$post['view_count'] = (int)($post['view_count'] ?? 0) + 1;

// 좋아요 여부
$stLike = $pdo->prepare("SELECT 1 FROM post_likes WHERE post_id=:pid AND user_id=:uid LIMIT 1");
$stLike->execute([':pid' => $post_id, ':uid' => $uid]);
$isLiked = (bool)$stLike->fetchColumn();

// 댓글 목록 (현재 comments 스키마: content, visibility, is_deleted)
$stC = $pdo->prepare("
  SELECT c.comment_id, c.user_id, c.content, c.created_at
  FROM comments c
  WHERE c.post_id = :pid
    AND c.is_deleted = 0
    AND c.visibility = 'PUBLIC'
  ORDER BY c.created_at ASC, c.comment_id ASC
");
$stC->execute([':pid' => $post_id]);
$comments = $stC->fetchAll();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/_layout_top.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 mb-0">글 보기</h1>
  <a class="btn btn-outline-secondary btn-sm" href="/user/home.php">목록</a>
</div>

<?php if ($flash): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <div class="text-muted small mb-2">
      <?= htmlspecialchars((string)($post['category_code'] ?? '')) ?> ·
      <?= htmlspecialchars((string)($post['original_published_at'] ?? $post['created_at'] ?? '')) ?> ·
      조회 <?= (int)($post['view_count'] ?? 0) ?>
    </div>

    <div class="fw-semibold fs-5 mb-3">
      <?= htmlspecialchars((string)(($post['ko_title'] ?? '') ?: ($post['original_title'] ?? '') ?: '(제목 없음)')) ?>
    </div>

    <?php if (!empty($post['thumbnail_url'])): ?>
      <img src="<?= htmlspecialchars((string)$post['thumbnail_url']) ?>" class="img-fluid rounded mb-3" alt="">
    <?php endif; ?>

    <div class="mb-3">
      <?php
        $body = (string)(($post['ko_body'] ?? '') ?: ($post['original_body'] ?? '') ?: '');
        if ($body === '') {
          echo '';
        } elseif (looks_like_html($body)) {
          echo sanitize_editor_html($body);
        } else {
          echo nl2br(htmlspecialchars($body));
        }
      ?>
    </div>

    <div class="d-flex align-items-center gap-2">
      <form method="post" action="/user/like_toggle.php">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="post_id" value="<?= (int)$post_id ?>">
        <button class="btn btn-outline-primary btn-sm" type="submit">
          <?= $isLiked ? '좋아요 취소' : '좋아요' ?>
        </button>
      </form>
      <div class="text-muted small">
        좋아요 <?= (int)($post['like_count'] ?? 0) ?> · 댓글 <?= (int)($post['comment_count'] ?? 0) ?>
      </div>
    </div>

    <?php if (!empty($post['original_url'])): ?>
      <div class="mt-3">
        <a href="<?= htmlspecialchars((string)$post['original_url']) ?>" target="_blank" rel="noopener" class="text-decoration-none">
          원문 링크
        </a>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <div class="fw-semibold mb-2">댓글</div>

    <form method="post" action="/user/comment_create.php" class="mb-3">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="post_id" value="<?= (int)$post_id ?>">
      <textarea class="form-control mb-2" name="content" rows="2" maxlength="1000" placeholder="짧게 댓글을 작성해 주세요." required></textarea>
      <button class="btn btn-primary btn-sm" type="submit">댓글 등록</button>
    </form>

    <?php foreach ($comments as $c): ?>
      <div class="border rounded p-2 mb-2 bg-white">
        <div class="d-flex justify-content-between">
          <div class="text-muted small">
            사용자 #<?= (int)$c['user_id'] ?> · <?= htmlspecialchars((string)$c['created_at']) ?>
          </div>
          <?php if ((int)$c['user_id'] === $uid): ?>
            <form method="post" action="/user/comment_delete.php" onsubmit="return confirm('댓글을 삭제하시겠습니까?');">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
              <input type="hidden" name="post_id" value="<?= (int)$post_id ?>">
              <input type="hidden" name="comment_id" value="<?= (int)$c['comment_id'] ?>">
              <button class="btn btn-outline-danger btn-sm" type="submit">삭제</button>
            </form>
          <?php endif; ?>
        </div>
        <div class="mt-2"><?= nl2br(htmlspecialchars((string)$c['content'])) ?></div>
      </div>
    <?php endforeach; ?>

    <?php if (count($comments) === 0): ?>
      <div class="text-muted">아직 댓글이 없습니다.</div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
