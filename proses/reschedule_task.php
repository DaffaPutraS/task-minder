<?php
require('koneksi.php');
require_once(__DIR__ . '/security.php');

header('Content-Type: application/json; charset=utf-8');

$username = tm_user_username();
if ($username === null) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Sesi login tidak ditemukan.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tm_verify_csrf()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Token keamanan tidak valid.']);
    exit();
}

$taskId = isset($_POST['task_id']) ? (int) $_POST['task_id'] : 0;
$newDate = isset($_POST['date']) ? trim($_POST['date']) : '';

if ($taskId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Parameter tugas atau format tanggal tidak valid.']);
    exit();
}

$upd = $koneksi->prepare('UPDATE task SET date = ? WHERE task_id = ? AND username = ?');
$upd->bind_param('sis', $newDate, $taskId, $username);
$ok = $upd->execute();
$upd->close();

if (!$ok) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Gagal menyimpan jadwal baru.']);
    exit();
}

echo json_encode([
    'ok' => true,
    'task_id' => $taskId,
    'date' => $newDate,
]);
