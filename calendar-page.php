<?php
require_once('proses/security.php');
$username = tm_require_user('login-page.php');

require('proses/koneksi.php');

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$stmt = $koneksi->prepare("SELECT COUNT(*) AS total FROM task WHERE username = ? AND status = 'pending'");
$stmt->bind_param('s', $username);
$stmt->execute();
$totalTasks = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
$stmt->close();

$userInitial = strtoupper(substr($username, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(tm_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
    <title>Kalender | TaskMinder</title>
    <link rel="icon" href="img/logo.png" type="image/png">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="css/tokens.css?v=<?php echo @filemtime(__DIR__ . '/css/tokens.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/app-shell.css?v=<?php echo @filemtime(__DIR__ . '/css/app-shell.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/style-dashboard.css?v=<?php echo @filemtime(__DIR__ . '/css/style-dashboard.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/style-calendar.css?v=<?php echo @filemtime(__DIR__ . '/css/style-calendar.css') ?: '2'; ?>">
</head>

<body>
    <a href="#main-content" class="skip-link">Lewati ke kalender</a>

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
                    <span class="nav-item-badge" id="nav-total-badge"><?php echo $totalTasks; ?></span>
                </a>
                <a href="calendar-page.php" class="nav-item is-active" data-tooltip="Kalender" aria-current="page">
                    <i class="ph ph-calendar-blank"></i>
                    <span class="nav-item-label">Kalender</span>
                </a>

                <div class="sidebar-divider"></div>
                <span class="sidebar-section-label">Aksi Cepat</span>
                <a href="add-page.php" class="nav-item" data-tooltip="Tambah Tugas" data-open-calendar-create>
                    <i class="ph ph-plus-circle"></i>
                    <span class="nav-item-label">Tambah Tugas</span>
                </a>
                <a href="profile-page.php" class="nav-item" data-tooltip="Profil & Keamanan">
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
                        <h1 class="topbar-title">Kalender Tenggat</h1>
                        <span class="topbar-subtitle">Jadwal otomatis tersinkron dengan seluruh tugas Anda</span>
                    </div>
                </div>

                <div class="topbar-right">
                    <button type="button" class="tm-btn tm-btn-primary tm-btn-sm" data-open-calendar-create title="Buat tugas baru (Pintasan: N)">
                        <i class="ph ph-plus"></i>
                        <span>Tugas Baru</span>
                        <kbd class="btn-kbd" aria-hidden="true">N</kbd>
                    </button>

                    <div class="profile-menu" id="profile-menu">
                        <button type="button" class="profile-trigger" id="profile-trigger" aria-expanded="false" aria-haspopup="menu">
                            <span class="profile-avatar">
                                <img src="img/profile-picture.png" alt="Foto profil <?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" onerror="this.remove(); this.parentElement.textContent='<?php echo $userInitial; ?>';">
                            </span>
                            <span class="profile-name"><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></span>
                            <i class="ph ph-caret-down profile-chevron"></i>
                        </button>
                        <div class="profile-dropdown" role="menu">
                            <div class="profile-dropdown-header">
                                <div class="profile-dropdown-role">Akun Aktif</div>
                                <div class="profile-dropdown-user"><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <a href="profile-page.php" class="dropdown-item" role="menuitem">
                                <i class="ph ph-user-circle"></i>
                                <span>Profil &amp; Keamanan</span>
                            </a>
                            <a href="dashboard.php" class="dropdown-item" role="menuitem">
                                <i class="ph ph-squares-four"></i>
                                <span>Kembali ke Dashboard</span>
                            </a>
                            <a href="proses/logout.php" class="dropdown-item is-danger" role="menuitem">
                                <i class="ph ph-sign-out"></i>
                                <span>Keluar</span>
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <main class="app-content" id="main-content">
                <section class="calendar-header-bar">
                    <div class="calendar-legend" aria-label="Keterangan warna status">
                        <span class="tm-badge tm-badge-overdue"><span class="tm-badge-dot"></span>Terlewat</span>
                        <span class="tm-badge tm-badge-soon"><span class="tm-badge-dot"></span>Segera (≤ 3 hari)</span>
                        <span class="tm-badge tm-badge-upcoming"><span class="tm-badge-dot"></span>Terjadwal</span>
                        <span class="tm-badge tm-badge-done"><span class="tm-badge-dot"></span>Selesai</span>
                    </div>

                    <div class="calendar-tip">
                        <i class="ph ph-hand-grabbing"></i>
                        <span>Geser (drag &amp; drop) tugas untuk pindah tenggat, atau klik tanggal untuk tambah</span>
                    </div>
                </section>

                <section class="calendar-card" aria-label="Kalender tugas">
                    <div id="calendar"></div>
                </section>
            </main>
        </div>
    </div>

    <!-- DETAIL DRAWER -->
    <dialog class="tm-dialog tm-drawer" id="cal-detail-drawer" aria-labelledby="cal-detail-title">
        <div class="dialog-header">
            <div>
                <h2 class="dialog-title" id="cal-detail-title">Detail Tugas</h2>
                <p class="dialog-subtitle">Informasi jadwal & catatan tugas</p>
            </div>
            <button type="button" class="dialog-close" data-dialog-close aria-label="Tutup panel">
                <i class="ph ph-x"></i>
            </button>
        </div>
        <div class="dialog-body">
            <div class="detail-meta-row">
                <span class="tm-badge" id="cal-detail-badge"></span>
                <span class="priority-chip" id="cal-detail-priority"></span>
                <span class="detail-date-pill">
                    <i class="ph ph-calendar-blank"></i>
                    <span id="cal-detail-date"></span>
                </span>
            </div>
            <div>
                <div class="detail-section-label">Deskripsi Tugas</div>
                <div class="detail-description-box" id="cal-detail-desc"></div>
            </div>
        </div>
        <div class="dialog-footer" style="justify-content: space-between;">
            <button type="button" class="tm-btn tm-btn-secondary" id="cal-detail-toggle">
                <i class="ph ph-check-circle"></i>
                <span>Tandai Selesai</span>
            </button>
            <div style="display:flex; gap:8px;">
                <button type="button" class="tm-btn tm-btn-danger-soft" id="cal-detail-delete">
                    <i class="ph ph-trash"></i>
                    <span>Hapus</span>
                </button>
                <button type="button" class="tm-btn tm-btn-primary" id="cal-detail-edit">
                    <i class="ph ph-pencil-simple"></i>
                    <span>Edit</span>
                </button>
            </div>
        </div>
    </dialog>

    <!-- CREATE / EDIT DRAWER -->
    <dialog class="tm-dialog tm-drawer" id="cal-form-drawer" aria-labelledby="cal-form-title">
        <div class="dialog-header">
            <div>
                <h2 class="dialog-title" id="cal-form-title">Tambah Tugas</h2>
                <p class="dialog-subtitle" id="cal-form-subtitle">Tugas akan otomatis tampil di kalender dan dashboard.</p>
            </div>
            <button type="button" class="dialog-close" data-dialog-close aria-label="Tutup form">
                <i class="ph ph-x"></i>
            </button>
        </div>
        <form id="cal-task-form" action="proses/add.php" method="POST" data-submit-lock style="display:flex; flex-direction:column; flex:1; min-height:0;">
            <?php echo tm_csrf_field(); ?>
            <input type="hidden" name="task_id" id="cal-form-id" value="">
            <input type="hidden" name="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="redirect" value="calendar">

            <div class="dialog-body">
                <div class="tm-field">
                    <label class="tm-label" for="cal-form-name">Nama Tugas</label>
                    <input type="text" id="cal-form-name" name="task_name" class="tm-input" maxlength="100" placeholder="Contoh: Rapat Review Sprint" required>
                </div>

                <div class="tm-field">
                    <label class="tm-label" for="cal-form-date">Tanggal Tenggat</label>
                    <input type="date" id="cal-form-date" name="date" class="tm-input tabular-nums" required>
                </div>

                <div class="tm-field">
                    <span class="tm-label">Prioritas</span>
                    <div class="priority-picker" role="radiogroup" aria-label="Pilih prioritas tugas">
                        <label class="priority-option">
                            <input type="radio" name="priority" value="low">
                            <span>Rendah</span>
                        </label>
                        <label class="priority-option">
                            <input type="radio" name="priority" value="medium" checked>
                            <span>Sedang</span>
                        </label>
                        <label class="priority-option">
                            <input type="radio" name="priority" value="high">
                            <span>Tinggi</span>
                        </label>
                    </div>
                </div>

                <div class="tm-field">
                    <label class="tm-label" for="cal-form-desc">
                        <span>Deskripsi Tugas</span>
                        <span class="tm-field-hint tabular-nums" id="cal-desc-count">0 / 200</span>
                    </label>
                    <textarea id="cal-form-desc" name="description" class="tm-textarea" maxlength="200" rows="5" placeholder="Tulis deskripsi atau detail tugas..." required></textarea>
                </div>
            </div>

            <div class="dialog-footer">
                <button type="button" class="tm-btn tm-btn-secondary" data-dialog-close>Batal</button>
                <button type="submit" class="tm-btn tm-btn-primary" id="cal-form-submit">
                    <i class="ph ph-check"></i>
                    <span>Simpan Tugas</span>
                </button>
            </div>
        </form>
    </dialog>

    <!-- CONFIRM DELETE MODAL -->
    <dialog class="tm-dialog" id="cal-delete-dialog" aria-labelledby="cal-delete-title">
        <div class="dialog-body" style="gap: 14px;">
            <div class="confirm-icon-wrap">
                <i class="ph ph-trash"></i>
            </div>
            <div>
                <h2 class="dialog-title" id="cal-delete-title">Hapus tugas ini?</h2>
                <p class="dialog-subtitle" style="margin-top: 6px; font-size: 14px; line-height: 1.55;">
                    Tugas <strong id="cal-delete-name" style="color: var(--text-primary);"></strong> akan dihapus dari kalender dan dashboard Anda.
                </p>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" class="tm-btn tm-btn-secondary" data-dialog-close>Batal</button>
            <button type="button" class="tm-btn tm-btn-danger" id="cal-delete-confirm">
                <i class="ph ph-trash"></i>
                <span>Ya, Hapus</span>
            </button>
        </div>
    </dialog>

    <script src="js/app-ui.js?v=<?php echo @filemtime(__DIR__ . '/js/app-ui.js') ?: '2'; ?>"></script>
    <script src="js/calendar.js?v=<?php echo @filemtime(__DIR__ . '/js/calendar.js') ?: '2'; ?>"></script>
</body>

</html>
