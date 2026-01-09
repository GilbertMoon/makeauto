<?php
// /admin/post_new.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

$pdo = db();
start_secure_session();

$cats = $pdo->query("
  SELECT category_id, code, name_ko
  FROM categories
  WHERE is_active = 1
  ORDER BY sort_order ASC, category_id ASC
")->fetchAll();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/_layout_top.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 mb-0">게시글 추가</h1>
  <a class="btn btn-outline-secondary btn-sm" href="/admin/posts.php">목록</a>
</div>

<?php if ($flash): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="post" action="/admin/post_create.php">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

      <div class="row g-3">
        <div class="col-12 col-lg-4">
          <label class="form-label">카테고리</label>
          <select class="form-select" name="category_id" required>
            <option value="">선택</option>
            <?php foreach ($cats as $c): ?>
              <option value="<?= (int)$c['category_id'] ?>">
                <?= htmlspecialchars((string)$c['code']) ?> - <?= htmlspecialchars((string)$c['name_ko']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-lg-4">
          <label class="form-label">상태</label>
          <select class="form-select" name="visibility">
            <option value="PUBLIC">공개</option>
            <option value="HIDDEN">숨김</option>
          </select>
        </div>

        <div class="col-12 col-lg-4">
          <label class="form-label">발행일(선택)</label>
          <input class="form-control" type="datetime-local" name="original_published_at">
          <div class="form-text">비우면 저장 시각으로 관리됩니다.</div>
        </div>

        <div class="col-12">
          <label class="form-label">원문 URL</label>
          <input class="form-control" name="original_url" required placeholder="https://example.com/article">
        </div>

        <div class="col-12">
          <label class="form-label">썸네일 URL(선택)</label>
          <input class="form-control" name="thumbnail_url" placeholder="https://...jpg">
        </div>

        <div class="col-12">
          <label class="form-label">원문 제목(선택)</label>
          <input class="form-control" name="original_title" placeholder="Original title">
        </div>

        <div class="col-12">
          <label class="form-label">원문 본문(선택)</label>
          <textarea class="form-control" name="original_body" rows="6" placeholder="Original body"></textarea>
        </div>

        <div class="col-12">
          <label class="form-label">한글 제목(권장: 필수급)</label>
          <input class="form-control" name="ko_title" placeholder="한글 제목">
        </div>

        <div class="col-12">
          <label class="form-label">한글 본문(권장: 필수급)</label>
          <textarea class="form-control" name="ko_body" rows="10" placeholder="한글 본문"></textarea>
        </div>
      </div>

      <div class="mt-3 d-flex gap-2">
        <button class="btn btn-primary" type="submit">저장</button>
        <a class="btn btn-outline-secondary" href="/admin/posts.php">취소</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
