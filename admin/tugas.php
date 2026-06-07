<?php
// admin/tugas.php - Monitoring semua tugas
session_start();
require_once '../includes/config.php';
cekLogin(); cekAdmin();
$judul_halaman = "Monitoring Tugas";

$tugas = mysqli_query($koneksi, "
    SELECT t.*, d.nama as nama_dosen, j.mata_kuliah, j.prodi,
           (SELECT COUNT(*) FROM pengumpulan_tugas WHERE tugas_id=t.id) as total_kumpul
    FROM tugas t
    JOIN dosen d ON t.dosen_id = d.id
    JOIN jadwal j ON t.jadwal_id = j.id
    ORDER BY t.created_at DESC
");

require_once '../includes/header_admin.php';
?>
<div class="page-header"><h4><i class="bi bi-journal-text"></i> Monitoring Tugas dari Dosen</h4></div>

<div class="card"><div class="card-body p-0">
<table class="table mb-0">
<thead><tr><th>Judul</th><th>Dosen</th><th>MK / Prodi</th><th>Deadline</th><th>Terkumpul</th><th>Status</th></tr></thead>
<tbody>
<?php while ($t = mysqli_fetch_assoc($tugas)): ?>
<tr>
    <td><?= htmlspecialchars($t['judul']) ?></td>
    <td><?= htmlspecialchars($t['nama_dosen']) ?></td>
    <td><?= htmlspecialchars($t['mata_kuliah']) ?> <small>(<?= $t['prodi'] ?>)</small></td>
    <td><?= date('d M Y H:i', strtotime($t['deadline'])) ?></td>
    <td><span class="badge bg-info"><?= $t['total_kumpul'] ?></span></td>
    <td><span class="badge bg-<?= $t['status']==='aktif'?'success':'secondary' ?>"><?= $t['status'] ?></span></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div></div>
<?php require_once '../includes/footer.php'; ?>