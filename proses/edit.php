<?php
require('koneksi.php');
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: ../login-page.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['task_id']) ? (int) $_POST['task_id'] : 0;
    $username = $_SESSION['username'];
    $taskname = isset($_POST['task_name']) ? trim($_POST['task_name']) : '';
    $date = isset($_POST['date']) ? trim($_POST['date']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $redirectTarget = (isset($_POST['redirect']) && $_POST['redirect'] === 'calendar')
        ? '../calendar-page.php'
        : '../dashboard.php';

    if ($id <= 0 || $taskname === '' || $date === '' || $description === '') {
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'Data tugas tidak lengkap.',
        ];
        header('Location: ' . $redirectTarget);
        exit();
    }

    $stmt = $koneksi->prepare('UPDATE task SET task_name = ?, date = ?, description = ? WHERE task_id = ? AND username = ?');
    $stmt->bind_param('sssis', $taskname, $date, $description, $id, $username);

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
}

header('Location: ../dashboard.php');
exit();
