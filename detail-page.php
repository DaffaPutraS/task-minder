<?php
require_once('proses/security.php');
$username = tm_require_user('login-page.php');

require('proses/koneksi.php');

$task_id = isset($_GET['task_id']) ? (int) $_GET['task_id'] : 0;

$stmt = $koneksi->prepare('SELECT task_id, task_name, date, description, status, priority FROM task WHERE task_id = ? AND username = ?');
$stmt->bind_param('is', $task_id, $username);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    header('Location: dashboard.php');
    exit();
}

date_default_timezone_set('Asia/Jakarta');
$today = new DateTime('today');
$monthsId = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

$isDone = (($row['status'] ?? 'pending') === 'done');
$priority = in_array($row['priority'] ?? 'medium', ['low', 'medium', 'high'], true) ? $row['priority'] : 'medium';
$priorityLabels = ['high' => 'Prioritas Tinggi', 'medium' => 'Prioritas Sedang', 'low' => 'Prioritas Rendah'];

$status = $isDone ? 'done' : 'upcoming';
$badgeLabel = $isDone ? 'Selesai' : 'Terjadwal';
$formattedDate = $row['date'];

if (!empty($row['date'])) {
    try {
        $target = new DateTime($row['date']);
        $daysDiff = (int) $today->diff($target)->format('%r%a');
        $formattedDate = (int) $target->format('j') . ' ' . $monthsId[(int) $target->format('n')] . ' ' . $target->format('Y');

        if ($isDone) {
            $status = 'done';
            $badgeLabel = 'Selesai';
        } elseif ($daysDiff < 0) {
            $status = 'overdue';
            $badgeLabel = 'Terlewat ' . abs($daysDiff) . ' hari';
        } elseif ($daysDiff === 0) {
            $status = 'soon';
            $badgeLabel = 'Hari ini';
        } elseif ($daysDiff === 1) {
            $status = 'soon';
            $badgeLabel = 'Besok';
        } elseif ($daysDiff <= 3) {
            $status = 'soon';
            $badgeLabel = $daysDiff . ' hari lagi';
        } else {
            $status = 'upcoming';
            $badgeLabel = $daysDiff . ' hari lagi';
        }
    } catch (Exception $e) {
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Tugas | TaskMinder</title>
    <link rel="icon" href="img/logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="css/tokens.css?v=<?php echo @filemtime(__DIR__ . '/css/tokens.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/app-shell.css?v=<?php echo @filemtime(__DIR__ . '/css/app-shell.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/style-dashboard.css?v=<?php echo @filemtime(__DIR__ . '/css/style-dashboard.css') ?: '2'; ?>">
    <link rel="stylesheet" href="css/style-task-pages.css?v=<?php echo @filemtime(__DIR__ . '/css/style-task-pages.css') ?: '2'; ?>">
</head>

<body>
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

            <article class="task-surface-card">
                <div class="task-surface-header">
                    <div class="task-detail-meta">
                        <span class="tm-badge tm-badge-<?php echo $status; ?>">
                            <span class="tm-badge-dot"></span>
                            <?php echo htmlspecialchars($badgeLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <span class="priority-chip is-<?php echo $priority; ?>">
                            <?php echo htmlspecialchars($priorityLabels[$priority], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <span class="detail-date-pill">
                            <i class="ph ph-calendar-blank"></i>
                            <span><?php echo htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8'); ?></span>
                        </span>
                    </div>
                    <h1 style="margin-top: 10px;"><?php echo htmlspecialchars($row['task_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                </div>

                <div class="task-surface-body">
                    <div>
                        <div class="detail-section-label">Deskripsi Tugas</div>
                        <div class="task-detail-content"><?php echo htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                </div>

                <div class="task-surface-footer">
                    <a href="dashboard.php" class="tm-btn tm-btn-secondary">Kembali</a>
                    <a href="edit-page.php?task_id=<?php echo (int) $row['task_id']; ?>" class="tm-btn tm-btn-primary">
                        <i class="ph ph-pencil-simple"></i>
                        <span>Edit Tugas</span>
                    </a>
                </div>
            </article>
        </main>
    </div>
</body>

</html>
