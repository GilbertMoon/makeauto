<?php
// /admin/source_toggle.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /admin/sources.php');
  exit;
}

if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
  $_SESSION['flash'] = '요청이 올바르지 않습니다.';
  header('Location: /admin/sources.php');
  exit;
}

$source_id = (int)($_POST['source_id'] ?? 0);
$to = (int)($_POST['to'] ?? 0);

if ($source_id <= 0 || !in_array($to, [0,1], true)) {
  $_SESSION['flash'] = '요청 값이 올바르지 않습니다.';
  header('Location: /admin/sources.php');
  exit;
}

$pdo = db();
$stmt = $pdo->prepare("UPDATE rss_sources SET is_active=:to WHERE source_id=:id");
$stmt->execute([':to' => $to, ':id' => $source_id]);

$_SESSION['flash'] = ($to === 1) ? 'RSS 소스가 사용으로 변경되었습니다.' : 'RSS 소스가 중지로 변경되었습니다.';
header('Location: /admin/sources.php');
exit;
