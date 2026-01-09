<?php
// /admin/post_create.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /admin/posts.php');
  exit;
}

if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
  $_SESSION['flash'] = '요청이 올바르지 않습니다.';
  header('Location: /admin/post_new.php');
  exit;
}

$category_id = (int)($_POST['category_id'] ?? 0);
$visibility = (string)($_POST['visibility'] ?? 'PUBLIC');
$visibility = in_array($visibility, ['PUBLIC','HIDDEN'], true) ? $visibility : 'PUBLIC';

$original_url = trim((string)($_POST['original_url'] ?? ''));
$thumbnail_url = trim((string)($_POST['thumbnail_url'] ?? ''));
$original_title = trim((string)($_POST['original_title'] ?? ''));
$original_body  = trim((string)($_POST['original_body'] ?? ''));
$ko_title = trim((string)($_POST['ko_title'] ?? ''));
$ko_body  = trim((string)($_POST['ko_body'] ?? ''));

$published_in = trim((string)($_POST['original_published_at'] ?? '')); // yyyy-mm-ddThh:mm

if ($category_id <= 0 || $original_url === '') {
  $_SESSION['flash'] = '카테고리와 원문 URL은 필수입니다.';
  header('Location: /admin/post_new.php');
  exit;
}

// 최소 품질: ko_title/ko_body 둘 다 비어있으면 막기(원하시면 완화 가능)
if ($ko_title === '' && $ko_body === '') {
  $_SESSION['flash'] = '한글 제목/본문 중 최소 1개는 입력하는 것을 권장합니다.';
  header('Location: /admin/post_new.php');
  exit;
}

// datetime-local -> "YYYY-MM-DD HH:MM:SS" 변환(초는 00)
$original_published_at = null;
if ($published_in !== '') {
  // 예: 2026-01-06T14:30
  $original_published_at = str_replace('T', ' ', $published_in) . ':00';
}

$pdo = db();

try {
  $stmt = $pdo->prepare("
    INSERT INTO posts (
      category_id, source_id,
      original_url, original_guid,
      original_title, original_body, original_published_at,
      thumbnail_url,
      ko_title, ko_body,
      visibility, is_deleted
    ) VALUES (
      :category_id, NULL,
      :original_url, NULL,
      :original_title, :original_body, :original_published_at,
      :thumbnail_url,
      :ko_title, :ko_body,
      :visibility, 0
    )
  ");

  $stmt->execute([
    ':category_id' => $category_id,
    ':original_url' => $original_url,
    ':original_title' => ($original_title === '' ? null : $original_title),
    ':original_body' => ($original_body === '' ? null : $original_body),
    ':original_published_at' => $original_published_at,
    ':thumbnail_url' => ($thumbnail_url === '' ? null : $thumbnail_url),
    ':ko_title' => ($ko_title === '' ? null : $ko_title),
    ':ko_body' => ($ko_body === '' ? null : $ko_body),
    ':visibility' => $visibility,
  ]);

  $new_id = (int)$pdo->lastInsertId();
  header('Location: /admin/post_edit.php?post_id=' . $new_id);
  exit;

} catch (PDOException $e) {
  // 원문 URL UNIQUE 충돌 가능
  $_SESSION['flash'] = '저장 실패(중복 URL 등): ' . $e->getMessage();
  header('Location: /admin/post_new.php');
  exit;
}
