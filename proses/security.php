<?php
/**
 * TaskMinder — Centralized Session Isolation & CSRF Security Helper
 */

function tm_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        if (!headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => $isHttps,
            ]);
        }
        session_start();
    }
}

/* ---------- Separated User & Admin Sessions ---------- */

function tm_user_username(): ?string
{
    tm_start_session();
    return isset($_SESSION['user_username']) && $_SESSION['user_username'] !== ''
        ? (string) $_SESSION['user_username']
        : null;
}

function tm_admin_username(): ?string
{
    tm_start_session();
    return isset($_SESSION['admin_username']) && $_SESSION['admin_username'] !== ''
        ? (string) $_SESSION['admin_username']
        : null;
}

function tm_login_user(string $username): void
{
    tm_start_session();
    session_regenerate_id(true);
    $_SESSION['user_username'] = $username;
    unset($_SESSION['username']);
}

function tm_login_admin(string $username): void
{
    tm_start_session();
    session_regenerate_id(true);
    $_SESSION['admin_username'] = $username;
    unset($_SESSION['username']);
}

function tm_logout_user(): void
{
    tm_start_session();
    unset($_SESSION['user_username'], $_SESSION['username'], $_SESSION['flash']);
    session_regenerate_id(true);
}

function tm_logout_admin(): void
{
    tm_start_session();
    unset($_SESSION['admin_username'], $_SESSION['username'], $_SESSION['admin_flash']);
    session_regenerate_id(true);
}

function tm_require_user(string $redirect = 'login-page.php'): string
{
    $user = tm_user_username();
    if ($user === null) {
        $_SESSION['msg'] = 'Anda harus login sebagai pengguna untuk mengakses halaman ini.';
        header('Location: ' . $redirect);
        exit();
    }
    return $user;
}

function tm_require_admin(string $redirect = 'login-page-admin.php'): string
{
    $admin = tm_admin_username();
    if ($admin === null) {
        $_SESSION['admin_msg'] = 'Anda harus login sebagai administrator untuk mengakses panel admin.';
        header('Location: ' . $redirect);
        exit();
    }
    return $admin;
}

/* ---------- CSRF Protection ---------- */

function tm_csrf_token(): string
{
    tm_start_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function tm_csrf_field(): string
{
    $token = htmlspecialchars(tm_csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function tm_verify_csrf(?string $submittedToken = null): bool
{
    tm_start_session();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($sessionToken === '') {
        return false;
    }

    if ($submittedToken === null) {
        $submittedToken = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';
    }

    return is_string($submittedToken) && $submittedToken !== '' && hash_equals($sessionToken, $submittedToken);
}

function tm_is_ajax_request(): bool
{
    return (
        (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    );
}
