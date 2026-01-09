<?php
// /user/login.php
declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
start_secure_session();

$page_title = '로그인';

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$flash_ok = $_SESSION['flash_ok'] ?? '';
unset($_SESSION['flash_ok']);

require __DIR__ . '/_layout_top.php';
?>

<h1 class="h5 mb-3">로그인</h1>

<?php if ($flash_ok): ?>
  <div class="alert alert-success"><?= htmlspecialchars($flash_ok) ?></div>
<?php endif; ?>
<?php if ($flash): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="post" action="/user/login_submit.php" class="row g-3">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

      <div class="col-12">
        <label class="form-label">이메일</label>
        <input class="form-control" type="email" name="email" required>
      </div>

      <div class="col-12">
        <label class="form-label">비밀번호</label>
        <input class="form-control" type="password" name="password" required>
      </div>

      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary" type="submit">로그인</button>
        <a class="btn btn-outline-secondary" href="/user/signup.php">회원가입</a>
      </div>

      <div class="col-12">
        <div class="text-muted small">관리자 승인 후 로그인 가능합니다.</div>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
