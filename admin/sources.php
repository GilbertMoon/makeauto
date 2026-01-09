<?php
// /admin/sources.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

$pdo = db();
start_secure_session();

$categories = $pdo->query("
  SELECT category_id, code, name_ko
  FROM categories
  ORDER BY sort_order ASC, category_id ASC
")->fetchAll();

$sources = $pdo->query("
  SELECT s.source_id, s.source_name, s.feed_url, s.is_active, s.last_fetch_at, s.fetch_error,
         c.code AS category_code, c.name_ko AS category_name
  FROM rss_sources s
  INNER JOIN categories c ON c.category_id = s.category_id
  ORDER BY c.sort_order ASC, s.source_id DESC
")->fetchAll();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/_layout_top.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 mb-0">RSS 소스 관리</h1>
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
                <th>카테고리</th>
                <th>이름</th>
                <th>Feed URL</th>
                <th>사용</th>
                <th class="text-end">관리</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($sources as $s): ?>
                <tr>
                  <td><?= (int)$s['source_id'] ?></td>
                  <td><?= htmlspecialchars((string)$s['category_code']) ?></td>
                  <td><?= htmlspecialchars((string)($s['source_name'] ?? '')) ?></td>
                  <td class="text-break" style="max-width: 360px;"><?= htmlspecialchars((string)$s['feed_url']) ?></td>
                  <td><?= ((int)$s['is_active']===1) ? 'Y' : 'N' ?></td>
                  <td class="text-end">
                    <form class="d-inline" method="post" action="/admin/source_toggle.php">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                      <input type="hidden" name="source_id" value="<?= (int)$s['source_id'] ?>">
                      <input type="hidden" name="to" value="<?= ((int)$s['is_active']===1)?0:1 ?>">
                      <button class="btn btn-outline-danger btn-sm" type="submit">
                        <?= ((int)$s['is_active']===1)?'중지':'사용' ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (count($sources) === 0): ?>
                <tr><td colspan="6" class="text-muted">RSS 소스가 없습니다.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="text-muted small">
          Make는 is_active=1 인 소스만 주기적으로 수집하도록 구성하세요.
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="fw-semibold mb-2">RSS 소스 추가</div>

        <form method="post" action="/admin/source_save.php">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

          <div class="mb-3">
            <label class="form-label">카테고리</label>
            <select class="form-select" name="category_id" required>
              <option value="">선택</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['category_id'] ?>">
                  <?= htmlspecialchars((string)$c['code']) ?> - <?= htmlspecialchars((string)$c['name_ko']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">소스 이름(선택)</label>
            <input class="form-control" name="source_name" placeholder="NYT World">
          </div>

          <div class="mb-3">
            <label class="form-label">Feed URL</label>
            <input class="form-control" name="feed_url" required
                   placeholder="https://rss.nytimes.com/services/xml/rss/nyt/World.xml">
          </div>

          <button class="btn btn-primary" type="submit">추가</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
