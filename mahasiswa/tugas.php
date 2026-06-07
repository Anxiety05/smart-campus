<?php
// ============================================================
// mahasiswa/tugas.php - Daftar tugas + Upload
// ============================================================
session_start();
require_once '../includes/config.php';

cekLogin();
cekMahasiswa();

$judul_halaman = "Tugas";
$mhs = getMahasiswaId();
$mhs_id = (int)$mhs['id'];
$prodi = $mhs['prodi'];

$pesan = $tipe = '';

// Upload tugas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'upload_tugas') {
    $tugas_id = (int)$_POST['tugas_id'];
    $catatan = bersihkan($_POST['catatan'] ?? '');

    // Cek tugas valid + deadline
    $t = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tugas WHERE id=$tugas_id AND status='aktif'"));
    if ($t) {
        $is_late = strtotime(date('Y-m-d H:i:s')) > strtotime($t['deadline']);
        $up = handleTugasUpload('file_tugas', 'pengumpulan');
        if ($up['success']) {
            $file = $up['filename'];
            $status = $is_late ? 'terlambat' : 'dikumpulkan';
            // Insert or replace if already uploaded before deadline (allow re-upload)
            $cek = mysqli_query($koneksi, "SELECT id FROM pengumpulan_tugas WHERE tugas_id=$tugas_id AND mahasiswa_id=$mhs_id");
            if (mysqli_num_rows($cek) > 0) {
                $pid = mysqli_fetch_assoc($cek)['id'];
                // update file
                mysqli_query($koneksi, "UPDATE pengumpulan_tugas SET file_tugas='$file', catatan_mahasiswa='$catatan', waktu_upload=NOW(), status='$status' WHERE id=$pid");
            } else {
                mysqli_query($koneksi, "INSERT INTO pengumpulan_tugas (tugas_id, mahasiswa_id, file_tugas, catatan_mahasiswa, status) VALUES ($tugas_id, $mhs_id, '$file', '$catatan', '$status')");
            }
            $pesan = "Tugas berhasil diupload" . ($is_late ? " (terlambat)." : ".");
            $tipe = 'success';
        } else {
            $pesan = $up['error'];
            $tipe = 'danger';
        }
    }
}

// Ambil tugas aktif yang relevan untuk prodi (via jadwal)
$tugas_list = mysqli_query($koneksi, "
    SELECT t.*, j.mata_kuliah, j.prodi,
           p.id as peng_id, p.file_tugas, p.waktu_upload, p.status as upload_status,
           n.nilai, n.feedback
    FROM tugas t
    JOIN jadwal j ON t.jadwal_id = j.id
    LEFT JOIN pengumpulan_tugas p ON p.tugas_id = t.id AND p.mahasiswa_id = $mhs_id
    LEFT JOIN nilai n ON n.pengumpulan_tugas_id = p.id
    WHERE t.status='aktif' AND j.prodi = '$prodi'
    ORDER BY t.deadline ASC
");

require_once '../includes/header_mahasiswa.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-journal-text"></i> Tugas Kuliah</h1>
    <p class="text-muted">Kumpulkan tugas sebelum deadline. Anda dapat mengganti file sebelum tenggat waktu.</p>
</div>

<?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div><?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Judul & MK</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th>Nilai</th>
                        <th style="width: 320px;">Aksi / Upload</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($tugas_list) > 0): while ($t = mysqli_fetch_assoc($tugas_list)): 
                    $deadline_passed = strtotime($t['deadline']) < time();
                    $uploaded = !empty($t['peng_id']);
                ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($t['judul']) ?></strong><br>
                            <small class="text-muted"><?= htmlspecialchars($t['mata_kuliah']) ?></small>
                            <?php if ($t['file_lampiran']): ?>
                                <a href="../uploads/tugas_lampiran/<?= $t['file_lampiran'] ?>" target="_blank" class="ms-2 small"><i class="bi bi-paperclip"></i> Lampiran</a>
                            <?php endif; ?>
                        </td>
                        <td class="<?= $deadline_passed ? 'text-danger' : '' ?>">
                            <?= date('d M Y H:i', strtotime($t['deadline'])) ?>
                            <?php if ($deadline_passed): ?><span class="badge bg-danger ms-1">Lewat</span><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($uploaded): ?>
                                <span class="badge bg-success">Sudah dikumpulkan</span>
                                <?php if ($t['upload_status'] === 'terlambat'): ?><span class="badge bg-warning">Terlambat</span><?php endif; ?>
                            <?php else: ?>
                                <span class="badge bg-secondary">Belum</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($t['nilai'] !== null): ?>
                                <span class="fw-bold text-success"><?= $t['nilai'] ?></span>
                                <?php if ($t['feedback']): ?><div class="small text-muted"><?= htmlspecialchars(substr($t['feedback'],0,60)) ?>...</div><?php endif; ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td>
                            <?php if ($uploaded): ?>
                                <a href="../uploads/pengumpulan/<?= htmlspecialchars($t['file_tugas']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Lihat File</a>
                            <?php endif; ?>

                            <?php if (!$deadline_passed || $uploaded): // izinkan upload / reupload sebelum atau jika sudah kumpul (meski lewat, tapi tetap catat) ?>
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal<?= $t['id'] ?>">Upload / Ganti</button>

                                <div class="modal fade" id="uploadModal<?= $t['id'] ?>" tabindex="-1">
                                  <div class="modal-dialog">
                                    <div class="modal-content">
                                      <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="aksi" value="upload_tugas">
                                        <input type="hidden" name="tugas_id" value="<?= $t['id'] ?>">
                                        <div class="modal-header">
                                          <h5 class="modal-title">Upload Tugas: <?= htmlspecialchars($t['judul']) ?></h5>
                                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">File Tugas (pdf/doc/zip/jpg max 5MB)</label>
                                                <input type="file" name="file_tugas" class="form-control" required>
                                            </div>
                                            <div>
                                                <label class="form-label">Catatan (opsional)</label>
                                                <textarea name="catatan" class="form-control" rows="2"><?= htmlspecialchars($t['catatan_mahasiswa'] ?? '') ?></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary">Kumpulkan</button>
                                        </div>
                                      </form>
                                    </div>
                                  </div>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">Tidak dapat dikumpulkan (deadline lewat)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr><td colspan="5" class="text-center py-5 text-muted">Tidak ada tugas aktif untuk prodi Anda saat ini.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>