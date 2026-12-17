<?php
require('proses/koneksi.php');
session_start();

if (!isset($_SESSION['username'])) {
    $_SESSION['msg'] = 'Anda harus login untuk mengakses halaman ini';
    header('Location: login-page.php');
    exit();
}

$username = $_SESSION['username'];
$id = isset($_GET['task_id']) ? (int) $_GET['task_id'] : 0;

$stmt = $koneksi->prepare('SELECT task_id, username, task_name, date, description FROM task WHERE task_id = ? AND username = ?');
$stmt->bind_param('is', $id, $username);
$stmt->execute();
$task = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$task) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Tugas tidak ditemukan.'];
    header('Location: dashboard.php');
    exit();
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tugas | TaskMinder</title>
    <link rel="icon" href="img/logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="css/tokens.css?v=<?php echo @filemtime(__DIR__ . '/css/tokens.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/app-shell.css?v=<?php echo @filemtime(__DIR__ . '/css/app-shell.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/style-task-pages.css?v=<?php echo @filemtime(__DIR__ . '/css/style-task-pages.css') ?: '2'; ?>">
</head>

<body>
    <?php if ($flash): ?>
        <div id="tm-flash-data"
             data-type="<?php echo htmlspecialchars($flash['type'] ?? 'info', ENT_QUOTES, 'UTF-8'); ?>"
             data-message="<?php echo htmlspecialchars($flash['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
             hidden></div>
    <?php endif; ?>

    <div class="task-page-wrap">
        <header class="task-page-topbar">
            <a href="dashboard.php" class="task-page-brand">
                <img src="img/logo.png" alt="Logo TaskMinder">
                <span>TaskMinder</span>
            </a>
            <a href="dashboard.php" class="tm-btn tm-btn-secondary tm-btn-sm">
                <i class="ph ph-squares-four"></i>
                <span>Dashboard</span>
            </a>
        </header>

        <main class="task-page-main">
            <a href="dashboard.php" class="task-breadcrumb">
                <i class="ph ph-arrow-left"></i>
                <span>Kembali ke Dashboard</span>
            </a>

            <section class="task-surface-card">
                <div class="task-surface-header">
                    <h1>Edit Tugas</h1>
                    <p>Perbarui judul, tanggal tenggat, atau catatan untuk tugas ini.</p>
                </div>

                <form action="proses/edit.php" method="post">
                    <input type="hidden" name="task_id" value="<?php echo (int) $task['task_id']; ?>">
                    <input type="hidden" name="username" value="<?php echo htmlspecialchars($task['username'], ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="task-surface-body">
                        <div class="tm-field">
                            <label class="tm-label" for="task_name">Nama Tugas</label>
                            <input type="text"
                                   id="task_name"
                                   name="task_name"
                                   class="tm-input"
                                   maxlength="100"
                                   value="<?php echo htmlspecialchars($task['task_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                   required>
                        </div>

                        <div class="tm-field">
                            <label class="tm-label" for="date">Tanggal Tenggat</label>
                            <input type="date"
                                   id="date"
                                   name="date"
                                   class="tm-input tabular-nums"
                                   value="<?php echo htmlspecialchars($task['date'], ENT_QUOTES, 'UTF-8'); ?>"
                                   required>
                        </div>

                        <div class="tm-field">
                            <label class="tm-label" for="description">
                                <span>Deskripsi Tugas</span>
                                <span class="tm-field-hint tabular-nums" id="char-count">0 / 200</span>
                            </label>
                            <textarea id="description"
                                      name="description"
                                      class="tm-textarea"
                                      maxlength="200"
                                      rows="5"
                                      required><?php echo htmlspecialchars($task['description'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                    </div>

                    <div class="task-surface-footer">
                        <a href="dashboard.php" class="tm-btn tm-btn-secondary">Batal</a>
                        <button type="submit" class="tm-btn tm-btn-primary">
                            <i class="ph ph-floppy-disk"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </section>
        </main>
    </div>

    <script src="js/app-ui.js?v=<?php echo @filemtime(__DIR__ . '/js/app-ui.js') ?: '2'; ?>"></script>
    <script>
        const desc = document.getElementById('description');
        const counter = document.getElementById('char-count');
        const syncCount = () => { counter.textContent = `${desc.value.length} / 200`; };
        desc.addEventListener('input', syncCount);
        syncCount();
    </script>
</body>

</html>
