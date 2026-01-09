<?php
// /admin/index.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/admin_stats.php';

$admin = admin_user();
$stats = admin_dashboard_stats();

require __DIR__ . '/_layout_top.php';
?>

<div class="row g-3">
  <div class="col-12 col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="fw-semibold mb-2">게시글</div>
        <div class="display-6"><?= (int)$stats['posts_total'] ?></div>
        <div class="text-muted small">
          공개 <?= (int)$stats['posts_public'] ?> / 숨김 <?= (int)$stats['posts_hidden'] ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="fw-semibold mb-2">회원</div>
        <div class="display-6"><?= (int)$stats['users_total'] ?></div>
        <div class="text-muted small">
          대기 <?= (int)$stats['users_pending'] ?> /
          활성 <?= (int)$stats['users_active'] ?> /
          중지 <?= (int)$stats['users_suspended'] ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="fw-semibold mb-2">댓글</div>
        <div class="display-6"><?= (int)$stats['comments_total'] ?></div>
        <div class="text-muted small">
          공개 <?= (int)$stats['comments_public'] ?> / 숨김 <?= (int)$stats['comments_hidden'] ?>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-12 col-lg-7">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="fw-semibold mb-3">카테고리별 게시글 수</div>
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>코드</th>
                <th>이름</th>
                <th class="text-end">게시글 수</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($stats['posts_by_category'] as $row): ?>
                <tr>
                  <td><?= htmlspecialchars((string)$row['code']) ?></td>
                  <td><?= htmlspecialchars((string)$row['name_ko']) ?></td>
                  <td class="text-end"><?= (int)$row['post_count'] ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (count($stats['posts_by_category']) === 0): ?>
                <tr><td colspan="3" class="text-muted">카테고리가 없습니다.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="mt-2">
          <a class="btn btn-outline-secondary btn-sm" href="/admin/categories.php">카테고리 관리</a>
          <a class="btn btn-outline-secondary btn-sm" href="/admin/posts.php">게시글 관리</a>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="fw-semibold mb-3">최근 7일 게시글 생성(수집) 추이</div>
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>날짜</th>
                <th class="text-end">건수</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($stats['posts_last7'] as $row): ?>
                <tr>
                  <td><?= htmlspecialchars((string)$row['d']) ?></td>
                  <td class="text-end"><?= (int)$row['cnt'] ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (count($stats['posts_last7']) === 0): ?>
                <tr><td colspan="2" class="text-muted">최근 7일 데이터가 없습니다.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="mt-2 text-muted small">
          기준: posts.created_at (Make가 저장한 시간)
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
