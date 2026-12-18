<?php
include '../proses/koneksi.php';
require_once '../proses/security.php';

tm_require_admin('login-page-admin.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tm_verify_csrf()) {
    $_SESSION['admin_flash'] = [
        'type' => 'error',
        'message' => 'Permintaan hapus tidak valid atau sesi kedaluwarsa.',
    ];
    $koneksi->close();
    header('Location: index-admin.php');
    exit();
}

$id_user = isset($_POST['id_user']) ? (int) $_POST['id_user'] : 0;

if ($id_user > 0) {
    $stmt = $koneksi->prepare('DELETE FROM users WHERE id_user = ?');
    $stmt->bind_param('i', $id_user);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $_SESSION['admin_flash'] = [
            'type' => 'success',
            'message' => 'Akun pengguna berhasil dihapus.',
        ];
    } else {
        $_SESSION['admin_flash'] = [
            'type' => 'error',
            'message' => 'Pengguna tidak ditemukan atau gagal dihapus.',
        ];
    }
    $stmt->close();
} else {
    $_SESSION['admin_flash'] = [
        'type' => 'error',
        'message' => 'ID pengguna tidak valid.',
    ];
}

$koneksi->close();
header('Location: index-admin.php');
exit();
