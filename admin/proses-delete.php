<?php
include '../proses/koneksi.php';
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: login-page-admin.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id_user'])) {
    $id_user = (int) $_GET['id_user'];

    $stmt = $koneksi->prepare('DELETE FROM users WHERE id_user = ?');
    $stmt->bind_param('i', $id_user);

    if ($stmt->execute()) {
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Akun pengguna berhasil dihapus.',
        ];
    } else {
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'Gagal menghapus akun pengguna.',
        ];
    }

    $stmt->close();
    $koneksi->close();
    header('Location: index-admin.php');
    exit();
}

$koneksi->close();
header('Location: index-admin.php');
exit();
