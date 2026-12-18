<?php
require('../proses/koneksi.php');
require_once('../proses/security.php');

$adminUser = tm_require_admin('login-page-admin.php');
$adminInitial = strtoupper(substr($adminUser, 0, 1));
$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

// Metrics
$totalUsersAll = (int) ($koneksi->query('SELECT COUNT(id_user) AS total FROM users')->fetch_assoc()['total'] ?? 0);
$totalTasksAll = (int) ($koneksi->query('SELECT COUNT(task_id) AS total FROM task')->fetch_assoc()['total'] ?? 0);

// Search & Pagination
$searchTerm = trim($_GET['q'] ?? ($_POST['searchTerm'] ?? ''));
$limit = 8;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$start = ($currentPage - 1) * $limit;

if ($searchTerm !== '') {
    $like = '%' . $searchTerm . '%';
    $countStmt = $koneksi->prepare('SELECT COUNT(id_user) AS total FROM users WHERE CAST(id_user AS CHAR) LIKE ? OR name LIKE ? OR username LIKE ? OR email LIKE ?');
    $countStmt->bind_param('ssss', $like, $like, $like, $like);
    $countStmt->execute();
    $filteredTotal = (int) ($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $countStmt->close();

    $stmt = $koneksi->prepare('SELECT id_user, name, username, email FROM users WHERE CAST(id_user AS CHAR) LIKE ? OR name LIKE ? OR username LIKE ? OR email LIKE ? ORDER BY id_user DESC LIMIT ?, ?');
    $stmt->bind_param('ssssii', $like, $like, $like, $like, $start, $limit);
} else {
    $filteredTotal = $totalUsersAll;
    $stmt = $koneksi->prepare('SELECT id_user, name, username, email FROM users ORDER BY id_user DESC LIMIT ?, ?');
    $stmt->bind_param('ii', $start, $limit);
}

$stmt->execute();
$result = $stmt->get_result();
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$stmt->close();

$totalPages = max(1, (int) ceil($filteredTotal / $limit));
$queryParam = $searchTerm !== '' ? '&q=' . urlencode($searchTerm) : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengguna — Admin | TaskMinder</title>
    <link rel="icon" href="../img/logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="../css/tokens.css?v=<?php echo @filemtime(__DIR__ . '/../css/tokens.css') ?: '2'; ?>">
    <link rel="stylesheet" href="../css/app-shell.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-shell.css') ?: '2'; ?>">
    <link rel="stylesheet" href="../css/style-dashboard.css?v=<?php echo @filemtime(__DIR__ . '/../css/style-dashboard.css') ?: '2'; ?>">
    <link rel="stylesheet" href="../css/style-admin.css?v=<?php echo @filemtime(__DIR__ . '/../css/style-admin.css') ?: '2'; ?>">
</head>

<body>
    <a href="#main-content" class="skip-link">Lewati ke tabel pengguna</a>

    <?php if ($flash): ?>
        <div id="tm-flash-data"
             data-type="<?php echo htmlspecialchars($flash['type'] ?? 'success', ENT_QUOTES, 'UTF-8'); ?>"
             data-message="<?php echo htmlspecialchars($flash['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
             hidden></div>
    <?php endif; ?>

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
                <a href="index-admin.php" class="nav-item is-active" data-tooltip="Data Pengguna" aria-current="page">
                    <i class="ph ph-users"></i>
                    <span class="nav-item-label">Data Pengguna</span>
                    <span class="nav-item-badge"><?php echo $totalUsersAll; ?></span>
                </a>
                <a href="index-admin-log-user.php" class="nav-item" data-tooltip="Log Aktivitas">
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
                        <h1 class="topbar-title">Manajemen Pengguna</h1>
                        <span class="topbar-subtitle">Kelola akun terdaftar di TaskMinder</span>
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
                            <a href="index-admin-log-user.php" class="dropdown-item" role="menuitem">
                                <i class="ph ph-activity"></i>
                                <span>Log Aktivitas</span>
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
                <section class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                    <article class="stat-card">
                        <div>
                            <div class="stat-label">Total Pengguna</div>
                            <div class="stat-value"><?php echo $totalUsersAll; ?></div>
                        </div>
                        <div class="stat-icon is-accent"><i class="ph ph-users"></i></div>
                    </article>

                    <article class="stat-card">
                        <div>
                            <div class="stat-label">Total Tugas Tersimpan</div>
                            <div class="stat-value"><?php echo $totalTasksAll; ?></div>
                        </div>
                        <div class="stat-icon is-warning"><i class="ph ph-clipboard-text"></i></div>
                    </article>
                </section>

                <section class="admin-table-card" aria-label="Daftar pengguna">
                    <div class="admin-table-toolbar">
                        <form action="index-admin.php" method="get" class="admin-search-form">
                            <div class="admin-search-wrap">
                                <i class="ph ph-magnifying-glass"></i>
                                <input type="search"
                                       name="q"
                                       data-quick-search
                                       value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>"
                                       placeholder="Cari ID, nama, username, atau email..."
                                       aria-label="Cari pengguna">
                            </div>
                            <button type="submit" class="tm-btn tm-btn-primary tm-btn-sm">Cari</button>
                            <?php if ($searchTerm !== ''): ?>
                                <a href="index-admin.php" class="tm-btn tm-btn-secondary tm-btn-sm">Reset</a>
                            <?php endif; ?>
                        </form>

                        <span class="tm-badge tm-badge-neutral tabular-nums">
                            Menampilkan <?php echo count($users); ?> dari <?php echo $filteredTotal; ?> pengguna
                        </span>
                    </div>

                    <div class="table-scroll">
                        <table class="tm-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Pengguna</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th style="text-align: right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($users) > 0): ?>
                                    <?php foreach ($users as $u): ?>
                                        <?php $init = strtoupper(substr($u['name'] ?: $u['username'], 0, 1)); ?>
                                        <tr>
                                            <td><span class="id-pill">#<?php echo (int) $u['id_user']; ?></span></td>
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-initial-avatar"><?php echo htmlspecialchars($init, ENT_QUOTES, 'UTF-8'); ?></span>
                                                    <span class="user-name-primary"><?php echo htmlspecialchars($u['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                </div>
                                            </td>
                                            <td><span class="user-handle">@<?php echo htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                            <td><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td style="text-align: right;">
                                                <button type="button"
                                                        class="tm-btn tm-btn-danger-soft tm-btn-sm"
                                                        data-delete-user-id="<?php echo (int) $u['id_user']; ?>"
                                                        data-delete-user-name="<?php echo htmlspecialchars($u['name'] . ' (@' . $u['username'] . ')', ENT_QUOTES, 'UTF-8'); ?>">
                                                    <i class="ph ph-trash"></i>
                                                    <span>Hapus</span>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="table-empty-cell">
                                            Data pengguna tidak ditemukan untuk kata kunci tersebut.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="admin-table-footer">
                        <span class="tabular-nums">Halaman <?php echo $currentPage; ?> dari <?php echo $totalPages; ?></span>
                        <ul class="tm-pagination" aria-label="Paginasi pengguna">
                            <li>
                                <?php if ($currentPage > 1): ?>
                                    <a class="tm-page-btn" href="?page=<?php echo $currentPage - 1 . $queryParam; ?>">Sebelumnya</a>
                                <?php else: ?>
                                    <button class="tm-page-btn" disabled>Sebelumnya</button>
                                <?php endif; ?>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li>
                                    <a class="tm-page-btn <?php echo $currentPage === $i ? 'is-active' : ''; ?>"
                                       href="?page=<?php echo $i . $queryParam; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            <li>
                                <?php if ($currentPage < $totalPages): ?>
                                    <a class="tm-page-btn" href="?page=<?php echo $currentPage + 1 . $queryParam; ?>">Berikutnya</a>
                                <?php else: ?>
                                    <button class="tm-page-btn" disabled>Berikutnya</button>
                                <?php endif; ?>
                            </li>
                        </ul>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- CONFIRM DELETE USER MODAL -->
    <dialog class="tm-dialog" id="delete-user-dialog" aria-labelledby="delete-user-title">
        <div class="dialog-body" style="gap: 14px;">
            <div class="confirm-icon-wrap">
                <i class="ph ph-user-minus"></i>
            </div>
            <div>
                <h2 class="dialog-title" id="delete-user-title">Hapus akun pengguna?</h2>
                <p class="dialog-subtitle" style="margin-top: 6px; font-size: 14px; line-height: 1.55;">
                    Pengguna <strong id="delete-user-label" style="color: var(--text-primary);"></strong> akan dihapus secara permanen dari sistem.
                </p>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" class="tm-btn tm-btn-secondary" data-dialog-close>Batal</button>
            <form action="proses-delete.php" method="POST" id="delete-user-form" data-submit-lock style="margin:0;">
                <?php echo tm_csrf_field(); ?>
                <input type="hidden" name="id_user" id="delete-user-id-input" value="">
                <button type="submit" class="tm-btn tm-btn-danger">
                    <i class="ph ph-trash"></i>
                    <span>Ya, Hapus</span>
                </button>
            </form>
        </div>
    </dialog>

    <script src="../js/app-ui.js?v=<?php echo @filemtime(__DIR__ . '/../js/app-ui.js') ?: '2'; ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dlg = document.getElementById('delete-user-dialog');
            const label = document.getElementById('delete-user-label');
            const idInput = document.getElementById('delete-user-id-input');

            document.querySelectorAll('[data-delete-user-id]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    label.textContent = btn.dataset.deleteUserName || 'ini';
                    idInput.value = btn.dataset.deleteUserId || '';
                    dlg.showModal();
                });
            });
        });
    </script>
</body>

</html>
