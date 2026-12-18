<?php
require_once('proses/security.php');
$username = tm_require_user('login-page.php');

require('proses/koneksi.php');

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Ambil info akun user
$userStmt = $koneksi->prepare('SELECT id_user, name, username, email FROM users WHERE username = ? LIMIT 1');
$userStmt->bind_param('s', $username);
$userStmt->execute();
$userInfo = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

$displayName = $userInfo['name'] ?? $username;
$displayEmail = $userInfo['email'] ?? '';
$userInitial = strtoupper(substr($displayName ?: $username, 0, 1));

// Ringkasan tugas user
$statStmt = $koneksi->prepare("SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) AS done_count FROM task WHERE username = ?");
$statStmt->bind_param('s', $username);
$statStmt->execute();
$statRow = $statStmt->get_result()->fetch_assoc();
$statStmt->close();

$totalTasks = (int) ($statRow['total'] ?? 0);
$doneTasks = (int) ($statRow['done_count'] ?? 0);
$activeTasks = max(0, $totalTasks - $doneTasks);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil &amp; Keamanan | TaskMinder</title>
    <link rel="icon" href="img/logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="css/tokens.css?v=<?php echo @filemtime(__DIR__ . '/css/tokens.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/app-shell.css?v=<?php echo @filemtime(__DIR__ . '/css/app-shell.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/style-profile.css?v=<?php echo @filemtime(__DIR__ . '/css/style-profile.css') ?: '2'; ?>">
</head>

<body>
    <a href="#main-content" class="skip-link">Lewati ke pengaturan profil</a>

    <?php if ($flash): ?>
        <div id="tm-flash-data"
             data-type="<?php echo htmlspecialchars($flash['type'] ?? 'success', ENT_QUOTES, 'UTF-8'); ?>"
             data-message="<?php echo htmlspecialchars($flash['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
             hidden></div>
    <?php endif; ?>

    <div class="app-shell">
        <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

        <!-- SIDEBAR -->
        <aside class="app-sidebar" id="app-sidebar" aria-label="Navigasi utama">
            <div class="sidebar-header">
                <a href="dashboard.php" class="sidebar-brand">
                    <span class="sidebar-brand-mark">
                        <img src="img/logo.png" alt="Logo TaskMinder">
                    </span>
                    <span class="sidebar-brand-text">
                        <span class="sidebar-brand-name">TaskMinder</span>
                        <span class="sidebar-brand-tag">Workspace</span>
                    </span>
                </a>
                <button type="button"
                        class="sidebar-collapse-btn"
                        id="sidebar-collapse-btn"
                        aria-label="Perkecil atau perluas sidebar"
                        aria-expanded="true">
                    <i class="ph ph-sidebar-simple"></i>
                </button>
            </div>

            <nav class="sidebar-nav">
                <span class="sidebar-section-label">Menu Utama</span>
                <a href="dashboard.php" class="nav-item" data-tooltip="Dashboard">
                    <i class="ph ph-squares-four"></i>
                    <span class="nav-item-label">Dashboard</span>
                    <span class="nav-item-badge"><?php echo $activeTasks; ?></span>
                </a>
                <a href="calendar-page.php" class="nav-item" data-tooltip="Kalender">
                    <i class="ph ph-calendar-blank"></i>
                    <span class="nav-item-label">Kalender</span>
                </a>

                <div class="sidebar-divider"></div>
                <span class="sidebar-section-label">Akun</span>
                <a href="profile-page.php" class="nav-item is-active" data-tooltip="Profil & Keamanan" aria-current="page">
                    <i class="ph ph-user-circle"></i>
                    <span class="nav-item-label">Profil &amp; Keamanan</span>
                </a>
                <a href="index.php" class="nav-item" data-tooltip="Beranda">
                    <i class="ph ph-house"></i>
                    <span class="nav-item-label">Beranda</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="proses/logout.php" class="nav-item is-danger" data-tooltip="Keluar">
                    <i class="ph ph-sign-out"></i>
                    <span class="nav-item-label">Keluar</span>
                </a>
            </div>
        </aside>

        <!-- MAIN WORKSPACE -->
        <div class="app-main">
            <header class="app-topbar">
                <div class="topbar-left">
                    <button type="button"
                            class="mobile-menu-btn"
                            id="mobile-menu-btn"
                            aria-label="Buka menu navigasi"
                            aria-expanded="false">
                        <i class="ph ph-list"></i>
                    </button>
                    <div class="topbar-title-group">
                        <h1 class="topbar-title">Profil &amp; Keamanan</h1>
                        <span class="topbar-subtitle">Kelola data akun dan kata sandi Anda</span>
                    </div>
                </div>

                <div class="topbar-right">
                    <a href="dashboard.php" class="tm-btn tm-btn-secondary tm-btn-sm">
                        <i class="ph ph-arrow-left"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
            </header>

            <main class="app-content" id="main-content">
                <div class="profile-layout">
                    <!-- Left Account Summary -->
                    <aside class="profile-summary-card">
                        <div class="profile-hero-avatar">
                            <img src="img/profile-picture.png" alt="Foto profil <?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>" onerror="this.remove(); this.parentElement.textContent='<?php echo $userInitial; ?>';">
                        </div>
                        <div>
                            <div class="profile-hero-name"><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="profile-hero-handle">@<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="profile-hero-email"><?php echo htmlspecialchars($displayEmail ?: 'Email belum diatur', ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>

                        <div class="profile-mini-stats">
                            <div class="profile-mini-stat">
                                <strong><?php echo $totalTasks; ?></strong>
                                <span>Total</span>
                            </div>
                            <div class="profile-mini-stat">
                                <strong><?php echo $activeTasks; ?></strong>
                                <span>Aktif</span>
                            </div>
                            <div class="profile-mini-stat">
                                <strong><?php echo $doneTasks; ?></strong>
                                <span>Selesai</span>
                            </div>
                        </div>

                        <div class="profile-summary-actions">
                            <a href="proses/export_tasks.php" class="tm-btn tm-btn-secondary" style="width:100%;">
                                <i class="ph ph-download-simple"></i>
                                <span>Unduh Tugas (.CSV)</span>
                            </a>
                        </div>
                    </aside>

                    <!-- Right Forms Column -->
                    <div class="profile-forms-stack">
                        <!-- Card 1: Profile Details -->
                        <section class="settings-card" aria-labelledby="profile-info-heading">
                            <div class="settings-card-header">
                                <div class="settings-card-icon"><i class="ph ph-identification-card"></i></div>
                                <div>
                                    <h2 id="profile-info-heading">Informasi Profil</h2>
                                    <p>Perbarui nama tampilan dan alamat email akun Anda.</p>
                                </div>
                            </div>

                            <form action="proses/update_profile.php" method="POST" data-submit-lock>
                                <?php echo tm_csrf_field(); ?>
                                <input type="hidden" name="action" value="update_info">

                                <div class="settings-card-body">
                                    <div class="settings-grid-2">
                                        <div class="tm-field">
                                            <label class="tm-label" for="profile-name">Nama Lengkap</label>
                                            <input type="text"
                                                   id="profile-name"
                                                   name="name"
                                                   class="tm-input"
                                                   maxlength="70"
                                                   value="<?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>"
                                                   required>
                                        </div>

                                        <div class="tm-field">
                                            <label class="tm-label" for="profile-username">Username</label>
                                            <input type="text"
                                                   id="profile-username"
                                                   class="tm-input"
                                                   value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
                                                   readonly>
                                            <span class="tm-field-hint">Username bersifat tetap sebagai identitas ruang kerja.</span>
                                        </div>
                                    </div>

                                    <div class="tm-field">
                                        <label class="tm-label" for="profile-email">Alamat Email</label>
                                        <input type="email"
                                               id="profile-email"
                                               name="email"
                                               class="tm-input"
                                               maxlength="50"
                                               value="<?php echo htmlspecialchars($displayEmail, ENT_QUOTES, 'UTF-8'); ?>"
                                               placeholder="nama@email.com"
                                               required>
                                    </div>
                                </div>

                                <div class="settings-card-footer">
                                    <button type="submit" class="tm-btn tm-btn-primary">
                                        <i class="ph ph-floppy-disk"></i>
                                        <span>Simpan Profil</span>
                                    </button>
                                </div>
                            </form>
                        </section>

                        <!-- Card 2: Change Password -->
                        <section class="settings-card" id="security" aria-labelledby="security-heading">
                            <div class="settings-card-header">
                                <div class="settings-card-icon"><i class="ph ph-lock-key"></i></div>
                                <div>
                                    <h2 id="security-heading">Ganti Password</h2>
                                    <p>Gunakan password yang kuat dan unik untuk menjaga keamanan akun.</p>
                                </div>
                            </div>

                            <form action="proses/update_profile.php" method="POST" data-submit-lock>
                                <?php echo tm_csrf_field(); ?>
                                <input type="hidden" name="action" value="change_password">

                                <div class="settings-card-body">
                                    <div class="tm-field">
                                        <label class="tm-label" for="current-password">Password Saat Ini</label>
                                        <div class="input-icon-wrap has-toggle">
                                            <input type="password"
                                                   id="current-password"
                                                   name="current_password"
                                                   class="tm-input"
                                                   autocomplete="current-password"
                                                   placeholder="Masukkan password Anda saat ini"
                                                   required>
                                            <button type="button" class="password-toggle-btn" data-toggle-password="current-password" aria-label="Tampilkan atau sembunyikan password">
                                                <i class="ph ph-eye"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="settings-grid-2">
                                        <div class="tm-field">
                                            <label class="tm-label" for="new-password">
                                                <span>Password Baru</span>
                                                <span class="tm-field-hint" id="strength-label"></span>
                                            </label>
                                            <div class="input-icon-wrap has-toggle">
                                                <input type="password"
                                                       id="new-password"
                                                       name="new_password"
                                                       class="tm-input"
                                                       minlength="6"
                                                       autocomplete="new-password"
                                                       placeholder="Minimal 6 karakter"
                                                       required>
                                                <button type="button" class="password-toggle-btn" data-toggle-password="new-password" aria-label="Tampilkan atau sembunyikan password baru">
                                                    <i class="ph ph-eye"></i>
                                                </button>
                                            </div>
                                            <div class="strength-meter" aria-hidden="true">
                                                <div class="strength-bar" id="strength-bar"></div>
                                            </div>
                                        </div>

                                        <div class="tm-field">
                                            <label class="tm-label" for="confirm-password">
                                                <span>Konfirmasi Password</span>
                                                <span class="tm-field-hint" id="match-label"></span>
                                            </label>
                                            <div class="input-icon-wrap has-toggle">
                                                <input type="password"
                                                       id="confirm-password"
                                                       name="confirm_password"
                                                       class="tm-input"
                                                       minlength="6"
                                                       autocomplete="new-password"
                                                       placeholder="Ulangi password baru"
                                                       required>
                                                <button type="button" class="password-toggle-btn" data-toggle-password="confirm-password" aria-label="Tampilkan atau sembunyikan konfirmasi password">
                                                    <i class="ph ph-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="settings-card-footer">
                                    <button type="submit" class="tm-btn tm-btn-primary">
                                        <i class="ph ph-shield-check"></i>
                                        <span>Perbarui Password</span>
                                    </button>
                                </div>
                            </form>
                        </section>
                    </div>
                </div>
            </main>
        </div>
    </div>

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

            const pass = document.getElementById('new-password');
            const conf = document.getElementById('confirm-password');
            const bar = document.getElementById('strength-bar');
            const sLabel = document.getElementById('strength-label');
            const mLabel = document.getElementById('match-label');

            function syncMatch() {
                if (!conf || !conf.value) {
                    mLabel.textContent = '';
                    return;
                }
                if (pass.value === conf.value) {
                    mLabel.textContent = 'Cocok';
                    mLabel.style.color = '#059669';
                } else {
                    mLabel.textContent = 'Belum cocok';
                    mLabel.style.color = '#E11D48';
                }
            }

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
                const st = v.length === 0 ? map[0] : map[Math.max(1, score)];
                bar.style.width = st.w;
                bar.style.background = st.c;
                sLabel.textContent = st.t;
                sLabel.style.color = st.c;
                syncMatch();
            });

            conf?.addEventListener('input', syncMatch);
        });
    </script>
</body>

</html>
