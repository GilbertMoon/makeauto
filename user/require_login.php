<?php
// /user/require_login.php
declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

function require_login(): void {
  start_secure_session();
  if (empty($_SESSION['user_id'])) {
    header('Location: /user/login.php');
    exit;
  }
}

// 관심 카테고리 설정이 비어 있으면 강제 이동(첫 로그인 팝업 대신 페이지 방식)
function require_interests(PDO $pdo): void {
  $uid = (int)($_SESSION['user_id'] ?? 0);
  if ($uid <= 0) return;

  $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_interest_categories WHERE user_id = :uid");
  $stmt->execute([':uid' => $uid]);
  $cnt = (int)$stmt->fetchColumn();

  if ($cnt === 0) {
    header('Location: /user/interests.php?first=1');
    exit;
  }
}
