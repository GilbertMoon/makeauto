<?php
// /api/rss_sources.php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
require_ingest_token();

require_once __DIR__ . '/../config/db.php';

$pdo = db();

$sources = $pdo->query("
  SELECT
    s.source_id,
    s.category_id,
    c.code AS category_code,
    c.name_ko AS category_name,
    s.source_name,
    s.feed_url
  FROM rss_sources s
  INNER JOIN categories c ON c.category_id = s.category_id
  WHERE s.is_active = 1
  ORDER BY c.sort_order ASC, s.source_id ASC
")->fetchAll();

header('Content-Type: application/json; charset=utf-8');
echo json_encode($sources, JSON_UNESCAPED_UNICODE);
