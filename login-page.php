<?php
require('proses/koneksi.php');
require_once('proses/security.php');
tm_start_session();

if (tm_user_username() !== null) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$infoMsg = $_SESSION['msg'] ?? '';
unset($_SESSION['msg']);
$flashSuccess = $_SESSION['auth_success'] ?? '';
unset($_SESSION['auth_success']);
$oldUsername = '';

function writeLoginLog($logData)
{
    $logFile = 'logs/log.json';
    $currentLogs = file_exists($logFile) ? json_decode(file_get_contents($logFile), true) : [];
    if (!is_array($currentLogs)) {
        $currentLogs = [];
    }
    $currentLogs[] = $logData;
    file_put_contents($logFile, json_encode($currentLogs, JSON_PRETTY_PRINT));
}

if (isset($_POST['submit'])) {
    date_default_timezone_set('Asia/Jakarta');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $userCaptcha = trim($_POST['kodecaptcha'] ?? '');
    $captchaSession = $_SESSION['code'] ?? '';
    $oldUsername = $username;

    if (!tm_verify_csrf()) {
        $error = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.';
    } elseif ($userCaptcha === '' || $userCaptcha !== $captchaSession) {
        $error = 'Kode CAPTCHA tidak sesuai. Silakan muat ulang dan coba lagi.';
    } elseif ($username === '' || trim($password) === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $koneksi->prepare('SELECT username, password FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user) {
            if (password_verify($password, $user['password'])) {
                tm_login_user($user['username']);
                $_SESSION['flash'] = [
                    'type' => 'success',
                    'message' => 'Selamat datang kembali, ' . $user['username'] . '.',
                ];
                writeLoginLog([
                    'username' => $user['username'],
                    'timestamp' => date('Y-m-d H:i:s'),
                    'status' => 'success',
                ]);
                header('Location: dashboard.php');
                exit();
            } else {
                writeLoginLog([
                    'username' => $username,
                    'timestamp' => date('Y-m-d H:i:s'),
                    'status' => 'failed',
                    'reason' => 'Password salah',
                ]);
                $error = 'Password yang Anda masukkan tidak sesuai.';
            }
        } else {
            writeLoginLog([
                'username' => $username,
                'timestamp' => date('Y-m-d H:i:s'),
                'status' => 'failed',
                'reason' => 'Username tidak ada',
            ]);
            $error = 'Username tidak ditemukan. Pastikan ejaan sudah benar atau daftar akun baru.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | TaskMinder</title>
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
                    <i class="ph ph-check-circle"></i>
                    <span>Ruang Kerja Produktif</span>
                </div>
                <h1 class="auth-showcase-title">Kembali fokus pada prioritas hari ini.</h1>
                <p class="auth-showcase-copy">
                    Seluruh tugas, tenggat waktu, dan jadwal kalender Anda sudah tersusun rapi—tinggal masuk dan lanjutkan progres Anda.
                </p>

                <div class="auth-mini-card" aria-hidden="true">
                    <div class="auth-mini-row">
                        <span>Review Desain Antarmuka</span>
                        <span class="tm-badge tm-badge-soon"><span class="tm-badge-dot"></span>Hari ini</span>
                    </div>
                    <div class="auth-mini-row">
                        <span>Sinkronisasi Jadwal Mingguan</span>
                        <span class="tm-badge tm-badge-upcoming"><span class="tm-badge-dot"></span>4 hari lagi</span>
                    </div>
                </div>
            </div>

            <div class="auth-showcase-foot">
                &copy; <?php echo date('Y'); ?> TaskMinder · Kelola tugas lebih tenang.
            </div>
        </aside>

        <!-- Right Login Form -->
        <section class="auth-form-side">
            <div class="auth-card">
                <a href="index.php" class="auth-back-link">
                    <i class="ph ph-arrow-left"></i>
                    <span>Kembali ke Beranda</span>
                </a>

                <h2 class="auth-heading">Masuk ke akun Anda</h2>
                <p class="auth-subheading">Masukkan username, password, dan kode verifikasi di bawah.</p>

                <?php if ($flashSuccess !== ''): ?>
                    <div class="auth-alert is-success" role="status">
                        <i class="ph ph-check-circle"></i>
                        <span><?php echo htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($infoMsg !== ''): ?>
                    <div class="auth-alert is-info" role="status">
                        <i class="ph ph-info"></i>
                        <span><?php echo htmlspecialchars($infoMsg, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="auth-alert is-error" role="alert">
                        <i class="ph ph-warning-circle"></i>
                        <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <form action="login-page.php" method="POST" class="auth-form" data-submit-lock>
                    <?php echo tm_csrf_field(); ?>
                    <div class="tm-field">
                        <label class="tm-label" for="username">Username</label>
                        <div class="input-icon-wrap">
                            <i class="ph ph-user input-lead-icon"></i>
                            <input type="text"
                                   id="username"
                                   name="username"
                                   class="tm-input"
                                   autocomplete="username"
                                   placeholder="Masukkan username"
                                   value="<?php echo htmlspecialchars($oldUsername, ENT_QUOTES, 'UTF-8'); ?>"
                                   required>
                        </div>
                    </div>

                    <div class="tm-field">
                        <label class="tm-label" for="password">Password</label>
                        <div class="input-icon-wrap has-toggle">
                            <i class="ph ph-lock input-lead-icon"></i>
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="tm-input"
                                   autocomplete="current-password"
                                   placeholder="Masukkan password"
                                   required>
                            <button type="button" class="password-toggle-btn" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan password">
                                <i class="ph ph-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="tm-field">
                        <label class="tm-label" for="kodecaptcha">Kode Verifikasi</label>
                        <div class="captcha-row">
                            <div class="captcha-frame">
                                <img id="captcha-img" alt="Kode CAPTCHA">
                            </div>
                            <button type="button" class="captcha-refresh-btn" id="refresh-captcha-btn">
                                <i class="ph ph-arrows-clockwise"></i>
                                <span>Muat Ulang</span>
                            </button>
                        </div>
                        <div class="input-icon-wrap" style="margin-top: 6px;">
                            <i class="ph ph-shield-check input-lead-icon"></i>
                            <input type="text"
                                   id="kodecaptcha"
                                   name="kodecaptcha"
                                   class="tm-input tabular-nums"
                                   maxlength="5"
                                   autocomplete="off"
                                   placeholder="Ketik 5 karakter di atas"
                                   required>
                        </div>
                    </div>

                    <button type="submit" name="submit" value="1" class="tm-btn tm-btn-primary auth-submit-btn">
                        <span>Masuk</span>
                        <i class="ph ph-arrow-right"></i>
                    </button>
                </form>

                <div class="auth-footer-links">
                    Belum punya akun? <a href="register-page.php">Daftar sekarang</a>
                </div>
            </div>
        </section>
    </main>

    <script src="js/app-ui.js?v=<?php echo @filemtime(__DIR__ . '/js/app-ui.js') ?: '2'; ?>"></script>
    <script>
        async function loadCaptcha() {
            const img = document.getElementById('captcha-img');
            const btn = document.getElementById('refresh-captcha-btn');
            if (!img) return;

            btn?.classList.add('is-spinning');
            try {
                const res = await fetch('proses/captcha.php?' + Date.now());
                const base64 = await res.text();
                img.src = 'data:image/jpeg;base64,' + base64.trim();
            } catch (err) {
                console.error('Captcha load failed:', err);
            } finally {
                window.setTimeout(() => btn?.classList.remove('is-spinning'), 420);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadCaptcha();
            document.getElementById('refresh-captcha-btn')?.addEventListener('click', loadCaptcha);

            document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const input = document.getElementById(btn.dataset.togglePassword);
                    if (!input) return;
                    const isHidden = input.type === 'password';
                    input.type = isHidden ? 'text' : 'password';
                    btn.innerHTML = isHidden ? '<i class="ph ph-eye-slash"></i>' : '<i class="ph ph-eye"></i>';
                });
            });
        });
    </script>
</body>

</html>
