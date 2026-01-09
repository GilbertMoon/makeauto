<?php
// /admin/categories.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

$pdo = db();
start_secure_session();

$cats = $pdo->query("
  SELECT category_id, code, name_ko, sort_order, is_active, created_at
  FROM categories
  ORDER BY sort_order ASC, category_id ASC
")->fetchAll();

$edit_id = (int)($_GET['edit'] ?? 0);
$editing = null;

if ($edit_id > 0) {
  $stmt = $pdo->prepare("SELECT * FROM categories WHERE category_id=:id LIMIT 1");
  $stmt->execute([':id' => $edit_id]);
  $editing = $stmt->fetch();
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/_layout_top.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 mb-0">카테고리 관리</h1>
  <a class="btn btn-outline-secondary btn-sm" href="/admin/categories.php">새로고침</a>
</div>

<?php if ($flash): ?>
  <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-12 col-lg-7">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>ID</th>
                <th>코드</th>
                <th>이름</th>
                <th class="text-end">정렬</th>
                <th>사용</th>
                <th class="text-end">관리</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($cats as $c): ?>
                <tr>
                  <td><?= (int)$c['category_id'] ?></td>
                  <td><?= htmlspecialchars((string)$c['code']) ?></td>
                  <td><?= htmlspecialchars((string)$c['name_ko']) ?></td>
                  <td class="text-end"><?= (int)$c['sort_order'] ?></td>
                  <td><?= ((int)$c['is_active'] === 1) ? 'Y' : 'N' ?></td>
                  <td class="text-end">
                    <a class="btn btn-outline-secondary btn-sm" href="/admin/categories.php?edit=<?= (int)$c['category_id'] ?>">수정</a>
                    <form class="d-inline" method="post" action="/admin/category_toggle.php">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                      <input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
                      <input type="hidden" name="to" value="<?= ((int)$c['is_active']===1)?0:1 ?>">
                      <button class="btn btn-outline-danger btn-sm" type="submit">
                        <?= ((int)$c['is_active']===1)?'비활성':'활성' ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (count($cats) === 0): ?>
                <tr><td colspan="6" class="text-muted">카테고리가 없습니다.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="text-muted small">
          비활성 카테고리는 사용자 화면에서 제외하는 방식으로 활용할 수 있습니다.
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="fw-semibold mb-2"><?= $editing ? '카테고리 수정' : '카테고리 추가' ?></div>

        <form method="post" action="/admin/category_save.php">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="category_id" value="<?= $editing ? (int)$editing['category_id'] : 0 ?>">

          <div class="mb-3">
            <label class="form-label">코드</label>
            <input class="form-control" name="code" required
                   value="<?= htmlspecialchars((string)($editing['code'] ?? '')) ?>"
                   placeholder="WORLD">
          </div>

          <div class="mb-3">
            <label class="form-label">이름(한글)</label>
            <input class="form-control" name="name_ko" required
                   value="<?= htmlspecialchars((string)($editing['name_ko'] ?? '')) ?>"
                   placeholder="세계">
          </div>

          <div class="mb-3">
            <label class="form-label">정렬 순서</label>
            <input class="form-control" name="sort_order" type="number"
                   value="<?= htmlspecialchars((string)($editing['sort_order'] ?? 0)) ?>">
          </div>

          <button class="btn btn-primary" type="submit">저장</button>
          <?php if ($editing): ?>
            <a class="btn btn-outline-secondary" href="/admin/categories.php">취소</a>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
