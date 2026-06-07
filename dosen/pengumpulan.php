<?php
// ============================================================
// dosen/pengumpulan.php - Lihat pengumpulan & beri nilai
// ============================================================
session_start();
require_once '../includes/config.php';

cekLogin();
cekDosen();

$judul_halaman = "Pengumpulan & Nilai";
$dosen_id = getDosenId();
$pesan = $tipe = '';

if (!$dosen_id) die("Dosen tidak ditemukan.");

$tugas_id = isset($_GET['tugas_id']) ? (int)$_GET['tugas_id'] : 0;

// Ambil tugas milik dosen
$tugas_q = mysqli_query($koneksi, "SELECT t.*, j.mata_kuliah FROM tugas t JOIN jadwal j ON t.jadwal_id=j.id WHERE t.dosen_id=$dosen_id ORDER BY t.deadline DESC");

// Jika tugas dipilih, ambil detail + pengumpulan
$selected_tugas = null;
$pengumpulan = [];
$belum_kumpul = [];

if ($tugas_id > 0) {
    $selected_tugas = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT t.*, j.mata_kuliah, j.prodi FROM tugas t JOIN jadwal j ON t.jadwal_id=j.id WHERE t.id=$tugas_id AND t.dosen_id=$dosen_id"));
    if ($selected_tugas) {
        // Pengumpulan
        $pengumpulan = mysqli_query($koneksi, "
            SELECT p.*, m.nim, m.nama, n.nilai, n.feedback, n.id as nilai_id
            FROM pengumpulan_tugas p
            JOIN mahasiswa m ON p.mahasiswa_id = m.id
            LEFT JOIN nilai n ON n.pengumpulan_tugas_id = p.id
            WHERE p.tugas_id = $tugas_id
            ORDER BY p.waktu_upload ASC
        ");

        // Mahasiswa yang belum kumpul (berdasarkan prodi jadwal)
        $prodi = $selected_tugas['prodi'];
        $belum = mysqli_query($koneksi, "
            SELECT m.id, m.nim, m.nama 
            FROM mahasiswa m 
            WHERE m.prodi = '$prodi' 
            AND m.id NOT IN (SELECT mahasiswa_id FROM pengumpulan_tugas WHERE tugas_id=$tugas_id)
            ORDER BY m.nama
        ");
        while ($b = mysqli_fetch_assoc($belum)) $belum_kumpul[] = $b;
    }
}

// Proses beri / update nilai
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'simpan_nilai') {
    $peng_id = (int)$_POST['pengumpulan_id'];
    $nilai = (float)$_POST['nilai'];
    $feedback = bersihkan($_POST['feedback']);

    // Validasi pengumpulan milik dosen
    $valid = mysqli_query($koneksi, "
        SELECT p.id FROM pengumpulan_tugas p 
        JOIN tugas t ON p.tugas_id = t.id 
        WHERE p.id=$peng_id AND t.dosen_id=$dosen_id LIMIT 1
    ");
    if (mysqli_num_rows($valid) > 0) {
        $cekN = mysqli_query($koneksi, "SELECT id FROM nilai WHERE pengumpulan_tugas_id=$peng_id LIMIT 1");
        if (mysqli_num_rows($cekN) > 0) {
            // updated_at akan otomatis ter-update jika kolom ada (ON UPDATE CURRENT_TIMESTAMP)
            $sql = "UPDATE nilai SET nilai=$nilai, feedback='$feedback', dosen_id=$dosen_id WHERE pengumpulan_tugas_id=$peng_id";
        } else {
            $sql = "INSERT INTO nilai (pengumpulan_tugas_id, dosen_id, nilai, feedback) VALUES ($peng_id, $dosen_id, $nilai, '$feedback')";
        }
        if (mysqli_query($koneksi, $sql)) {
            $pesan = "Nilai berhasil disimpan.";
            $tipe = 'success';
        }
    }
    // refresh
    header("Location: pengumpulan.php?tugas_id=$tugas_id&msg=1");
    exit;
}

if (isset($_GET['msg'])) {
    $pesan = "Nilai berhasil disimpan.";
    $tipe = 'success';
}

require_once '../includes/header_dosen.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-clipboard-data"></i> Pengumpulan Tugas & Penilaian</h1>
</div>

<?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div><?php endif; ?>

<div class="row">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><strong>Pilih Tugas</strong></div>
            <div class="list-group list-group-flush">
                <?php while ($t = mysqli_fetch_assoc($tugas_q)): ?>
                    <a href="?tugas_id=<?= $t['id'] ?>" class="list-group-item list-group-item-action <?= ($t['id']==$tugas_id ? 'active' : '') ?>">
                        <?= htmlspecialchars($t['judul']) ?><br>
                        <small><?= $t['mata_kuliah'] ?> • Deadline: <?= date('d M', strtotime($t['deadline'])) ?></small>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if ($selected_tugas): ?>
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between">
                    <div>
                        <strong><?= htmlspecialchars($selected_tugas['judul']) ?></strong><br>
                        <span class="small text-muted"><?= $selected_tugas['mata_kuliah'] ?> • <?= $selected_tugas['prodi'] ?></span>
                    </div>
                    <div>
                        <a href="tugas.php" class="btn btn-sm btn-outline-secondary">Kembali ke Daftar Tugas</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">Deadline: <strong><?= date('d F Y H:i', strtotime($selected_tugas['deadline'])) ?></strong></div>
                        <div class="col-md-6">Total terkumpul: <strong><?= mysqli_num_rows($pengumpulan) ?></strong></div>
                    </div>
                    <?php if ($selected_tugas['deskripsi']): ?>
                        <div class="mt-2 text-muted small"><?= nl2br(htmlspecialchars($selected_tugas['deskripsi'])) ?></div>
                    <?php endif; ?>
                    <?php if ($selected_tugas['file_lampiran']): ?>
                        <a href="../uploads/tugas_lampiran/<?= $selected_tugas['file_lampiran'] ?>" target="_blank" class="btn btn-sm btn-link mt-2">Unduh Lampiran Dosen</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sudah Kumpul -->
            <div class="card mb-4">
                <div class="card-header bg-white"><strong>Mahasiswa yang Sudah Mengumpulkan</strong></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr>
                                <th>Mahasiswa</th>
                                <th>Waktu Upload</th>
                                <th>File</th>
                                <th>Nilai</th>
                                <th style="width:280px;">Beri Nilai & Feedback</th>
                            </tr></thead>
                            <tbody>
                            <?php if (mysqli_num_rows($pengumpulan) > 0): while ($p = mysqli_fetch_assoc($pengumpulan)): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($p['nama']) ?></strong><br><small class="text-muted"><?= $p['nim'] ?></small></td>
                                    <td><?= date('d M H:i', strtotime($p['waktu_upload'])) ?><br><?php if (strtotime($p['waktu_upload']) > strtotime($selected_tugas['deadline'])): ?><span class="badge bg-warning">Terlambat</span><?php endif; ?></td>
                                    <td>
                                        <a href="../uploads/pengumpulan/<?= htmlspecialchars($p['file_tugas']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-download"></i> Download
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($p['nilai'] !== null): ?>
                                            <span class="badge bg-success fs-6 px-3"><?= $p['nilai'] ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-flex gap-1">
                                            <input type="hidden" name="aksi" value="simpan_nilai">
                                            <input type="hidden" name="pengumpulan_id" value="<?= $p['id'] ?>">
                                            <input type="number" step="0.1" min="0" max="100" name="nilai" class="form-control form-control-sm" style="width:70px" value="<?= $p['nilai'] ?? '' ?>" placeholder="Nilai" required>
                                            <input type="text" name="feedback" class="form-control form-control-sm" placeholder="Feedback singkat" value="<?= htmlspecialchars($p['feedback'] ?? '') ?>">
                                            <button class="btn btn-sm btn-primary" type="submit">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada yang mengumpulkan.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Belum Kumpul -->
            <div class="card">
                <div class="card-header"><strong>Belum Mengumpulkan (<?= count($belum_kumpul) ?>)</strong></div>
                <div class="card-body">
                    <?php if (count($belum_kumpul)): ?>
                        <ul class="mb-0">
                            <?php foreach ($belum_kumpul as $b): ?>
                                <li><?= htmlspecialchars($b['nama']) ?> (<?= $b['nim'] ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="text-success">Semua mahasiswa sudah mengumpulkan!</div>
                    <?php endif; ?>
                </div>
            </div>

        <?php else: ?>
            <div class="card">
                <div class="card-body text-center text-muted py-5">
                    Pilih tugas di sebelah kiri untuk melihat daftar pengumpulan dan memberikan nilai.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>