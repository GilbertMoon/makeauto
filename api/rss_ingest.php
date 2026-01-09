<?php
// /api/rss_ingest.php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
require_ingest_token();

require_once __DIR__ . '/../config/db.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => false, 'error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
  exit;
}

$raw = file_get_contents('php://input') ?: '';
$data = json_decode($raw, true);

if (!is_array($data)) {
  http_response_code(400);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => false, 'error' => 'Invalid JSON'], JSON_UNESCAPED_UNICODE);
  exit;
}

// 필수
$source_id = (int)($data['source_id'] ?? 0);
$original_url = trim((string)($data['original_url'] ?? ''));

if ($source_id <= 0 || $original_url === '') {
  http_response_code(400);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => false, 'error' => 'source_id and original_url are required'], JSON_UNESCAPED_UNICODE);
  exit;
}

// 옵션
$original_guid = trim((string)($data['original_guid'] ?? ''));
$thumbnail_url = trim((string)($data['thumbnail_url'] ?? ''));

$original_title = trim((string)($data['original_title'] ?? ''));
$original_body  = trim((string)($data['original_body'] ?? ''));

$ko_title = trim((string)($data['ko_title'] ?? ''));
$ko_body  = trim((string)($data['ko_body'] ?? ''));

// 발행일: 문자열로 오면 그냥 DB에 넣을 형태로 정리(없으면 null)
$original_published_at = null;
$pub = trim((string)($data['original_published_at'] ?? ''));
if ($pub !== '') {
  // Make에서 보통 RFC822(pubDate)거나 ISO일 수 있음 → 여기서는 단순 저장
  // 프로젝트 기존 포맷(YYYY-MM-DD HH:MM:SS)이면 그 포맷으로 보내는 걸 권장
  $original_published_at = $pub;
}

// category_id는 sources에서 자동으로 가져오게 처리(가장 단순 운영)
$st = $pdo->prepare("SELECT category_id FROM rss_sources WHERE source_id = :sid LIMIT 1");
$st->execute([':sid' => $source_id]);
$category_id = (int)($st->fetchColumn() ?: 0);
if ($category_id <= 0) {
  http_response_code(400);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => false, 'error' => 'Invalid source_id (no category_id)'], JSON_UNESCAPED_UNICODE);
  exit;
}

// 기존 글 존재 확인 (original_url 기준)
$st2 = $pdo->prepare("SELECT post_id FROM posts WHERE original_url = :url LIMIT 1");
$st2->execute([':url' => $original_url]);
$existing_id = (int)($st2->fetchColumn() ?: 0);

try {
  if ($existing_id > 0) {
    // UPDATE: 빈 값은 덮어쓰지 않도록(원하면 바꿔도 됨)
    $stmt = $pdo->prepare("
      UPDATE posts
      SET
        category_id = :category_id,
        source_id = :source_id,
        original_guid = CASE WHEN :original_guid <> '' THEN :original_guid ELSE original_guid END,
        original_title = CASE WHEN :original_title <> '' THEN :original_title ELSE original_title END,
        original_body  = CASE WHEN :original_body  <> '' THEN :original_body  ELSE original_body  END,
        original_published_at = COALESCE(:original_published_at, original_published_at),
        thumbnail_url  = CASE WHEN :thumbnail_url <> '' THEN :thumbnail_url ELSE thumbnail_url END,
        ko_title = CASE WHEN :ko_title <> '' THEN :ko_title ELSE ko_title END,
        ko_body  = CASE WHEN :ko_body  <> '' THEN :ko_body  ELSE ko_body  END,
        visibility = 'PUBLIC',
        is_deleted = 0
      WHERE post_id = :post_id
    ");
    $stmt->execute([
      ':category_id' => $category_id,
      ':source_id' => $source_id,
      ':original_guid' => $original_guid,
      ':original_title' => $original_title,
      ':original_body' => $original_body,
      ':original_published_at' => $original_published_at,
      ':thumbnail_url' => $thumbnail_url,
      ':ko_title' => $ko_title,
      ':ko_body' => $ko_body,
      ':post_id' => $existing_id,
    ]);

    // 소스 상태 갱신
    $pdo->prepare("UPDATE rss_sources SET last_fetch_at = NOW(), fetch_error = NULL WHERE source_id = :sid")
        ->execute([':sid' => $source_id]);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'action' => 'update', 'post_id' => $existing_id], JSON_UNESCAPED_UNICODE);
    exit;
  }

  // INSERT
  $stmt = $pdo->prepare("
    INSERT INTO posts (
      category_id, source_id,
      original_url, original_guid,
      original_title, original_body, original_published_at,
      thumbnail_url,
      ko_title, ko_body,
      visibility, is_deleted
    ) VALUES (
      :category_id, :source_id,
      :original_url, :original_guid,
      :original_title, :original_body, :original_published_at,
      :thumbnail_url,
      :ko_title, :ko_body,
      'PUBLIC', 0
    )
  ");

  $stmt->execute([
    ':category_id' => $category_id,
    ':source_id' => $source_id,
    ':original_url' => $original_url,
    ':original_guid' => ($original_guid === '' ? null : $original_guid),
    ':original_title' => ($original_title === '' ? null : $original_title),
    ':original_body' => ($original_body === '' ? null : $original_body),
    ':original_published_at' => $original_published_at,
    ':thumbnail_url' => ($thumbnail_url === '' ? null : $thumbnail_url),
    ':ko_title' => ($ko_title === '' ? null : $ko_title),
    ':ko_body' => ($ko_body === '' ? null : $ko_body),
  ]);

  $post_id = (int)$pdo->lastInsertId();

  // 소스 상태 갱신
  $pdo->prepare("UPDATE rss_sources SET last_fetch_at = NOW(), fetch_error = NULL WHERE source_id = :sid")
      ->execute([':sid' => $source_id]);

  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => true, 'action' => 'insert', 'post_id' => $post_id], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  // 소스 에러 기록
  $pdo->prepare("UPDATE rss_sources SET fetch_error = :err WHERE source_id = :sid")
      ->execute([':err' => mb_substr($e->getMessage(), 0, 500), ':sid' => $source_id]);

  http_response_code(500);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => false, 'error' => 'DB error', 'detail' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
