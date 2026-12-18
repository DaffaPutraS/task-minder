<?php
require_once('proses/security.php');
$isLoggedIn = tm_user_username() !== null;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TaskMinder membantu Anda mencatat tugas, memantau countdown tenggat waktu, dan menjadwalkan prioritas dalam satu kalender yang bersih dan interaktif.">
    <title>TaskMinder — Atur Tugas & Tenggat Lebih Tenang</title>
    <link rel="icon" href="img/logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="css/tokens.css?v=<?php echo @filemtime(__DIR__ . '/css/tokens.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/app-shell.css?v=<?php echo @filemtime(__DIR__ . '/css/app-shell.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/style-index.css?v=<?php echo @filemtime(__DIR__ . '/css/style-index.css') ?: '2'; ?>">
</head>

<body class="lp-body">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <!-- HEADER -->
    <header class="lp-header" id="lp-header">
        <div class="lp-container lp-nav-inner">
            <a href="#home" class="lp-brand">
                <span class="lp-brand-mark">
                    <img src="img/logo.png" alt="Logo TaskMinder">
                </span>
                <span>TaskMinder</span>
            </a>

            <nav class="lp-nav-links" aria-label="Navigasi landing page">
                <a href="#features">Fitur</a>
                <a href="#workflow">Cara Kerja</a>
                <a href="#start">Mulai</a>
            </nav>

            <div class="lp-nav-actions">
                <?php if ($isLoggedIn): ?>
                    <a href="dashboard.php" class="tm-btn tm-btn-primary tm-btn-sm">
                        <i class="ph ph-squares-four"></i>
                        <span>Buka Dashboard</span>
                    </a>
                <?php else: ?>
                    <a href="login-page.php" class="tm-btn tm-btn-ghost tm-btn-sm">Masuk</a>
                    <a href="register-page.php" class="tm-btn tm-btn-primary tm-btn-sm">Daftar Gratis</a>
                <?php endif; ?>
            </div>

            <button type="button" class="lp-menu-toggle" id="lp-menu-toggle" aria-label="Buka menu" aria-expanded="false">
                <i class="ph ph-list"></i>
            </button>
        </div>

        <div class="lp-mobile-drawer" id="lp-mobile-drawer">
            <a href="#features" class="mobile-nav-link">Fitur</a>
            <a href="#workflow" class="mobile-nav-link">Cara Kerja</a>
            <a href="#start" class="mobile-nav-link">Mulai</a>
            <?php if ($isLoggedIn): ?>
                <a href="dashboard.php" class="tm-btn tm-btn-primary">Buka Dashboard</a>
            <?php else: ?>
                <a href="login-page.php" class="tm-btn tm-btn-secondary">Masuk</a>
                <a href="register-page.php" class="tm-btn tm-btn-primary">Daftar Gratis</a>
            <?php endif; ?>
        </div>
    </header>

    <main id="main-content">
        <!-- HERO -->
        <section class="lp-hero" id="home">
            <div class="lp-container lp-hero-grid">
                <div>
                    <div class="lp-kicker">
                        <i class="ph ph-sparkle"></i>
                        <span>Manajemen Tugas & Tenggat Harian</span>
                    </div>
                    <h1 class="lp-hero-title">
                        Atur tugas harian tanpa <span>terlewat tenggat.</span>
                    </h1>
                    <p class="lp-hero-copy">
                        TaskMinder merangkum seluruh pekerjaan, hitung mundur deadline, dan jadwal kalender Anda dalam ruang kerja yang bersih, cepat, dan mudah dipantau setiap hari.
                    </p>
                    <div class="lp-hero-cta">
                        <a href="<?php echo $isLoggedIn ? 'dashboard.php' : 'register-page.php'; ?>" class="tm-btn tm-btn-primary">
                            <span><?php echo $isLoggedIn ? 'Lanjut ke Dashboard' : 'Mulai Gratis Sekarang'; ?></span>
                            <i class="ph ph-arrow-right"></i>
                        </a>
                        <a href="#features" class="tm-btn tm-btn-secondary">
                            <span>Lihat Fitur</span>
                        </a>
                    </div>
                    <div class="lp-hero-metrics">
                        <div class="lp-metric-item">
                            <i class="ph ph-check-circle"></i>
                            <span>Countdown otomatis</span>
                        </div>
                        <div class="lp-metric-item">
                            <i class="ph ph-calendar-check"></i>
                            <span>Kalender sinkron live</span>
                        </div>
                        <div class="lp-metric-item">
                            <i class="ph ph-lightning"></i>
                            <span>Ringan & responsif</span>
                        </div>
                    </div>
                </div>

                <!-- Interactive Product Preview -->
                <div class="lp-preview-window" aria-label="Pratinjau interaktif ruang kerja TaskMinder">
                    <div class="preview-bar">
                        <div class="preview-dots" aria-hidden="true">
                            <span></span><span></span><span></span>
                        </div>
                        <div class="preview-tabs" role="tablist" aria-label="Filter demo tugas">
                            <button type="button" class="preview-tab is-active" data-demo-filter="all">Semua</button>
                            <button type="button" class="preview-tab" data-demo-filter="soon">Segera</button>
                            <button type="button" class="preview-tab" data-demo-filter="upcoming">Terjadwal</button>
                        </div>
                    </div>

                    <div class="preview-body">
                        <div class="preview-task" data-demo-status="soon">
                            <div>
                                <h4>Presentasi Prototype UI/UX</h4>
                                <p>Finalisasi alur interaksi dan slide demo untuk review tim.</p>
                            </div>
                            <span class="tm-badge tm-badge-soon"><span class="tm-badge-dot"></span>Hari ini</span>
                        </div>

                        <div class="preview-task" data-demo-status="soon">
                            <div>
                                <h4>Laporan Praktikum Basis Data</h4>
                                <p>Lengkapi ERD, normalisasi tabel, dan tangkapan layar query.</p>
                            </div>
                            <span class="tm-badge tm-badge-soon"><span class="tm-badge-dot"></span>2 hari lagi</span>
                        </div>

                        <div class="preview-task" data-demo-status="upcoming">
                            <div>
                                <h4>Riset Arsitektur Sistem</h4>
                                <p>Susun catatan perbandingan performa dan dokumentasi API.</p>
                            </div>
                            <span class="tm-badge tm-badge-upcoming"><span class="tm-badge-dot"></span>6 hari lagi</span>
                        </div>
                    </div>

                    <div class="preview-footer">
                        <span><i class="ph ph-cursor-click"></i> Coba klik filter di atas</span>
                        <span class="tabular-nums">3 tugas aktif</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- FEATURES BENTO -->
        <section class="lp-section" id="features">
            <div class="lp-container">
                <div class="lp-section-head reveal">
                    <div class="lp-section-eyebrow">Fitur Utama</div>
                    <h2 class="lp-section-title">Dirancang agar fokus Anda tetap pada pekerjaan penting</h2>
                    <p class="lp-section-desc">Setiap detail antarmuka dibuat rapi tanpa gangguan visual—dari kartu tugas hingga kalender bulanan.</p>
                </div>

                <div class="bento-grid">
                    <article class="bento-card bento-span-7 reveal">
                        <div class="bento-icon"><i class="ph ph-squares-four"></i></div>
                        <h3>Kartu Tugas Terstruktur & Mode Grid / Daftar</h3>
                        <p>Simpan judul, deskripsi lengkap, dan tenggat setiap tugas. Cari secara instan dengan pintasan Ctrl+K, saring berdasarkan urgensi, dan pilih tampilan grid atau daftar sesuai kebiasaan Anda.</p>
                        <div class="bento-mini-visual">
                            <span class="tm-badge tm-badge-neutral"><i class="ph ph-magnifying-glass"></i> Pencarian Live</span>
                            <span class="tm-badge tm-badge-neutral"><i class="ph ph-funnel"></i> Filter Status</span>
                            <span class="tm-badge tm-badge-neutral"><i class="ph ph-list-bullets"></i> Grid & List</span>
                        </div>
                    </article>

                    <article class="bento-card bento-span-5 reveal">
                        <div class="bento-icon"><i class="ph ph-hourglass-high"></i></div>
                        <h3>Countdown Tenggat Otomatis</h3>
                        <p>Setiap tugas otomatis menghitung sisa hari hingga deadline dengan kode warna yang jelas agar prioritas langsung terlihat sekilas.</p>
                        <div class="bento-mini-visual">
                            <span class="tm-badge tm-badge-overdue"><span class="tm-badge-dot"></span>Terlewat</span>
                            <span class="tm-badge tm-badge-soon"><span class="tm-badge-dot"></span>Besok</span>
                            <span class="tm-badge tm-badge-upcoming"><span class="tm-badge-dot"></span>5 hari lagi</span>
                        </div>
                    </article>

                    <article class="bento-card bento-span-5 reveal">
                        <div class="bento-icon"><i class="ph ph-calendar-blank"></i></div>
                        <h3>Kalender Sinkron Otomatis</h3>
                        <p>Seluruh tugas langsung muncul di kalender bulanan, mingguan, dan agenda. Klik tanggal mana pun untuk menambahkan jadwal baru seketika.</p>
                        <div class="bento-mini-visual">
                            <span class="tm-badge tm-badge-upcoming"><i class="ph ph-calendar-plus"></i> Klik Tanggal → Tambah Tugas</span>
                        </div>
                    </article>

                    <article class="bento-card bento-span-7 reveal">
                        <div class="bento-icon"><i class="ph ph-sidebar-simple"></i></div>
                        <h3>Panel Geser Cepat Tanpa Pindah Halaman</h3>
                        <p>Baca deskripsi panjang, sunting tenggat, atau hapus tugas dengan konfirmasi aman melalui slide-over drawer yang halus—menjaga konteks kerja Anda tetap utuh.</p>
                        <div class="bento-mini-visual">
                            <span class="tm-badge tm-badge-neutral"><i class="ph ph-eye"></i> Detail Cepat</span>
                            <span class="tm-badge tm-badge-neutral"><i class="ph ph-pencil-simple"></i> Edit Instan</span>
                            <span class="tm-badge tm-badge-neutral"><i class="ph ph-shield-check"></i> Konfirmasi Hapus</span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- HOW IT WORKS -->
        <section class="lp-section" id="workflow" style="padding-top: 24px;">
            <div class="lp-container">
                <div class="lp-section-head reveal">
                    <div class="lp-section-eyebrow">Cara Kerja</div>
                    <h2 class="lp-section-title">Tiga langkah sederhana untuk mulai rapi</h2>
                </div>

                <div class="steps-grid">
                    <article class="step-card reveal">
                        <div class="step-number">01</div>
                        <h3>Buat Akun dalam Hitungan Detik</h3>
                        <p>Daftar dengan nama, email, dan username Anda untuk membuka ruang kerja pribadi yang terpisah dan aman.</p>
                    </article>

                    <article class="step-card reveal">
                        <div class="step-number">02</div>
                        <h3>Catat Tugas & Tenggatnya</h3>
                        <p>Tambahkan detail pekerjaan langsung dari Dashboard atau klik tanggal di Kalender. Status countdown langsung aktif otomatis.</p>
                    </article>

                    <article class="step-card reveal">
                        <div class="step-number">03</div>
                        <h3>Pantau & Selesaikan Tepat Waktu</h3>
                        <p>Saring tugas yang segera jatuh tempo, perbarui catatan kapan saja, dan jaga ritme produktivitas Anda setiap minggu.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- CLOSING CTA -->
        <section class="lp-section" id="start" style="padding-top: 24px;">
            <div class="lp-container">
                <div class="lp-cta-box reveal">
                    <div>
                        <h2>Siap menata jadwal tugas Anda hari ini?</h2>
                        <p>Mulai gunakan TaskMinder gratis dan rasakan ruang kerja yang bersih, cepat, serta bebas dari tenggat terlewat.</p>
                    </div>
                    <div class="lp-cta-actions">
                        <a href="<?php echo $isLoggedIn ? 'dashboard.php' : 'register-page.php'; ?>" class="tm-btn tm-btn-primary">
                            <span><?php echo $isLoggedIn ? 'Buka Dashboard' : 'Buat Akun Gratis'; ?></span>
                            <i class="ph ph-arrow-right"></i>
                        </a>
                        <?php if (!$isLoggedIn): ?>
                            <a href="login-page.php" class="tm-btn tm-btn-secondary">Sudah Punya Akun</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- FOOTER -->
    <footer class="lp-footer">
        <div class="lp-container lp-footer-inner">
            <div class="lp-footer-copy">
                &copy; <?php echo date('Y'); ?> <strong>TaskMinder</strong>. Dirancang untuk produktivitas harian.
            </div>
            <nav class="lp-footer-links" aria-label="Tautan footer">
                <a href="#home">Beranda</a>
                <a href="#features">Fitur</a>
                <a href="login-page.php">Masuk</a>
                <a href="register-page.php">Daftar</a>
                <a href="admin/login-page-admin.php" title="Login Administrator">Admin</a>
            </nav>
        </div>
    </footer>

    <script src="js/home-page.js?v=<?php echo @filemtime(__DIR__ . '/js/home-page.js') ?: '2'; ?>"></script>
</body>

</html>
