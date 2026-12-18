<?php
require('koneksi.php');
require_once(__DIR__ . '/security.php');

$username = tm_require_user('../login-page.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tm_verify_csrf()) {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Permintaan tidak valid atau sesi formulir kedaluwarsa.',
    ];
    header('Location: ../profile-page.php');
    exit();
}

$action = $_POST['action'] ?? '';

if ($action === 'update_info') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($name === '' || $email === '') {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Nama lengkap dan email wajib diisi.'];
        header('Location: ../profile-page.php');
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Format alamat email tidak valid.'];
        header('Location: ../profile-page.php');
        exit();
    }

    $stmt = $koneksi->prepare('UPDATE users SET name = ?, email = ? WHERE username = ?');
    $stmt->bind_param('sss', $name, $email, $username);

    if ($stmt->execute()) {
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Informasi profil berhasil diperbarui.'];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Gagal menyimpan perubahan profil.'];
    }
    $stmt->close();
    header('Location: ../profile-page.php');
    exit();
}

if ($action === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (trim($currentPassword) === '' || trim($newPassword) === '' || trim($confirmPassword) === '') {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Semua kolom password wajib diisi.'];
        header('Location: ../profile-page.php#security');
        exit();
    }

    if (strlen($newPassword) < 6) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Password baru minimal 6 karakter.'];
        header('Location: ../profile-page.php#security');
        exit();
    }

    if ($newPassword !== $confirmPassword) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Konfirmasi password baru tidak cocok.'];
        header('Location: ../profile-page.php#security');
        exit();
    }

    $sel = $koneksi->prepare('SELECT password FROM users WHERE username = ? LIMIT 1');
    $sel->bind_param('s', $username);
    $sel->execute();
    $user = $sel->get_result()->fetch_assoc();
    $sel->close();

    if (!$user || !password_verify($currentPassword, $user['password'])) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Password saat ini tidak sesuai.'];
        header('Location: ../profile-page.php#security');
        exit();
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $upd = $koneksi->prepare('UPDATE users SET password = ? WHERE username = ?');
    $upd->bind_param('ss', $newHash, $username);

    if ($upd->execute()) {
        session_regenerate_id(true);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Password berhasil diperbarui.'];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Gagal mengubah password. Silakan coba lagi.'];
    }
    $upd->close();
    header('Location: ../profile-page.php#security');
    exit();
}

header('Location: ../profile-page.php');
exit();
