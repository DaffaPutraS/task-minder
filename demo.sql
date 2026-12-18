-- Jalankan setelah struktur tabel tugasakhir_php tersedia.
-- Akun demo lokal: demo / DemoMinder2026!
USE `tugasakhir_php`;

START TRANSACTION;

INSERT INTO `users` (`name`, `username`, `email`, `password`)
SELECT 'Pengguna Demo', 'demo', 'demo@taskminder.test',
       '$2y$10$TZpZC2doa.7c6pxU7MMDh..LS4tEtYwDmHjCiibrAI9vS/OpeB.2u'
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `username` = 'demo');

SET @tanggal_demo = DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR);

INSERT INTO `task` (`username`, `task_name`, `date`, `description`, `status`, `priority`)
SELECT `users`.`username`, contoh.nama, DATE_ADD(@tanggal_demo, INTERVAL contoh.hari DAY), contoh.deskripsi, contoh.status, contoh.prioritas
FROM `users`
CROSS JOIN (
    SELECT 'Rangkum jurnal Metodologi Penelitian' AS nama, -2 AS hari,
           'Rangkum tujuan, metode, dan temuan dari satu jurnal. Sertakan sitasi sebelum unggah ke LMS.' AS deskripsi,
           'pending' AS status, 'high' AS prioritas
    UNION ALL SELECT 'Kumpulkan laporan praktikum Basis Data', 0,
           'Lampirkan query JOIN, tangkapan layar hasil, dan kesimpulan dalam satu PDF.',
           'pending', 'high'
    UNION ALL SELECT 'Kerjakan kuis Statistika di LMS', 0,
           'Pelajari ulang peluang dan distribusi normal. Selesaikan kuis sebelum pukul 23.59 WIB.',
           'pending', 'medium'
    UNION ALL SELECT 'Diskusi kelompok Pancasila', 1,
           'Pilih satu studi kasus, bagi tugas pencarian referensi, dan catat hasil diskusi di dokumen bersama.',
           'done', 'medium'
    UNION ALL SELECT 'Kerjakan tugas Pemrograman Web', 2,
           'Buat formulir pendaftaran dengan validasi input dan unggah tautan repositori ke LMS.',
           'pending', 'high'
    UNION ALL SELECT 'Latihan presentasi proyek akhir', 4,
           'Siapkan slide dan bagi bagian presentasi. Latihan bersama kelompok dengan batas waktu 10 menit.',
           'pending', 'medium'
    UNION ALL SELECT 'Belajar untuk UAS Algoritma', 7,
           'Ulangi materi sorting dan searching, lalu kerjakan lima soal latihan dari pertemuan terakhir.',
           'pending', 'low'
) AS contoh
WHERE `users`.`username` = 'demo'
  AND `users`.`email` = 'demo@taskminder.test'
  AND NOT EXISTS (
      SELECT 1 FROM `task`
      WHERE `task`.`username` = `users`.`username` AND `task`.`task_name` = contoh.nama
  );

COMMIT;
