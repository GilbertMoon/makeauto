<?php
// /admin/post_update.php
declare(strict_types=1);

require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';

start_secure_session();

// TinyMCE 등 DHTML 에디터는 HTML을 저장합니다.
// 사용자 화면에서 그대로 렌더링할 예정이므로, 최소한의 XSS 방어를 위해
// 위험한 태그/속성은 제거합니다(가장 간단한 수준).
function sanitize_editor_html(string $html): string {
  $html = str_replace("\0", '', $html);
  // script/style/iframe/object/embed 제거
  $html = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\\1>#is', '', $html) ?? '';
  // onclick=... 같은 이벤트 핸들러 제거
  $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
  // href/src에 javascript: 차단
  $html = preg_replace('/\s(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', ' $1="#"', $html) ?? '';

  // 허용 태그만 남기기(필요시 추가/삭제 가능)
  $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><a><blockquote><pre><code><h1><h2><h3><h4><h5><h6><hr><span><div>';
  $html = strip_tags($html, $allowed);
  return $html;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /admin/posts.php');
  exit;
}

if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
  $_SESSION['flash'] = '요청이 올바르지 않습니다.';
  header('Location: /admin/posts.php');
  exit;
}

$post_id = (int)($_POST['post_id'] ?? 0);
if ($post_id <= 0) {
  $_SESSION['flash'] = '게시글 ID가 올바르지 않습니다.';
  header('Location: /admin/posts.php');
  exit;
}

$visibility = (string)($_POST['visibility'] ?? 'PUBLIC');
$visibility = in_array($visibility, ['PUBLIC','HIDDEN'], true) ? $visibility : 'PUBLIC';

$thumbnail_url = trim((string)($_POST['thumbnail_url'] ?? ''));
$original_url = trim((string)($_POST['original_url'] ?? ''));
$ko_title = trim((string)($_POST['ko_title'] ?? ''));
$ko_body  = trim((string)($_POST['ko_body'] ?? ''));
$original_title = trim((string)($_POST['original_title'] ?? ''));
$original_body  = trim((string)($_POST['original_body'] ?? ''));

// DHTML 입력(HTML) 정리
if ($ko_body !== '') {
  $ko_body = sanitize_editor_html($ko_body);
}

$published_in = trim((string)($_POST['original_published_at'] ?? ''));
$original_published_at = null;
if ($published_in !== '') {
  $original_published_at = str_replace('T', ' ', $published_in) . ':00';
}

if ($original_url === '') {
  $_SESSION['flash'] = '원문 URL은 필수입니다.';
  header('Location: /admin/post_edit.php?post_id=' . $post_id);
  exit;
}

$pdo = db();

try {
  $stmt = $pdo->prepare("
    UPDATE posts
    SET
      visibility = :visibility,
      thumbnail_url = :thumb,
      original_url = :original_url,
      ko_title = :ko_title,
      ko_body = :ko_body,
      original_title = :original_title,
      original_body = :original_body,
      original_published_at = :published_at
    WHERE post_id = :id
      AND is_deleted = 0
  ");

  $stmt->execute([
    ':visibility' => $visibility,
    ':thumb' => ($thumbnail_url === '' ? null : $thumbnail_url),
    ':original_url' => $original_url,
    ':ko_title' => ($ko_title === '' ? null : $ko_title),
    ':ko_body' => ($ko_body === '' ? null : $ko_body),
    ':original_title' => ($original_title === '' ? null : $original_title),
    ':original_body' => ($original_body === '' ? null : $original_body),
    ':published_at' => $original_published_at,
    ':id' => $post_id,
  ]);

  $_SESSION['flash'] = '저장되었습니다.';
  header('Location: /admin/post_edit.php?post_id=' . $post_id);
  exit;

} catch (PDOException $e) {
  $_SESSION['flash'] = '저장 실패(중복 URL 등): ' . $e->getMessage();
  header('Location: /admin/post_edit.php?post_id=' . $post_id);
  exit;
}
