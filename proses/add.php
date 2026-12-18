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

$taskname = isset($_POST['task_name']) ? trim($_POST['task_name']) : '';
$date = isset($_POST['date']) ? trim($_POST['date']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$priority = isset($_POST['priority']) && in_array($_POST['priority'], ['low', 'medium', 'high'], true)
    ? $_POST['priority']
    : 'medium';

if ($taskname === '' || $date === '' || $description === '') {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Semua kolom tugas wajib diisi.',
    ];
    header('Location: ' . (isset($_POST['redirect']) ? $redirectTarget : '../add-page.php'));
    exit();
}

$status = 'pending';
$stmt = $koneksi->prepare('INSERT INTO task (username, task_name, date, description, status, priority) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->bind_param('ssssss', $username, $taskname, $date, $description, $status, $priority);

if ($stmt->execute()) {
    $_SESSION['flash'] = [
        'type' => 'success',
        'message' => 'Tugas baru berhasil ditambahkan.',
    ];
    $stmt->close();
    header('Location: ' . $redirectTarget);
    exit();
}

$_SESSION['flash'] = [
    'type' => 'error',
    'message' => 'Gagal menyimpan tugas. Silakan coba lagi.',
];
$stmt->close();
header('Location: ../add-page.php');
exit();
