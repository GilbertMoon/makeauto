<?php
// /user/home.php
declare(strict_types=1);

require_once __DIR__ . '/require_login.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

$pdo = db();
require_login();
require_interests($pdo);

$page_title = '메인';

$q = trim((string)($_GET['q'] ?? ''));
$mode = (string)($_GET['mode'] ?? 'latest'); // latest | popular
$mode = in_array($mode, ['latest','popular'], true) ? $mode : 'latest';
$category_id = (int)($_GET['category_id'] ?? 0);

$uid = (int)$_SESSION['user_id'];

// 관심 카테고리 가져오기
$interest = $pdo->prepare("
  SELECT uic.category_id, c.code, c.name_ko
  FROM user_interest_categories uic
  INNER JOIN categories c ON c.category_id = uic.category_id
  WHERE uic.user_id = :uid AND c.is_active = 1
  ORDER BY c.sort_order ASC, c.category_id ASC
");
$interest->execute([':uid' => $uid]);
$interestCats = $interest->fetchAll();
$interestIds = array_map(fn($r) => (int)$r['category_id'], $interestCats);

$where = "p.is_deleted = 0 AND p.visibility = 'PUBLIC'";
$params = [];

if ($category_id > 0) {
  $where .= " AND p.category_id = :cid";
  $params[':cid'] = $category_id;
} else {
  // 카테고리 선택이 없으면 관심 카테고리 기준
  // (관심이 비어있을 경우 require_interests에서 막힘)
  $in = implode(',', array_fill(0, count($interestIds), '?'));
  $where .= " AND p.category_id IN ($in)";
  $params = array_merge($params, $interestIds);
}

if ($q !== '') {
  $where .= " AND (p.ko_title LIKE ? OR p.ko_body LIKE ? OR p.original_title LIKE ? OR p.original_body LIKE ?)";
  $like = '%' . $q . '%';
  $params = array_merge($params, [$like, $like, $like, $like]);
}

$orderBy = $mode === 'popular'
  ? "p.like_count DESC, COALESCE(p.original_published_at, p.created_at) DESC"
  : "COALESCE(p.original_published_at, p.created_at) DESC";

$sql = "
  SELECT p.post_id, p.thumbnail_url, p.ko_title, p.original_title,
         p.created_at, p.original_published_at,
         p.view_count, p.like_count, p.comment_count,
         c.code AS category_code, c.name_ko AS category_name
  FROM posts p
  INNER JOIN categories c ON c.category_id = p.category_id
  WHERE $where
  ORDER BY $orderBy
  LIMIT 20
";

$stmt = $pdo->prepare($sql);
$stmt->execute(array_values($params));
$posts = $stmt->fetchAll();

require __DIR__ . '/_layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
  <h1 class="h5 mb-0">메인</h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary btn-sm <?= $mode==='latest'?'active':'' ?>" href="/user/home.php?mode=latest">최신글</a>
    <a class="btn btn-outline-secondary btn-sm <?= $mode==='popular'?'active':'' ?>" href="/user/home.php?mode=popular">인기글</a>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form class="row g-2" method="get" action="/user/home.php">
      <input type="hidden" name="mode" value="<?= htmlspecialchars($mode) ?>">
      <div class="col-12 col-lg-6">
        <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="제목/본문 검색">
      </div>
      <div class="col-6 col-lg-4">
        <select class="form-select" name="category_id">
          <option value="0">관심 카테고리 전체</option>
          <?php foreach ($interestCats as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>" <?= $category_id===(int)$c['category_id']?'selected':'' ?>>
              <?= htmlspecialchars((string)$c['code']) ?> - <?= htmlspecialchars((string)$c['name_ko']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-lg-2">
        <button class="btn btn-primary w-100" type="submit">검색</button>
      </div>
    </form>
  </div>
</div>

<?php foreach ($posts as $p): ?>
  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <div class="d-flex gap-3">
        <?php if (!empty($p['thumbnail_url'])): ?>
          <div style="width:120px;flex:0 0 120px;">
            <img src="<?= htmlspecialchars((string)$p['thumbnail_url']) ?>" class="img-fluid rounded" alt="">
          </div>
        <?php endif; ?>

        <div class="flex-grow-1">
          <div class="text-muted small mb-1">
            <?= htmlspecialchars((string)$p['category_code']) ?> ·
            <?= htmlspecialchars((string)($p['original_published_at'] ?? $p['created_at'])) ?>
          </div>

          <div class="fw-semibold mb-1">
            <a class="text-decoration-none" href="/user/post.php?post_id=<?= (int)$p['post_id'] ?>">
              <?= htmlspecialchars((string)($p['ko_title'] ?: $p['original_title'] ?: '(제목 없음)')) ?>
            </a>
          </div>

          <div class="text-muted small">
            조회 <?= (int)$p['view_count'] ?> · 좋아요 <?= (int)$p['like_count'] ?> · 댓글 <?= (int)$p['comment_count'] ?>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<?php if (count($posts) === 0): ?>
  <div class="text-muted">표시할 글이 없습니다.</div>
<?php endif; ?>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
