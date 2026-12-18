<?php
require_once('proses/security.php');
$username = tm_require_user('login-page.php');

require('proses/koneksi.php');

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Ambil semua tugas user (aktif lebih dulu, baru selesai)
$stmt = $koneksi->prepare("SELECT task_id, task_name, date, description, status, priority FROM task WHERE username = ? ORDER BY CASE WHEN status = 'done' THEN 1 ELSE 0 END ASC, date ASC, task_id DESC");
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();

date_default_timezone_set('Asia/Jakarta');
$today = new DateTime('today');
$tasks = [];
$countTotal = 0;
$countActive = 0;
$countSoon = 0;
$countOverdue = 0;
$countUpcoming = 0;
$countDone = 0;
$countDueToday = 0;

$monthsId = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$priorityLabels = [
    'high' => 'Tinggi',
    'medium' => 'Sedang',
    'low' => 'Rendah',
];

while ($row = $result->fetch_assoc()) {
    $countTotal++;
    $dateStr = $row['date'];
    $isDone = ($row['status'] === 'done');
    $priority = in_array($row['priority'], ['low', 'medium', 'high'], true) ? $row['priority'] : 'medium';

    $visualStatus = 'upcoming';
    $badgeLabel = 'Terjadwal';
    $formattedDate = $dateStr;
    $daysDiff = 999;

    if (!empty($dateStr)) {
        try {
            $target = new DateTime($dateStr);
            $daysDiff = (int) $today->diff($target)->format('%r%a');
            $formattedDate = (int) $target->format('j') . ' ' . $monthsId[(int) $target->format('n')] . ' ' . $target->format('Y');

            if ($isDone) {
                $visualStatus = 'done';
                $badgeLabel = 'Selesai';
            } elseif ($daysDiff < 0) {
                $visualStatus = 'overdue';
                $badgeLabel = 'Terlewat ' . abs($daysDiff) . ' hari';
            } elseif ($daysDiff === 0) {
                $visualStatus = 'soon';
                $badgeLabel = 'Hari ini';
                $countDueToday++;
            } elseif ($daysDiff === 1) {
                $visualStatus = 'soon';
                $badgeLabel = 'Besok';
            } elseif ($daysDiff <= 3) {
                $visualStatus = 'soon';
                $badgeLabel = $daysDiff . ' hari lagi';
            } else {
                $visualStatus = 'upcoming';
                $badgeLabel = $daysDiff . ' hari lagi';
            }
        } catch (Exception $e) {
            $visualStatus = $isDone ? 'done' : 'upcoming';
            $badgeLabel = $isDone ? 'Selesai' : 'Terjadwal';
        }
    } elseif ($isDone) {
        $visualStatus = 'done';
        $badgeLabel = 'Selesai';
    }

    if ($isDone) {
        $countDone++;
    } else {
        $countActive++;
        if ($visualStatus === 'overdue') $countOverdue++;
        elseif ($visualStatus === 'soon') $countSoon++;
        else $countUpcoming++;
    }

    $row['is_done'] = $isDone;
    $row['priority'] = $priority;
    $row['priority_label'] = $priorityLabels[$priority];
    $row['visual_status'] = $visualStatus;
    $row['badge_label'] = $badgeLabel;
    $row['formatted_date'] = $formattedDate;
    $row['days_diff'] = $daysDiff;
    $tasks[] = $row;
}
$stmt->close();

$progressPct = $countTotal > 0 ? (int) round(($countDone / $countTotal) * 100) : 0;
$showReminder = ($countOverdue > 0 || $countDueToday > 0);

