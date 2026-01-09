<?php
// /api/_auth.php
declare(strict_types=1);

/**
 * 아주 단순한 토큰 인증
 * - 요청 헤더: X-INGEST-TOKEN: {TOKEN}
 * - 또는 쿼리: ?token={TOKEN}
 */
const INGEST_TOKEN = 'CHANGE_THIS_TO_RANDOM_LONG_STRING';

function require_ingest_token(): void
{
  $token = '';

  // Header 우선
  if (isset($_SERVER['HTTP_X_INGEST_TOKEN'])) {
    $token = (string)$_SERVER['HTTP_X_INGEST_TOKEN'];
  }

  // Query fallback
  if ($token === '' && isset($_GET['token'])) {
    $token = (string)$_GET['token'];
  }

  if (!hash_equals(INGEST_TOKEN, $token)) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
  }
}
