<?php
require('koneksi.php');
require_once(__DIR__ . '/security.php');

$isAjax = tm_is_ajax_request();
$username = tm_user_username();

if ($username === null) {
    if ($isAjax) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Sesi login tidak ditemukan.']);
        exit();
    }
    header('Location: ../login-page.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tm_verify_csrf()) {
    if ($isAjax) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.']);
        exit();
    }
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Permintaan hapus tidak valid atau kedaluwarsa.',
    ];
    header('Location: ../dashboard.php');
    exit();
}

$id = isset($_POST['task_id']) ? (int) $_POST['task_id'] : 0;

if ($id <= 0) {
    if ($isAjax) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'ID tugas tidak valid.']);
        exit();
    }
    header('Location: ../dashboard.php');
    exit();
}

$stmt = $koneksi->prepare('DELETE FROM task WHERE task_id = ? AND username = ?');
$stmt->bind_param('is', $id, $username);
$ok = $stmt->execute() && $stmt->affected_rows > 0;
$stmt->close();

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => (bool) $ok]);
    exit();
}

$_SESSION['flash'] = [
    'type' => $ok ? 'success' : 'error',
    'message' => $ok ? 'Tugas berhasil dihapus.' : 'Tugas tidak ditemukan atau gagal dihapus.',
];
header('Location: ../dashboard.php');
exit();
