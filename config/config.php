<?php
// /config/config.php

declare(strict_types=1);

return [
  'db' => [
    'host' => 'mysql-1205a221-gmoon-f51f.g.aivencloud.com',
    'port' => 18936,
    'name' => 'if0_40835904_demo',
    'user' => 'avnadmin',
    'pass' => 'AVNS__u6cKAeSQ_VM3to8AX0',
    'charset' => 'utf8mb4',
  ],

  // 세션 쿠키 보안 옵션
  'session' => [
    'cookie_secure' => false, // HTTPS면 true 권장
    'cookie_samesite' => 'Lax',
  ],

  // 로그인 성공 후 이동
  'admin_home' => '/admin/index.php',
  'admin_login' => '/admin/login.php',
];
