<?php
// /admin/source_save.php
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

$category_id = (int)($_POST['category_id'] ?? 0);
$source_name = trim((string)($_POST['source_name'] ?? ''));
$feed_url = trim((string)($_POST['feed_url'] ?? ''));

if ($category_id <= 0 || $feed_url === '') {
  $_SESSION['flash'] = '카테고리와 URL을 입력하세요.';
  header('Location: /admin/sources.php');
  exit;
}

$pdo = db();
try {
  $stmt = $pdo->prepare("
    INSERT INTO rss_sources (category_id, source_name, feed_url, is_active)
    VALUES (:cid, :name, :url, 1)
  ");
  $stmt->execute([
    ':cid' => $category_id,
    ':name' => ($source_name === '' ? null : $source_name),
    ':url' => $feed_url,
  ]);
  $_SESSION['flash'] = 'RSS 소스가 추가되었습니다.';
} catch (PDOException $e) {
  $_SESSION['flash'] = '추가 실패(중복 URL 등): ' . $e->getMessage();
}

header('Location: /admin/sources.php');
exit;
