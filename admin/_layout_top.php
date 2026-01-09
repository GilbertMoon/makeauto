<?php
// /admin/_layout_top.php
declare(strict_types=1);
require_once __DIR__ . '/../lib/auth.php';
$admin = admin_user();
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="/admin/index.php">Admin</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="adminNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="/admin/index.php">대시보드</a></li>
        <li class="nav-item"><a class="nav-link" href="/admin/users.php">회원 승인</a></li>
        <li class="nav-item"><a class="nav-link" href="/admin/categories.php">카테고리</a></li>
        <li class="nav-item"><a class="nav-link" href="/admin/sources.php">RSS 소스</a></li>
        <li class="nav-item"><a class="nav-link" href="/admin/posts.php">게시글 관리</a></li>
      </ul>

      <div class="d-flex gap-2">
        <?php if ($admin): ?>
          <span class="navbar-text text-white-50"><?= htmlspecialchars((string)$admin['email']) ?></span>
          <a class="btn btn-outline-light btn-sm" href="/admin/logout.php">Logout</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<main class="container py-4">
