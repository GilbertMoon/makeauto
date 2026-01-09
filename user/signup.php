<?php
// /user/signup.php
declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

start_secure_session();

$page_title = '회원가입';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/_layout_top.php';
?>

<h1 class="h5 mb-3">회원가입</h1>

<?php if ($flash): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="post" action="/user/signup_submit.php" class="row g-3">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

      <div class="col-12">
        <label class="form-label">로그인 아이디(이메일)</label>
        <input class="form-control" type="email" name="email" required placeholder="name@example.com">
      </div>

      <div class="col-12">
        <label class="form-label">비밀번호</label>
        <input class="form-control" type="password" name="password" required minlength="6" placeholder="6자 이상">
      </div>

      <div class="col-12">
        <button class="btn btn-primary" type="submit">가입 신청</button>
        <a class="btn btn-outline-secondary" href="/user/login.php">로그인</a>
      </div>

      <div class="col-12">
        <div class="text-muted small">
          가입 신청 후 관리자 승인(활성화) 후 로그인 가능합니다.
        </div>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
