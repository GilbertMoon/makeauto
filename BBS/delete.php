<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (!is_post()) {
    http_response_code(405);
    die('Method Not Allowed');
}

csrf_verify();

$conn = db_connect();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    flash_set('삭제 대상이 올바르지 않습니다.', 'err');
    $conn->close();
    redirect('index.php');
}

$stmt = $conn->prepare('DELETE FROM messages WHERE id = ?');
if (!$stmt) {
    flash_set('DELETE 준비 실패: ' . h($conn->error), 'err');
    $conn->close();
    redirect('index.php');
}

$stmt->bind_param('i', $id);
if ($stmt->execute()) {
    flash_set('글이 삭제되었습니다.');
} else {
    flash_set('삭제 실패: ' . h($stmt->error), 'err');
}
$stmt->close();
$conn->close();

redirect('index.php');
?>
