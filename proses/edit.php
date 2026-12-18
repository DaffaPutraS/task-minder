<?php
require('koneksi.php');
require_once(__DIR__ . '/security.php');

$username = tm_require_user('../login-page.php');

$redirectTarget = (isset($_POST['redirect']) && $_POST['redirect'] === 'calendar')
    ? '../calendar-page.php'
    : '../dashboard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tm_verify_csrf()) {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Permintaan tidak valid atau sesi formulir kedaluwarsa.',
    ];
    header('Location: ' . $redirectTarget);
    exit();
}

$id = isset($_POST['task_id']) ? (int) $_POST['task_id'] : 0;
$taskname = isset($_POST['task_name']) ? trim($_POST['task_name']) : '';
$date = isset($_POST['date']) ? trim($_POST['date']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$priority = isset($_POST['priority']) && in_array($_POST['priority'], ['low', 'medium', 'high'], true)
    ? $_POST['priority']
    : 'medium';

if ($id <= 0 || $taskname === '' || $date === '' || $description === '') {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Data tugas tidak lengkap.',
    ];
    header('Location: ' . $redirectTarget);
    exit();
}

$stmt = $koneksi->prepare('UPDATE task SET task_name = ?, date = ?, description = ?, priority = ? WHERE task_id = ? AND username = ?');
$stmt->bind_param('ssssis', $taskname, $date, $description, $priority, $id, $username);

if ($stmt->execute()) {
    $_SESSION['flash'] = [
        'type' => 'success',
        'message' => 'Perubahan tugas berhasil disimpan.',
    ];
    $stmt->close();
    header('Location: ' . $redirectTarget);
    exit();
}

$_SESSION['flash'] = [
    'type' => 'error',
    'message' => 'Gagal memperbarui tugas. Silakan coba lagi.',
];
$stmt->close();
header('Location: ../edit-page.php?task_id=' . $id);
exit();
