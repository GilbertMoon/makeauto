<?php
// /admin/users.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

$pdo = db();
start_secure_session();

// 필터: pending / all
$filter = (string)($_GET['filter'] ?? 'pending');
$filter = in_array($filter, ['pending','all'], true) ? $filter : 'pending';

if ($filter === 'pending') {
  $stmt = $pdo->query("
    SELECT user_id, email, display_name, role, status, created_at
    FROM users
    WHERE status='PENDING'
    ORDER BY created_at ASC
    LIMIT 200
  ");
} else {
  $stmt = $pdo->query("
    SELECT user_id, email, display_name, role, status, created_at
    FROM users
    ORDER BY created_at DESC
    LIMIT 200
  ");
}

$users = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/_layout_top.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 mb-0">회원 승인</h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary btn-sm <?= $filter==='pending'?'active':'' ?>" href="/admin/users.php?filter=pending">승인 대기</a>
    <a class="btn btn-outline-secondary btn-sm <?= $filter==='all'?'active':'' ?>" href="/admin/users.php?filter=all">전체</a>
  </div>
</div>

<?php if ($flash): ?>
  <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead>
          <tr>
            <th>ID</th>
            <th>이메일</th>
            <th>이름</th>
            <th>역할</th>
            <th>상태</th>
            <th>가입일</th>
            <th class="text-end">처리</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= (int)$u['user_id'] ?></td>
              <td><?= htmlspecialchars((string)$u['email']) ?></td>
              <td><?= htmlspecialchars((string)($u['display_name'] ?? '')) ?></td>
              <td><?= htmlspecialchars((string)$u['role']) ?></td>
              <td><?= htmlspecialchars((string)$u['status']) ?></td>
              <td><?= htmlspecialchars((string)$u['created_at']) ?></td>
              <td class="text-end">
                <form class="d-inline" method="post" action="/admin/user_update.php">
                  <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                  <?php if ($u['status'] === 'PENDING'): ?>
                    <input type="hidden" name="action" value="approve">
                    <button class="btn btn-primary btn-sm" type="submit">승인</button>
                  <?php elseif ($u['status'] === 'ACTIVE'): ?>
                    <input type="hidden" name="action" value="suspend">
                    <button class="btn btn-outline-danger btn-sm" type="submit">중지</button>
                  <?php elseif ($u['status'] === 'SUSPENDED'): ?>
                    <input type="hidden" name="action" value="activate">
                    <button class="btn btn-outline-primary btn-sm" type="submit">재활성</button>
                  <?php endif; ?>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($users) === 0): ?>
            <tr><td colspan="7" class="text-muted">표시할 회원이 없습니다.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