$daysId = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$todayDisplay = $daysId[(int) $today->format('w')] . ', ' . (int) $today->format('j') . ' ' . $monthsId[(int) $today->format('n')] . ' ' . $today->format('Y');
$userInitial = strtoupper(substr($username, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(tm_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
    <title>Dashboard | TaskMinder</title>
    <link rel="icon" href="img/logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="css/tokens.css?v=<?php echo @filemtime(__DIR__ . '/css/tokens.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/app-shell.css?v=<?php echo @filemtime(__DIR__ . '/css/app-shell.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/style-dashboard.css?v=<?php echo @filemtime(__DIR__ . '/css/style-dashboard.css') ?: '2'; ?>">
</head>

<body>
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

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
                <a href="dashboard.php" class="nav-item is-active" data-tooltip="Dashboard" aria-current="page">
                    <i class="ph ph-squares-four"></i>
                    <span class="nav-item-label">Dashboard</span>
                    <span class="nav-item-badge" id="nav-total-badge"><?php echo $countActive; ?></span>
                </a>
                <a href="calendar-page.php" class="nav-item" data-tooltip="Kalender">
                    <i class="ph ph-calendar-blank"></i>
                    <span class="nav-item-label">Kalender</span>
                </a>

                <div class="sidebar-divider"></div>
                <span class="sidebar-section-label">Aksi Cepat</span>
                <a href="add-page.php" class="nav-item" data-tooltip="Tambah Tugas (N)" data-open-create>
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
                        <h1 class="topbar-title">Dashboard Tugas</h1>
                        <span class="topbar-subtitle tabular-nums"><?php echo htmlspecialchars($todayDisplay, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>

                <div class="topbar-right">
                    <button type="button" class="tm-btn tm-btn-primary tm-btn-sm" data-open-create title="Buat tugas baru (Pintasan: N)">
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
                            <a href="calendar-page.php" class="dropdown-item" role="menuitem">
                                <i class="ph ph-calendar-blank"></i>
                                <span>Lihat Kalender</span>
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
                <!-- Greeting -->
                <section class="dashboard-intro">
                    <div>
                        <h2 class="dashboard-greeting">Halo, <span><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></span></h2>
                        <p class="dashboard-subcopy">Centang tugas yang sudah beres atau tekan <strong>N</strong> untuk mencatat tugas baru.</p>
                    </div>
                    <div class="dashboard-intro-actions">
                        <a href="proses/export_tasks.php" class="tm-btn tm-btn-secondary tm-btn-sm" title="Unduh seluruh tugas dalam format CSV">
                            <i class="ph ph-download-simple"></i>
                            <span>Export CSV</span>
                        </a>
                        <button type="button" class="tm-btn tm-btn-secondary tm-btn-sm" onclick="window.print()" title="Cetak atau simpan daftar tugas ke PDF">
                            <i class="ph ph-printer"></i>
                            <span>Cetak</span>
                        </button>
                        <a href="calendar-page.php" class="tm-btn tm-btn-secondary tm-btn-sm">
                            <i class="ph ph-calendar-dots"></i>
                            <span>Kalender</span>
                        </a>
                    </div>
                </section>

                <!-- Deadline Reminder Banner -->
                <section class="reminder-banner <?php echo $countOverdue > 0 ? 'is-urgent' : ''; ?>"
                         id="reminder-banner"
                         <?php echo $showReminder ? '' : 'hidden'; ?>
                         aria-label="Pengingat tenggat">
                    <div class="reminder-left">
                        <div class="reminder-icon">
                            <i class="ph ph-bell-ringing"></i>
                        </div>
                        <p class="reminder-text" id="reminder-message">
                            <?php if ($countOverdue > 0 && $countDueToday > 0): ?>
                                Anda memiliki <strong><?php echo $countOverdue; ?> tugas terlewat</strong> dan <strong><?php echo $countDueToday; ?> jatuh tempo hari ini</strong>.
                            <?php elseif ($countOverdue > 0): ?>
                                Ada <strong><?php echo $countOverdue; ?> tugas yang sudah melewati tenggat</strong> dan belum diselesaikan.
                            <?php else: ?>
                                Anda memiliki <strong><?php echo $countDueToday; ?> tugas jatuh tempo hari ini</strong>. Yuk selesaikan sebelum batas waktu.
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="reminder-actions">
                        <button type="button" class="tm-btn tm-btn-secondary tm-btn-sm" id="reminder-focus-btn">
                            Lihat Mendesak
                        </button>
                        <button type="button" class="tm-btn tm-btn-ghost tm-btn-icon" id="reminder-dismiss-btn" aria-label="Tutup pengingat">
                            <i class="ph ph-x"></i>
                        </button>
                    </div>
                </section>

                <!-- Summary Bento Cards + Completion Progress -->
                <section class="stats-grid" aria-label="Ringkasan tugas">
                    <article class="stat-card">
                        <div>
                            <div class="stat-label">Tugas Aktif</div>
                            <div class="stat-value" id="stat-active"><?php echo $countActive; ?></div>
                        </div>
                        <div class="stat-icon is-accent"><i class="ph ph-stack"></i></div>
                    </article>

                    <article class="stat-card">
                        <div>
                            <div class="stat-label">Jatuh Tempo ≤ 3 Hari</div>
                            <div class="stat-value" id="stat-soon"><?php echo $countSoon; ?></div>
                        </div>
                        <div class="stat-icon is-warning"><i class="ph ph-hourglass-high"></i></div>
                    </article>

                    <article class="stat-card">
                        <div>
                            <div class="stat-label">Melewati Tenggat</div>
                            <div class="stat-value" id="stat-overdue"><?php echo $countOverdue; ?></div>
                        </div>
                        <div class="stat-icon is-danger"><i class="ph ph-warning-circle"></i></div>
                    </article>

                    <article class="stat-card stat-card-progress">
                        <div class="progress-head">
                            <span class="stat-label">Progres Selesai</span>
                            <span class="progress-percent" id="progress-percent"><?php echo $progressPct; ?>%</span>
                        </div>
                        <div class="progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo $progressPct; ?>" id="progress-bar-role">
                            <div class="progress-fill" id="progress-fill" style="width: <?php echo $progressPct; ?>%;"></div>
                        </div>
                        <div class="progress-meta" id="progress-meta"><?php echo $countDone; ?> dari <?php echo $countTotal; ?> tugas selesai</div>
                    </article>
                </section>

                <!-- Filter & Search Toolbar -->
                <section class="tasks-toolbar" aria-label="Pencarian dan filter tugas">
                    <div class="toolbar-search">
                        <i class="ph ph-magnifying-glass"></i>
                        <input type="search"
                               id="task-search"
                               data-quick-search
                               placeholder="Cari judul atau deskripsi..."
                               aria-label="Cari tugas">
                        <span class="search-kbd" aria-hidden="true">Ctrl K</span>
                    </div>

                    <div class="toolbar-controls">
                        <div class="filter-pills" role="tablist" aria-label="Filter status tugas">
                            <button type="button" class="filter-pill is-active" data-filter="all" role="tab" aria-selected="true">
                                Semua <span class="filter-count" data-count="all"><?php echo $countTotal; ?></span>
                            </button>
                            <button type="button" class="filter-pill" data-filter="soon" role="tab" aria-selected="false">
                                Segera <span class="filter-count" data-count="soon"><?php echo $countSoon; ?></span>
                            </button>
                            <button type="button" class="filter-pill" data-filter="overdue" role="tab" aria-selected="false">
                                Terlewat <span class="filter-count" data-count="overdue"><?php echo $countOverdue; ?></span>
                            </button>
                            <button type="button" class="filter-pill" data-filter="upcoming" role="tab" aria-selected="false">
                                Terjadwal <span class="filter-count" data-count="upcoming"><?php echo $countUpcoming; ?></span>
                            </button>
                            <button type="button" class="filter-pill" data-filter="done" role="tab" aria-selected="false">
                                Selesai <span class="filter-count" data-count="done"><?php echo $countDone; ?></span>
                            </button>
                        </div>

                        <select id="priority-filter" class="sort-select" aria-label="Filter prioritas">
                            <option value="all">Semua Prioritas</option>
                            <option value="high">Prioritas Tinggi</option>
                            <option value="medium">Prioritas Sedang</option>
                            <option value="low">Prioritas Rendah</option>
                        </select>

                        <select id="task-sort" class="sort-select" aria-label="Urutkan tugas">
                            <option value="date-asc">Tenggat Terdekat</option>
                            <option value="priority-desc">Prioritas Tertinggi</option>
                            <option value="date-desc">Tenggat Terjauh</option>
                            <option value="title-asc">Judul A–Z</option>
                        </select>

                        <div class="view-switcher" role="group" aria-label="Mode tampilan">
                            <button type="button" class="view-btn is-active" data-view="grid" aria-label="Tampilan grid" title="Tampilan Grid">
                                <i class="ph ph-squares-four"></i>
                            </button>
                            <button type="button" class="view-btn" data-view="list" aria-label="Tampilan daftar" title="Tampilan Daftar">
                                <i class="ph ph-list-bullets"></i>
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Task Cards Grid -->
                <section aria-label="Daftar tugas">
                    <div class="tasks-grid" id="tasks-grid">
                        <?php foreach ($tasks as $idx => $task): ?>
                            <article class="task-card"
                                     style="--card-index: <?php echo $idx; ?>;"
                                     data-task-id="<?php echo (int) $task['task_id']; ?>"
                                     data-title="<?php echo htmlspecialchars($task['task_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                     data-date="<?php echo htmlspecialchars($task['date'], ENT_QUOTES, 'UTF-8'); ?>"
                                     data-formatted-date="<?php echo htmlspecialchars($task['formatted_date'], ENT_QUOTES, 'UTF-8'); ?>"
                                     data-description="<?php echo htmlspecialchars($task['description'], ENT_QUOTES, 'UTF-8'); ?>"
                                     data-status="<?php echo $task['visual_status']; ?>"
                                     data-done="<?php echo $task['is_done'] ? '1' : '0'; ?>"
                                     data-priority="<?php echo $task['priority']; ?>"
                                     data-badge="<?php echo htmlspecialchars($task['badge_label'], ENT_QUOTES, 'UTF-8'); ?>"
                                     tabindex="0"
                                     role="button"
                                     aria-label="Lihat detail tugas <?php echo htmlspecialchars($task['task_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                <div class="task-card-body">
                                    <div class="task-card-top">
                                        <div class="task-badges-row">
                                            <span class="tm-badge tm-badge-<?php echo $task['visual_status']; ?>" data-card-badge>
                                                <span class="tm-badge-dot"></span>
                                                <?php echo htmlspecialchars($task['badge_label'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                            <span class="priority-chip is-<?php echo $task['priority']; ?>" data-card-priority>
                                                <?php echo htmlspecialchars($task['priority_label'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="task-title-row">
                                        <button type="button"
                                                class="task-check-btn"
                                                data-action="toggle"
                                                aria-pressed="<?php echo $task['is_done'] ? 'true' : 'false'; ?>"
                                                aria-label="<?php echo $task['is_done'] ? 'Tandai belum selesai' : 'Tandai tugas selesai'; ?>"
                                                title="<?php echo $task['is_done'] ? 'Buka kembali tugas' : 'Tandai selesai'; ?>">
                                            <i class="ph ph-check"></i>
                                        </button>
                                        <h3 class="task-card-title"><?php echo htmlspecialchars($task['task_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    </div>

                                    <p class="task-card-desc"><?php echo htmlspecialchars($task['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>

                                <div class="task-card-footer">
                                    <span class="task-date">
                                        <i class="ph ph-calendar-blank"></i>
                                        <?php echo htmlspecialchars($task['formatted_date'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>

                                    <div class="task-card-actions">
                                        <button type="button" class="task-action-btn" data-action="detail" title="Detail tugas" aria-label="Lihat detail tugas">
                                            <i class="ph ph-eye"></i>
                                        </button>
                                        <button type="button" class="task-action-btn" data-action="edit" title="Edit tugas" aria-label="Edit tugas">
                                            <i class="ph ph-pencil-simple"></i>
                                        </button>
                                        <button type="button" class="task-action-btn is-delete" data-action="delete" title="Hapus tugas" aria-label="Hapus tugas">
                                            <i class="ph ph-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <!-- Empty State (no tasks at all) -->
                    <div class="tm-empty-state" id="empty-state-initial" <?php echo $countTotal > 0 ? 'hidden' : ''; ?>>
                        <div class="tm-empty-icon"><i class="ph ph-clipboard-text"></i></div>
                        <h3>Belum ada tugas tersimpan</h3>
                        <p>Mulai rapikan jadwal Anda dengan membuat tugas pertama lengkap dengan tenggat dan prioritasnya.</p>
                        <button type="button" class="tm-btn tm-btn-primary" data-open-create>
                            <i class="ph ph-plus"></i>
                            <span>Buat Tugas Pertama</span>
                        </button>
                    </div>

                    <!-- Empty State (filter/search mismatch) -->
                    <div class="tm-empty-state" id="empty-state-filtered" hidden>
                        <div class="tm-empty-icon"><i class="ph ph-magnifying-glass"></i></div>
                        <h3>Tugas tidak ditemukan</h3>
                        <p>Coba ubah kata kunci pencarian atau pilih kategori filter lainnya.</p>
                        <button type="button" class="tm-btn tm-btn-secondary" id="reset-filters-btn">
                            <i class="ph ph-arrow-counter-clockwise"></i>
                            <span>Reset Filter</span>
                        </button>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- SLIDE-OVER DRAWER: DETAIL TUGAS -->
    <dialog class="tm-dialog tm-drawer" id="detail-drawer" aria-labelledby="detail-drawer-title">
        <div class="dialog-header">
            <div>
                <h2 class="dialog-title" id="detail-drawer-title">Detail Tugas</h2>
                <p class="dialog-subtitle">Informasi lengkap, prioritas & tenggat waktu</p>
            </div>
            <button type="button" class="dialog-close" data-dialog-close aria-label="Tutup panel">
                <i class="ph ph-x"></i>
            </button>
        </div>
        <div class="dialog-body">
            <div class="detail-meta-row">
                <span class="tm-badge" id="detail-badge"></span>
                <span class="priority-chip" id="detail-priority"></span>
                <span class="detail-date-pill">
                    <i class="ph ph-calendar-blank"></i>
                    <span id="detail-date"></span>
                </span>
            </div>
            <div>
                <div class="detail-section-label">Deskripsi Tugas</div>
                <div class="detail-description-box" id="detail-description"></div>
            </div>
        </div>
        <div class="dialog-footer" style="justify-content: space-between;">
            <button type="button" class="tm-btn tm-btn-secondary" id="detail-toggle-btn">
                <i class="ph ph-check-circle"></i>
                <span>Tandai Selesai</span>
            </button>
            <div style="display:flex; gap:8px;">
                <button type="button" class="tm-btn tm-btn-danger-soft" id="detail-delete-btn">
                    <i class="ph ph-trash"></i>
                    <span>Hapus</span>
                </button>
                <button type="button" class="tm-btn tm-btn-primary" id="detail-edit-btn">
                    <i class="ph ph-pencil-simple"></i>
                    <span>Edit</span>
                </button>
            </div>
        </div>
    </dialog>

    <!-- SLIDE-OVER DRAWER: TAMBAH / EDIT TUGAS -->
    <dialog class="tm-dialog tm-drawer" id="task-form-drawer" aria-labelledby="form-drawer-title">
        <div class="dialog-header">
            <div>
                <h2 class="dialog-title" id="form-drawer-title">Tugas Baru</h2>
                <p class="dialog-subtitle" id="form-drawer-subtitle">Isi detail tugas, prioritas, dan tenggat waktunya.</p>
            </div>
            <button type="button" class="dialog-close" data-dialog-close aria-label="Tutup form">
                <i class="ph ph-x"></i>
            </button>
        </div>
        <form id="task-drawer-form" action="proses/add.php" method="POST" data-submit-lock style="display:flex; flex-direction:column; flex:1; min-height:0;">
            <?php echo tm_csrf_field(); ?>
            <input type="hidden" name="task_id" id="form-task-id" value="">
            <input type="hidden" name="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="redirect" value="dashboard">

            <div class="dialog-body">
                <div class="tm-field">
                    <label class="tm-label" for="form-task-name">Nama Tugas</label>
                    <input type="text"
                           id="form-task-name"
                           name="task_name"
                           class="tm-input"
                           maxlength="100"
                           placeholder="Contoh: Presentasi Prototype UI/UX"
                           required>
                </div>

                <div class="tm-field">
                    <label class="tm-label" for="form-task-date">Tanggal Tenggat</label>
                    <input type="date"
                           id="form-task-date"
                           name="date"
                           class="tm-input tabular-nums"
                           required>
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
                    <label class="tm-label" for="form-task-desc">
                        <span>Deskripsi Tugas</span>
                        <span class="tm-field-hint tabular-nums" id="desc-char-count">0 / 200</span>
                    </label>
                    <textarea id="form-task-desc"
                              name="description"
                              class="tm-textarea"
                              maxlength="200"
                              rows="5"
                              placeholder="Tulis catatan penting, deliverables, atau langkah pengerjaan..."
                              required></textarea>
                </div>
            </div>

            <div class="dialog-footer">
                <button type="button" class="tm-btn tm-btn-secondary" data-dialog-close>Batal</button>
                <button type="submit" class="tm-btn tm-btn-primary" id="form-submit-btn">
                    <i class="ph ph-check"></i>
                    <span>Simpan Tugas</span>
                </button>
            </div>
        </form>
    </dialog>

    <!-- MODAL KONFIRMASI HAPUS -->
    <dialog class="tm-dialog" id="confirm-delete-dialog" aria-labelledby="confirm-delete-title">
        <div class="dialog-body" style="gap: 14px;">
            <div class="confirm-icon-wrap">
                <i class="ph ph-trash"></i>
            </div>
            <div>
                <h2 class="dialog-title" id="confirm-delete-title">Hapus tugas ini?</h2>
                <p class="dialog-subtitle" style="margin-top: 6px; font-size: 14px; line-height: 1.55;">
                    Tugas <strong id="confirm-delete-name" style="color: var(--text-primary);"></strong> akan dihapus secara permanen dan tidak bisa dikembalikan.
                </p>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" class="tm-btn tm-btn-secondary" data-dialog-close>Batal</button>
            <button type="button" class="tm-btn tm-btn-danger" id="confirm-delete-submit">
                <i class="ph ph-trash"></i>
                <span>Ya, Hapus</span>
            </button>
        </div>
    </dialog>

    <script src="js/app-ui.js?v=<?php echo @filemtime(__DIR__ . '/js/app-ui.js') ?: '2'; ?>"></script>
    <script src="js/dashboard.js?v=<?php echo @filemtime(__DIR__ . '/js/dashboard.js') ?: '2'; ?>"></script>
</body>

</html>
