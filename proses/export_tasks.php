<?php
require('koneksi.php');
require_once(__DIR__ . '/security.php');

$username = tm_require_user('../login-page.php');

$stmt = $koneksi->prepare("SELECT task_name, date, priority, status, description FROM task WHERE username = ? ORDER BY CASE WHEN status = 'done' THEN 1 ELSE 0 END ASC, date ASC, task_id DESC");
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();

$safeUser = preg_replace('/[^a-zA-Z0-9_-]/', '', $username) ?: 'user';
$filename = 'taskminder-' . $safeUser . '-' . date('Ymd') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
// UTF-8 BOM agar Excel langsung membaca karakter dengan rapi
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, ['Nama Tugas', 'Tanggal Tenggat', 'Prioritas', 'Status', 'Deskripsi']);

$priorityMap = ['high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah'];
$statusMap = ['done' => 'Selesai', 'pending' => 'Aktif'];

while ($row = $result->fetch_assoc()) {
    fputcsv($out, [
        $row['task_name'],
        $row['date'],
        $priorityMap[$row['priority']] ?? 'Sedang',
        $statusMap[$row['status']] ?? 'Aktif',
        $row['description'],
    ]);
}

fclose($out);
$stmt->close();
exit();
