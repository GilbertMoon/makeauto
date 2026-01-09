<?php
// 공통 함수 모음
// - XSS 방지 출력
// - POST/Redirect/Flash
// - 간단 CSRF 토큰

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_post(): bool {
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function flash_set(string $message, string $type = 'ok'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function flash_get(): ?array {
    if (!isset($_SESSION['flash'])) return null;
    $v = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $v;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        die('잘못된 요청입니다(CSRF).');
    }
}
?>
