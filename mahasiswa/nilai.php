<?php
// ============================================================
// mahasiswa/nilai.php - Lihat nilai & feedback
// ============================================================
session_start();
require_once '../includes/config.php';

cekLogin();
cekMahasiswa();

$judul_halaman = "Nilai";
$mhs = getMahasiswaId();
$mhs_id = (int)$mhs['id'];

$nilai_list = mysqli_query($koneksi, "
    SELECT n.nilai, n.feedback, 
           COALESCE(n.updated_at, n.created_at) AS updated_at,
           p.waktu_upload,
           t.judul, t.deadline,
           j.mata_kuliah
    FROM nilai n
    JOIN pengumpulan_tugas p ON n.pengumpulan_tugas_id = p.id
    JOIN tugas t ON p.tugas_id = t.id
    JOIN jadwal j ON t.jadwal_id = j.id
    WHERE p.mahasiswa_id = $mhs_id
    ORDER BY COALESCE(n.updated_at, n.created_at) DESC
");

require_once '../includes/header_mahasiswa.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-award"></i> Nilai & Feedback</h1>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>Mata Kuliah</th>
                    <th>Judul Tugas</th>
                    <th>Nilai</th>
                    <th>Feedback Dosen</th>
                    <th>Tanggal Dinilai</th>
                </tr></thead>
                <tbody>
                <?php if (mysqli_num_rows($nilai_list) > 0): while ($n = mysqli_fetch_assoc($nilai_list)): ?>
                    <tr>
                        <td><?= htmlspecialchars($n['mata_kuliah']) ?></td>
                        <td><strong><?= htmlspecialchars($n['judul']) ?></strong></td>
                        <td><span class="badge bg-success fs-5 px-3 py-2"><?= $n['nilai'] ?></span></td>
                        <td><?= $n['feedback'] ? nl2br(htmlspecialchars($n['feedback'])) : '<span class="text-muted">—</span>' ?></td>
                        <td class="text-muted small"><?= date('d M Y H:i', strtotime($n['updated_at'])) ?></td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr><td colspan="5" class="text-center py-5 text-muted">Belum ada nilai yang masuk. Nilai akan muncul setelah dosen memberikan penilaian pada tugas yang Anda kumpulkan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>