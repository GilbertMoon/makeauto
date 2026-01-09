<?php
// /admin/post_edit.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

$pdo = db();
start_secure_session();

$post_id = (int)($_GET['post_id'] ?? 0);
if ($post_id <= 0) {
  header('Location: /admin/posts.php');
  exit;
}

$stmt = $pdo->prepare("
  SELECT p.*,
         c.code AS category_code, c.name_ko AS category_name
  FROM posts p
  INNER JOIN categories c ON c.category_id = p.category_id
  WHERE p.post_id = :id
  LIMIT 1
");
$stmt->execute([':id' => $post_id]);
$post = $stmt->fetch();

if (!$post) {
  $_SESSION['flash'] = '게시글을 찾을 수 없습니다.';
  header('Location: /admin/posts.php');
  exit;
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/_layout_top.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 mb-0">게시글 상세/편집 #<?= (int)$post['post_id'] ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary btn-sm" href="/admin/posts.php">목록</a>
    <?php if (!empty($post['original_url'])): ?>
      <a class="btn btn-outline-secondary btn-sm" href="<?= htmlspecialchars((string)$post['original_url']) ?>" target="_blank" rel="noopener">원문 보기</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($flash): ?>
  <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-12 col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="fw-semibold mb-2">메타 정보</div>
        <div class="small text-muted mb-1">카테고리</div>
        <div class="mb-2"><?= htmlspecialchars((string)$post['category_code']) ?> - <?= htmlspecialchars((string)$post['category_name']) ?></div>

        <div class="small text-muted mb-1">상태</div>
        <div class="mb-2"><?= htmlspecialchars((string)$post['visibility']) ?></div>

        <div class="small text-muted mb-1">조회/좋아요/댓글</div>
        <div class="mb-2">
          <?= (int)$post['view_count'] ?> /
          <?= (int)$post['like_count'] ?> /
          <?= (int)$post['comment_count'] ?>
        </div>

        <div class="small text-muted mb-1">생성</div>
        <div class="mb-2"><?= htmlspecialchars((string)$post['created_at']) ?></div>

        <div class="small text-muted mb-1">발행일(원문)</div>
        <div class="mb-0"><?= htmlspecialchars((string)($post['original_published_at'] ?? '')) ?></div>
      </div>
    </div>

    <div class="card shadow-sm mt-3">
      <div class="card-body">
        <div class="fw-semibold mb-2">썸네일</div>
        <?php if (!empty($post['thumbnail_url'])): ?>
          <img src="<?= htmlspecialchars((string)$post['thumbnail_url']) ?>" class="img-fluid rounded" alt="">
          <div class="small text-muted mt-2 text-break"><?= htmlspecialchars((string)$post['thumbnail_url']) ?></div>
        <?php else: ?>
          <div class="text-muted">썸네일 없음</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-8">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="fw-semibold mb-3">내용 편집</div>

        <form method="post" action="/admin/post_update.php">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="post_id" value="<?= (int)$post['post_id'] ?>">

          <div class="row g-3">
            <div class="col-12 col-lg-6">
              <label class="form-label">상태</label>
              <select class="form-select" name="visibility">
                <option value="PUBLIC" <?= ($post['visibility']==='PUBLIC')?'selected':'' ?>>공개</option>
                <option value="HIDDEN" <?= ($post['visibility']==='HIDDEN')?'selected':'' ?>>숨김</option>
              </select>
            </div>

            <div class="col-12 col-lg-6">
              <label class="form-label">썸네일 URL</label>
              <input class="form-control" name="thumbnail_url"
                     value="<?= htmlspecialchars((string)($post['thumbnail_url'] ?? '')) ?>">
            </div>

            <div class="col-12">
              <label class="form-label">원문 URL</label>
              <input class="form-control" name="original_url" required
                     value="<?= htmlspecialchars((string)$post['original_url']) ?>">
              <div class="form-text">중복 URL은 저장 실패할 수 있습니다(UNIQUE).</div>
            </div>

            <div class="col-12">
              <label class="form-label">한글 제목</label>
              <input class="form-control" name="ko_title"
                     value="<?= htmlspecialchars((string)($post['ko_title'] ?? '')) ?>">
            </div>

            <div class="col-12">
              <label class="form-label">한글 본문</label>
              <textarea class="form-control" id="ko_body" name="ko_body" rows="12"><?=
                // TinyMCE 같은 DHTML 에디터는 textarea 안의 HTML을 그대로 읽습니다.
                // 그래서 htmlspecialchars()로 이스케이프하면 에디터에서 태그가 그대로 보입니다.
                // 대신 </textarea> 같은 특수 케이스만 방지합니다.
                str_replace('</textarea', '&lt;/textarea', (string)($post['ko_body'] ?? ''))
              ?></textarea>
            </div>

            <hr class="my-2">

            <div class="col-12">
              <label class="form-label">원문 제목(참고/수정 가능)</label>
              <input class="form-control" name="original_title"
                     value="<?= htmlspecialchars((string)($post['original_title'] ?? '')) ?>">
            </div>

            <div class="col-12">
              <label class="form-label">원문 본문(참고/수정 가능)</label>
              <textarea class="form-control" name="original_body" rows="8"><?= htmlspecialchars((string)($post['original_body'] ?? '')) ?></textarea>
            </div>

            <div class="col-12 col-lg-6">
              <label class="form-label">원문 발행일(선택)</label>
              <input class="form-control" type="datetime-local" name="original_published_at"
                     value="<?=
                       $post['original_published_at']
                         ? htmlspecialchars(str_replace(' ', 'T', substr((string)$post['original_published_at'], 0, 16)))
                         : ''
                     ?>">
            </div>
          </div>

          <div class="mt-3 d-flex gap-2">
            <button class="btn btn-primary" type="submit">저장</button>
            <a class="btn btn-outline-secondary" href="/admin/posts.php">목록</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- DHTML 에디터(TinyMCE) - 가장 간단: CDN 1개 + init 스크립트 -->
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/langs/ko_KR.js"></script>
<script>
  tinymce.init({
    selector: 'textarea#ko_body',
    language: 'ko_KR',
    menubar: false,
    branding: false,
    browser_spellcheck: false, // 스펠체크(빨간줄) 끄기
    height: 520,
    plugins: 'lists link table code autoresize',
    toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link table | removeformat | code',
    paste_as_text: false
  });
</script>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
