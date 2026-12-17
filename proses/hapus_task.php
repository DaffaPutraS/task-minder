<?php
require('koneksi.php');
session_start();

$isAjax = (
    (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
);

if (!isset($_SESSION['username'])) {
    if ($isAjax) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Unauthorized']);
        exit();
    }
    header('Location: ../login-page.php');
    exit();
}

$id = isset($_GET['task_id']) ? (int) $_GET['task_id'] : 0;
$username = $_SESSION['username'];

if ($id > 0) {
    $stmt = $koneksi->prepare('DELETE FROM task WHERE task_id = ? AND username = ?');
    $stmt->bind_param('is', $id, $username);
    $ok = $stmt->execute();
    $stmt->close();

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => (bool) $ok]);
        exit();
    }

    $_SESSION['flash'] = [
        'type' => $ok ? 'success' : 'error',
        'message' => $ok ? 'Tugas berhasil dihapus.' : 'Gagal menghapus tugas.',
    ];
}

header('Location: ../dashboard.php');
exit();
