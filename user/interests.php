<?php
// /user/interests.php
declare(strict_types=1);

require_once __DIR__ . '/require_login.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

$pdo = db();
require_login();

$page_title = '관심 카테고리';
$first = (int)($_GET['first'] ?? 0);

$cats = $pdo->query("
  SELECT category_id, code, name_ko
  FROM categories
  WHERE is_active = 1
  ORDER BY sort_order ASC, category_id ASC
")->fetchAll();

$stmt = $pdo->prepare("SELECT category_id FROM user_interest_categories WHERE user_id = :uid");
$stmt->execute([':uid' => (int)$_SESSION['user_id']]);
$selected = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/_layout_top.php';
?>

<h1 class="h5 mb-3">관심 카테고리 설정</h1>

<?php if ($first): ?>
  <div class="alert alert-info">처음 로그인하셨습니다. 관심 카테고리를 선택해 주세요.</div>
<?php endif; ?>

<?php if ($flash): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="post" action="/user/interests_save.php">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

      <div class="row g-2">
        <?php foreach ($cats as $c): ?>
          <?php $cid = (int)$c['category_id']; ?>
          <div class="col-12 col-md-6 col-lg-4">
            <label class="form-check">
              <input class="form-check-input" type="checkbox" name="category_ids[]"
                     value="<?= $cid ?>" <?= in_array($cid, $selected, true) ? 'checked' : '' ?>>
              <span class="form-check-label">
                <?= htmlspecialchars((string)$c['code']) ?> - <?= htmlspecialchars((string)$c['name_ko']) ?>
              </span>
            </label>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="mt-3 d-flex gap-2">
        <button class="btn btn-primary" type="submit">저장</button>
        <a class="btn btn-outline-secondary" href="/user/home.php">돌아가기</a>
      </div>
    </form>

    <div class="text-muted small mt-3">
      선택한 카테고리의 글이 메인에 우선 노출됩니다.
    </div>
  </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
