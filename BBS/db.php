<?php
require_once __DIR__ . '/config.php';

/**
 * DB 연결을 생성해서 반환합니다.
 * - utf8mb4 설정
 * - 연결 실패 시 즉시 종료
 */
function db_connect(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die('DB 연결 실패: ' . htmlspecialchars($conn->connect_error));
    }

    // 한글/이모지 안전
    $conn->set_charset('utf8mb4');

    return $conn;
}
?>
