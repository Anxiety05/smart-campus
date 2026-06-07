<?php
// admin/nilai.php - Rekap nilai
session_start();
require_once '../includes/config.php';
cekLogin(); cekAdmin();
$judul_halaman = "Rekap Nilai";

$nilai = mysqli_query($koneksi, "
    SELECT n.nilai, n.feedback, m.nama as nama_mhs, m.nim, t.judul, j.mata_kuliah, d.nama as dosen,
           COALESCE(n.updated_at, n.created_at) AS updated_at
    FROM nilai n
    JOIN pengumpulan_tugas p ON n.pengumpulan_tugas_id = p.id
    JOIN mahasiswa m ON p.mahasiswa_id = m.id
    JOIN tugas t ON p.tugas_id = t.id
    JOIN jadwal j ON t.jadwal_id = j.id
    JOIN dosen d ON n.dosen_id = d.id
    ORDER BY COALESCE(n.updated_at, n.created_at) DESC LIMIT 100
");

require_once '../includes/header_admin.php';
?>
<div class="page-header"><h4><i class="bi bi-award"></i> Rekap Nilai Mahasiswa</h4></div>

<div class="card"><div class="p-0 table-responsive">
<table class="table">
<thead><tr><th>Mahasiswa</th><th>Tugas</th><th>MK</th><th>Dosen</th><th>Nilai</th><th>Feedback</th></tr></thead>
<tbody>
<?php while ($n = mysqli_fetch_assoc($nilai)): ?>
<tr>
    <td><?= htmlspecialchars($n['nama_mhs']) ?> <small>(<?= $n['nim'] ?>)</small></td>
    <td><?= htmlspecialchars($n['judul']) ?></td>
    <td><?= htmlspecialchars($n['mata_kuliah']) ?></td>
    <td><?= htmlspecialchars($n['dosen']) ?></td>
    <td><span class="badge bg-success"><?= $n['nilai'] ?></span></td>
    <td class="small"><?= htmlspecialchars($n['feedback'] ?? '-') ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div></div>
<?php require_once '../includes/footer.php'; ?>