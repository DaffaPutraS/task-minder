<?php
require('koneksi.php');
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: ../login-page.php');
    exit();
}

$username = $_SESSION['username'];
$taskname = isset($_POST['task_name']) ? trim($_POST['task_name']) : '';
$date = isset($_POST['date']) ? trim($_POST['date']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$redirectTarget = (isset($_POST['redirect']) && $_POST['redirect'] === 'calendar')
    ? '../calendar-page.php'
    : '../dashboard.php';

if ($taskname === '' || $date === '' || $description === '') {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Semua kolom tugas wajib diisi.',
    ];
    header('Location: ' . (isset($_POST['redirect']) ? $redirectTarget : '../add-page.php'));
    exit();
}

$stmt = $koneksi->prepare('INSERT INTO task (username, task_name, date, description) VALUES (?, ?, ?, ?)');
$stmt->bind_param('ssss', $username, $taskname, $date, $description);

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
