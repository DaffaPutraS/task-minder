<?php
require('../proses/koneksi.php');
session_start();

if (!isset($_SESSION['username'])) {
    $_SESSION['msg'] = 'Anda harus login untuk mengakses panel admin';
    header('Location: login-page-admin.php');
    exit();
}

$adminUser = $_SESSION['username'];
$adminInitial = strtoupper(substr($adminUser, 0, 1));
$totalUsersAll = (int) ($koneksi->query('SELECT COUNT(id_user) AS total FROM users')->fetch_assoc()['total'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas — Admin | TaskMinder</title>
    <link rel="icon" href="../img/logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="../css/tokens.css?v=<?php echo @filemtime(__DIR__ . '/../css/tokens.css') ?: '2'; ?>">
    <link rel="stylesheet" href="../css/app-shell.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-shell.css') ?: '2'; ?>">
    <link rel="stylesheet" href="../css/style-dashboard.css?v=<?php echo @filemtime(__DIR__ . '/../css/style-dashboard.css') ?: '2'; ?>">
    <link rel="stylesheet" href="../css/style-admin.css?v=<?php echo @filemtime(__DIR__ . '/../css/style-admin.css') ?: '2'; ?>">
</head>

<body>
    <a href="#main-content" class="skip-link">Lewati ke tabel log</a>

    <div class="app-shell">
        <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

        <!-- ADMIN SIDEBAR -->
        <aside class="app-sidebar" id="app-sidebar" aria-label="Navigasi admin">
            <div class="sidebar-header">
                <a href="index-admin.php" class="sidebar-brand">
                    <span class="sidebar-brand-mark">
                        <img src="../img/logo.png" alt="Logo TaskMinder">
                    </span>
                    <span class="sidebar-brand-text">
                        <span class="sidebar-brand-name">TaskMinder</span>
                        <span class="sidebar-brand-tag">Admin Panel</span>
                    </span>
                </a>
                <button type="button" class="sidebar-collapse-btn" id="sidebar-collapse-btn" aria-label="Perkecil atau perluas sidebar" aria-expanded="true">
                    <i class="ph ph-sidebar-simple"></i>
                </button>
            </div>

            <nav class="sidebar-nav">
                <span class="sidebar-section-label">Administrasi</span>
                <a href="index-admin.php" class="nav-item" data-tooltip="Data Pengguna">
                    <i class="ph ph-users"></i>
                    <span class="nav-item-label">Data Pengguna</span>
                    <span class="nav-item-badge"><?php echo $totalUsersAll; ?></span>
                </a>
                <a href="index-admin-log-user.php" class="nav-item is-active" data-tooltip="Log Aktivitas" aria-current="page">
                    <i class="ph ph-activity"></i>
                    <span class="nav-item-label">Log Aktivitas</span>
                </a>

                <div class="sidebar-divider"></div>
                <a href="../index.php" class="nav-item" data-tooltip="Lihat Situs">
                    <i class="ph ph-globe"></i>
                    <span class="nav-item-label">Lihat Situs</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="../proses/logout-admin.php" class="nav-item is-danger" data-tooltip="Keluar">
                    <i class="ph ph-sign-out"></i>
                    <span class="nav-item-label">Keluar</span>
                </a>
            </div>
        </aside>

        <!-- MAIN AREA -->
        <div class="app-main">
            <header class="app-topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" id="mobile-menu-btn" aria-label="Buka menu navigasi" aria-expanded="false">
                        <i class="ph ph-list"></i>
                    </button>
                    <div class="topbar-title-group">
                        <h1 class="topbar-title">Monitoring Log Login</h1>
                        <span class="topbar-subtitle">Riwayat percobaan masuk pengguna secara real-time</span>
                    </div>
                </div>

                <div class="topbar-right">
                    <div class="profile-menu" id="profile-menu">
                        <button type="button" class="profile-trigger" id="profile-trigger" aria-expanded="false" aria-haspopup="menu">
                            <span class="profile-avatar"><?php echo htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="profile-name"><?php echo htmlspecialchars($adminUser, ENT_QUOTES, 'UTF-8'); ?></span>
                            <i class="ph ph-caret-down profile-chevron"></i>
                        </button>
                        <div class="profile-dropdown" role="menu">
                            <div class="profile-dropdown-header">
                                <div class="profile-dropdown-role">Administrator</div>
                                <div class="profile-dropdown-user"><?php echo htmlspecialchars($adminUser, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <a href="index-admin.php" class="dropdown-item" role="menuitem">
                                <i class="ph ph-users"></i>
                                <span>Data Pengguna</span>
                            </a>
                            <a href="../proses/logout-admin.php" class="dropdown-item is-danger" role="menuitem">
                                <i class="ph ph-sign-out"></i>
                                <span>Keluar</span>
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <main class="app-content" id="main-content">
                <section class="stats-grid">
                    <article class="stat-card">
                        <div>
                            <div class="stat-label">Total Aktivitas</div>
                            <div class="stat-value" id="log-stat-total">0</div>
                        </div>
                        <div class="stat-icon is-accent"><i class="ph ph-activity"></i></div>
                    </article>

                    <article class="stat-card">
                        <div>
                            <div class="stat-label">Login Berhasil</div>
                            <div class="stat-value" id="log-stat-success">0</div>
                        </div>
                        <div class="stat-icon is-accent" style="background: var(--success-50); color: var(--success-600); border-color: var(--success-100);"><i class="ph ph-check-circle"></i></div>
                    </article>

                    <article class="stat-card">
                        <div>
                            <div class="stat-label">Login Gagal</div>
                            <div class="stat-value" id="log-stat-failed">0</div>
                        </div>
                        <div class="stat-icon is-danger"><i class="ph ph-warning-circle"></i></div>
                    </article>
                </section>

                <section class="admin-table-card" aria-label="Tabel log aktivitas">
                    <div class="admin-table-toolbar">
                        <div class="admin-search-form">
                            <div class="admin-search-wrap">
                                <i class="ph ph-magnifying-glass"></i>
                                <input type="search" id="log-search" data-quick-search placeholder="Cari username atau keterangan..." aria-label="Cari log">
                            </div>
                        </div>

                        <div class="toolbar-controls">
                            <div class="filter-pills" role="tablist" aria-label="Filter status log">
                                <button type="button" class="filter-pill is-active" data-log-filter="all" role="tab" aria-selected="true">Semua</button>
                                <button type="button" class="filter-pill" data-log-filter="success" role="tab" aria-selected="false">Berhasil</button>
                                <button type="button" class="filter-pill" data-log-filter="failed" role="tab" aria-selected="false">Gagal</button>
                            </div>
                            <select id="log-per-page" class="sort-select" aria-label="Jumlah baris per halaman">
                                <option value="8">8 / hal</option>
                                <option value="15">15 / hal</option>
                                <option value="30">30 / hal</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-scroll">
                        <table class="tm-table" id="logTable">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Waktu</th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody id="log-tbody">
                                <tr>
                                    <td colspan="4" class="table-empty-cell">Memuat data log...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="admin-table-footer">
                        <span class="tabular-nums" id="log-summary">Memuat...</span>
                        <div class="tm-pagination" id="log-pagination"></div>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script src="../js/app-ui.js?v=<?php echo @filemtime(__DIR__ . '/../js/app-ui.js') ?: '2'; ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tbody = document.getElementById('log-tbody');
            const searchEl = document.getElementById('log-search');
            const perPageEl = document.getElementById('log-per-page');
            const summaryEl = document.getElementById('log-summary');
            const paginationEl = document.getElementById('log-pagination');
            const filterBtns = document.querySelectorAll('[data-log-filter]');

            let allLogs = [];
            let statusFilter = 'all';
            let currentPage = 1;

            function render() {
                const q = (searchEl.value || '').trim().toLowerCase();
                const perPage = parseInt(perPageEl.value, 10) || 8;

                const filtered = allLogs.filter((item) => {
                    const st = String(item.status || '').toLowerCase();
                    const matchStatus = statusFilter === 'all' || st === statusFilter;
                    const text = `${item.username || ''} ${item.timestamp || ''} ${item.reason || ''}`.toLowerCase();
                    return matchStatus && (!q || text.includes(q));
                });

                const totalPages = Math.max(1, Math.ceil(filtered.length / perPage));
                if (currentPage > totalPages) currentPage = totalPages;

                const startIdx = (currentPage - 1) * perPage;
                const slice = filtered.slice(startIdx, startIdx + perPage);

                if (slice.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4" class="table-empty-cell">Tidak ada riwayat log yang sesuai.</td></tr>';
                } else {
                    tbody.innerHTML = slice.map((log) => {
                        const isSuccess = String(log.status).toLowerCase() === 'success';
                        const badgeClass = isSuccess ? 'tm-badge-upcoming' : 'tm-badge-overdue';
                        const badgeText = isSuccess ? 'Berhasil' : 'Gagal';
                        const esc = window.TaskMinderUI.escapeHtml;
                        return `
                            <tr>
                                <td><span class="user-name-primary">@${esc(log.username || '-')}</span></td>
                                <td class="tabular-nums">${esc(log.timestamp || '-')}</td>
                                <td><span class="tm-badge ${badgeClass}"><span class="tm-badge-dot"></span>${badgeText}</span></td>
                                <td>${esc(log.reason || 'Autentikasi berhasil')}</td>
                            </tr>
                        `;
                    }).join('');
                }

                summaryEl.textContent = `Menampilkan ${slice.length} dari ${filtered.length} log (Halaman ${currentPage}/${totalPages})`;

                paginationEl.innerHTML = '';
                const prevBtn = document.createElement('button');
                prevBtn.className = 'tm-page-btn';
                prevBtn.textContent = 'Sebelumnya';
                prevBtn.disabled = currentPage <= 1;
                prevBtn.addEventListener('click', () => { currentPage--; render(); });
                paginationEl.appendChild(prevBtn);

                for (let p = Math.max(1, currentPage - 2); p <= Math.min(totalPages, currentPage + 2); p++) {
                    const btn = document.createElement('button');
                    btn.className = 'tm-page-btn' + (p === currentPage ? ' is-active' : '');
                    btn.textContent = p;
                    btn.addEventListener('click', () => { currentPage = p; render(); });
                    paginationEl.appendChild(btn);
                }

                const nextBtn = document.createElement('button');
                nextBtn.className = 'tm-page-btn';
                nextBtn.textContent = 'Berikutnya';
                nextBtn.disabled = currentPage >= totalPages;
                nextBtn.addEventListener('click', () => { currentPage++; render(); });
                paginationEl.appendChild(nextBtn);
            }

            fetch('../logs/log.json?' + Date.now())
                .then((res) => res.json())
                .then((data) => {
                    allLogs = Array.isArray(data) ? [...data].reverse() : [];
                    const successCount = allLogs.filter((x) => String(x.status).toLowerCase() === 'success').length;
                    const failedCount = allLogs.length - successCount;

                    document.getElementById('log-stat-total').textContent = allLogs.length;
                    document.getElementById('log-stat-success').textContent = successCount;
                    document.getElementById('log-stat-failed').textContent = failedCount;
                    render();
                })
                .catch(() => {
                    tbody.innerHTML = '<tr><td colspan="4" class="table-empty-cell">Gagal memuat file log aktivitas.</td></tr>';
                    summaryEl.textContent = '0 log';
                });

            filterBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    statusFilter = btn.dataset.logFilter || 'all';
                    currentPage = 1;
                    filterBtns.forEach((b) => {
                        const active = b === btn;
                        b.classList.toggle('is-active', active);
                        b.setAttribute('aria-selected', String(active));
                    });
                    render();
                });
            });

            searchEl.addEventListener('input', () => { currentPage = 1; render(); });
            perPageEl.addEventListener('change', () => { currentPage = 1; render(); });
        });
    </script>
</body>

</html>
