<?php
// /lib/admin_stats.php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function admin_dashboard_stats(): array
{
  $pdo = db();

  // 전체 게시글(삭제 제외)
  $posts_total = (int)$pdo->query("
    SELECT COUNT(*) FROM posts WHERE is_deleted = 0
  ")->fetchColumn();

  // 공개/숨김
  $posts_public = (int)$pdo->query("
    SELECT COUNT(*) FROM posts WHERE is_deleted = 0 AND visibility = 'PUBLIC'
  ")->fetchColumn();

  $posts_hidden = (int)$pdo->query("
    SELECT COUNT(*) FROM posts WHERE is_deleted = 0 AND visibility = 'HIDDEN'
  ")->fetchColumn();

  // 회원 수
  $users_total = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
  $users_pending = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='PENDING'")->fetchColumn();
  $users_active = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='ACTIVE'")->fetchColumn();
  $users_suspended = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='SUSPENDED'")->fetchColumn();

  // 댓글 수(삭제 제외)
  $comments_total = (int)$pdo->query("
    SELECT COUNT(*) FROM comments WHERE is_deleted = 0
  ")->fetchColumn();

  $comments_public = (int)$pdo->query("
    SELECT COUNT(*) FROM comments WHERE is_deleted = 0 AND visibility='PUBLIC'
  ")->fetchColumn();

  $comments_hidden = (int)$pdo->query("
    SELECT COUNT(*) FROM comments WHERE is_deleted = 0 AND visibility='HIDDEN'
  ")->fetchColumn();

  // 카테고리별 게시글 수(삭제 제외)
  $stmt = $pdo->query("
    SELECT c.category_id, c.code, c.name_ko,
           COUNT(p.post_id) AS post_count
    FROM categories c
    LEFT JOIN posts p
      ON p.category_id = c.category_id
     AND p.is_deleted = 0
    GROUP BY c.category_id, c.code, c.name_ko
    ORDER BY post_count DESC, c.sort_order ASC, c.category_id ASC
  ");
  $posts_by_category = $stmt->fetchAll();

  // 최근 7일 수집/생성된 게시글 수(게시글 created_at 기준)
  $stmt2 = $pdo->query("
    SELECT DATE(created_at) AS d, COUNT(*) AS cnt
    FROM posts
    WHERE is_deleted = 0
      AND created_at >= (NOW() - INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY d DESC
  ");
  $posts_last7 = $stmt2->fetchAll();

  return [
    'posts_total' => $posts_total,
    'posts_public' => $posts_public,
    'posts_hidden' => $posts_hidden,

    'users_total' => $users_total,
    'users_pending' => $users_pending,
    'users_active' => $users_active,
    'users_suspended' => $users_suspended,

    'comments_total' => $comments_total,
    'comments_public' => $comments_public,
    'comments_hidden' => $comments_hidden,

    'posts_by_category' => $posts_by_category,
    'posts_last7' => $posts_last7,
  ];
}
