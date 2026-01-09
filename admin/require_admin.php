<?php
// /admin/require_admin.php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

$cfg = app_config();

if (!is_admin_logged_in()) {
  // 원래 가려던 페이지 기억
  start_secure_session();
  $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? $cfg['admin_home'];
  header('Location: ' . $cfg['admin_login']);
  exit;
}
