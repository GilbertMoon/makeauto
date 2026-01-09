<?php
// /admin/login.php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

$cfg = app_config();
if (is_admin_logged_in()) {
  header('Location: ' . $cfg['admin_home']);
  exit;
}

start_secure_session();
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);

require __DIR__ . '/_layout_top.php';
?>

<div class="row justify-content-center">
  <div class="col-12 col-md-6 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 mb-3">관리자 로그인</h1>

        <?php if ($error): ?>
          <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <form method="post" action="/admin/login_process.php" autocomplete="off">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

          <div class="mb-3">
            <label class="form-label">이메일</label>
            <input type="email" name="email" class="form-control" required>
          </div>

          <div class="mb-3">
            <label class="form-label">비밀번호</label>
            <input type="password" name="password" class="form-control" required>
          </div>

          <button class="btn btn-primary w-100" type="submit">로그인</button>
        </form>

        <div class="text-muted small mt-3">
          승인된 관리자 계정만 로그인할 수 있습니다.
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
