<?php
require('proses/koneksi.php');
require_once('proses/security.php');
tm_start_session();

if (tm_user_username() !== null) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$oldName = '';
$oldEmail = '';
$oldUsername = '';

if (isset($_POST['submit'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $repass = $_POST['repassword'] ?? '';

    $oldName = $name;
    $oldEmail = $email;
    $oldUsername = $username;

    if (!tm_verify_csrf()) {
        $error = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman.';
    } elseif ($name === '' || $email === '' || $username === '' || trim($password) === '' || trim($repass) === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format alamat email tidak valid.';
    } elseif ($password !== $repass) {
        $error = 'Konfirmasi password tidak cocok. Silakan periksa kembali.';
    } else {
        $checkStmt = $koneksi->prepare('SELECT id_user FROM users WHERE username = ? LIMIT 1');
        $checkStmt->bind_param('s', $username);
        $checkStmt->execute();
        $exists = $checkStmt->get_result()->num_rows > 0;
        $checkStmt->close();

        if ($exists) {
            $error = 'Username tersebut sudah terdaftar. Pilih username lain.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $koneksi->prepare('INSERT INTO users (username, name, email, password) VALUES (?, ?, ?, ?)');
            $insertStmt->bind_param('ssss', $username, $name, $email, $hashed);

            if ($insertStmt->execute()) {
                $insertStmt->close();
                $_SESSION['auth_success'] = 'Akun berhasil dibuat. Silakan masuk dengan username dan password Anda.';
                header('Location: login-page.php');
                exit();
            } else {
                $insertStmt->close();
                $error = 'Gagal membuat akun. Silakan coba beberapa saat lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | TaskMinder</title>
    <link rel="icon" href="img/logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="css/tokens.css?v=<?php echo @filemtime(__DIR__ . '/css/tokens.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/app-shell.css?v=<?php echo @filemtime(__DIR__ . '/css/app-shell.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/style-auth.css?v=<?php echo @filemtime(__DIR__ . '/css/style-auth.css') ?: '2'; ?>">
</head>

<body>
    <main class="auth-page">
        <!-- Left Brand Showcase -->
        <aside class="auth-showcase">
            <a href="index.php" class="auth-brand">
                <span class="auth-brand-mark">
                    <img src="img/logo.png" alt="Logo TaskMinder">
                </span>
                <span>TaskMinder</span>
            </a>

            <div class="auth-showcase-body">
                <div class="auth-showcase-kicker">
                    <i class="ph ph-sparkle"></i>
                    <span>Gratis & Langsung Siap Pakai</span>
                </div>
                <h1 class="auth-showcase-title">Mulai kelola tugas dengan ritme yang lebih tenang.</h1>
                <p class="auth-showcase-copy">
                    Buat akun dalam hitungan detik untuk menyimpan tugas, memantau countdown tenggat, dan melihat seluruh jadwal Anda di kalender.
                </p>

                <div class="auth-mini-card" aria-hidden="true">
                    <div class="auth-mini-row">
                        <span><i class="ph ph-check-circle" style="color: var(--accent-600); margin-right:6px;"></i>Kartu Tugas & Pencarian Instan</span>
                    </div>
                    <div class="auth-mini-row">
                        <span><i class="ph ph-calendar-check" style="color: var(--accent-600); margin-right:6px;"></i>Kalender Interaktif Tersinkron</span>
                    </div>
                </div>
            </div>

            <div class="auth-showcase-foot">
                &copy; <?php echo date('Y'); ?> TaskMinder · Kelola tugas lebih tenang.
            </div>
        </aside>

        <!-- Right Register Form -->
        <section class="auth-form-side">
            <div class="auth-card">
                <a href="index.php" class="auth-back-link">
                    <i class="ph ph-arrow-left"></i>
                    <span>Kembali ke Beranda</span>
                </a>

                <h2 class="auth-heading">Buat akun baru</h2>
                <p class="auth-subheading">Lengkapi data singkat berikut untuk mulai menggunakan TaskMinder.</p>

                <?php if ($error !== ''): ?>
                    <div class="auth-alert is-error" role="alert">
                        <i class="ph ph-warning-circle"></i>
                        <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <form action="register-page.php" method="POST" class="auth-form" id="register-form" data-submit-lock>
                    <?php echo tm_csrf_field(); ?>
                    <div class="tm-field">
                        <label class="tm-label" for="name">Nama Lengkap</label>
                        <div class="input-icon-wrap">
                            <i class="ph ph-identification-card input-lead-icon"></i>
                            <input type="text"
                                   id="name"
                                   name="name"
                                   class="tm-input"
                                   autocomplete="name"
                                   placeholder="Nama lengkap Anda"
                                   value="<?php echo htmlspecialchars($oldName, ENT_QUOTES, 'UTF-8'); ?>"
                                   required>
                        </div>
                    </div>

                    <div class="tm-field">
                        <label class="tm-label" for="InputEmail">Email</label>
                        <div class="input-icon-wrap">
                            <i class="ph ph-envelope-simple input-lead-icon"></i>
                            <input type="email"
                                   id="InputEmail"
                                   name="email"
                                   class="tm-input"
                                   autocomplete="email"
                                   placeholder="nama@email.com"
                                   value="<?php echo htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8'); ?>"
                                   required>
                        </div>
                    </div>

                    <div class="tm-field">
                        <label class="tm-label" for="username">Username</label>
                        <div class="input-icon-wrap">
                            <i class="ph ph-at input-lead-icon"></i>
                            <input type="text"
                                   id="username"
                                   name="username"
                                   class="tm-input"
                                   autocomplete="username"
                                   placeholder="Pilih username unik"
                                   value="<?php echo htmlspecialchars($oldUsername, ENT_QUOTES, 'UTF-8'); ?>"
                                   required>
                        </div>
                    </div>

                    <div class="tm-field">
                        <label class="tm-label" for="InputPassword">
                            <span>Password</span>
                            <span class="tm-field-hint" id="strength-label"></span>
                        </label>
                        <div class="input-icon-wrap has-toggle">
                            <i class="ph ph-lock input-lead-icon"></i>
                            <input type="password"
                                   id="InputPassword"
                                   name="password"
                                   class="tm-input"
                                   autocomplete="new-password"
                                   placeholder="Minimal 6 karakter"
                                   required>
                            <button type="button" class="password-toggle-btn" data-toggle-password="InputPassword" aria-label="Tampilkan atau sembunyikan password">
                                <i class="ph ph-eye"></i>
                            </button>
                        </div>
                        <div class="strength-meter" aria-hidden="true">
                            <div class="strength-bar" id="strength-bar"></div>
                        </div>
                    </div>

                    <div class="tm-field">
                        <label class="tm-label" for="InputRePassword">
                            <span>Konfirmasi Password</span>
                            <span class="tm-field-hint" id="match-label"></span>
                        </label>
                        <div class="input-icon-wrap has-toggle">
                            <i class="ph ph-lock-key input-lead-icon"></i>
                            <input type="password"
                                   id="InputRePassword"
                                   name="repassword"
                                   class="tm-input"
                                   autocomplete="new-password"
                                   placeholder="Ulangi password"
                                   required>
                            <button type="button" class="password-toggle-btn" data-toggle-password="InputRePassword" aria-label="Tampilkan atau sembunyikan konfirmasi password">
                                <i class="ph ph-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" name="submit" value="1" class="tm-btn tm-btn-primary auth-submit-btn">
                        <span>Daftar Akun</span>
                        <i class="ph ph-arrow-right"></i>
                    </button>
                </form>

                <div class="auth-footer-links">
                    Sudah punya akun? <a href="login-page.php">Masuk di sini</a>
                </div>
            </div>
        </section>
    </main>

    <script src="js/app-ui.js?v=<?php echo @filemtime(__DIR__ . '/js/app-ui.js') ?: '2'; ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const input = document.getElementById(btn.dataset.togglePassword);
                    if (!input) return;
                    const isHidden = input.type === 'password';
                    input.type = isHidden ? 'text' : 'password';
                    btn.innerHTML = isHidden ? '<i class="ph ph-eye-slash"></i>' : '<i class="ph ph-eye"></i>';
                });
            });

            const pass = document.getElementById('InputPassword');
            const repass = document.getElementById('InputRePassword');
            const bar = document.getElementById('strength-bar');
            const strengthLabel = document.getElementById('strength-label');
            const matchLabel = document.getElementById('match-label');

            pass?.addEventListener('input', () => {
                const v = pass.value;
                let score = 0;
                if (v.length >= 6) score++;
                if (v.length >= 10) score++;
                if (/[A-Z]/.test(v) && /[0-9]/.test(v)) score++;
                if (/[^A-Za-z0-9]/.test(v)) score++;

                const map = [
                    { w: '0%', c: 'transparent', t: '' },
                    { w: '28%', c: '#E11D48', t: 'Lemah' },
                    { w: '56%', c: '#D97706', t: 'Cukup' },
                    { w: '82%', c: '#0D9488', t: 'Kuat' },
                    { w: '100%', c: '#059669', t: 'Sangat kuat' },
                ];
                const state = v.length === 0 ? map[0] : map[Math.max(1, score)];
                bar.style.width = state.w;
                bar.style.background = state.c;
                strengthLabel.textContent = state.t;
                strengthLabel.style.color = state.c;
                syncMatch();
            });

            function syncMatch() {
                if (!repass || !repass.value) {
                    matchLabel.textContent = '';
                    return;
                }
                if (pass.value === repass.value) {
                    matchLabel.textContent = 'Cocok';
                    matchLabel.style.color = '#059669';
                } else {
                    matchLabel.textContent = 'Belum cocok';
                    matchLabel.style.color = '#E11D48';
                }
            }

            repass?.addEventListener('input', syncMatch);
        });
    </script>
</body>

</html>
