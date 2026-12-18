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
$nextStatus = isset($_POST['status']) && in_array($_POST['status'], ['pending', 'done'], true)
    ? $_POST['status']
    : null;

if ($taskId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'ID tugas tidak valid.']);
    exit();
}

$sel = $koneksi->prepare('SELECT status, date FROM task WHERE task_id = ? AND username = ? LIMIT 1');
$sel->bind_param('is', $taskId, $username);
$sel->execute();
$row = $sel->get_result()->fetch_assoc();
$sel->close();

if (!$row) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Tugas tidak ditemukan.']);
    exit();
}

if ($nextStatus === null) {
    $nextStatus = ($row['status'] === 'done') ? 'pending' : 'done';
}

$upd = $koneksi->prepare('UPDATE task SET status = ? WHERE task_id = ? AND username = ?');
$upd->bind_param('sis', $nextStatus, $taskId, $username);
$ok = $upd->execute();
$upd->close();

echo json_encode([
    'ok' => (bool) $ok,
    'task_id' => $taskId,
    'status' => $nextStatus,
    'date' => $row['date'],
]);
