<?php
// ============================================================
// File: mahasiswa/jadwal.php
// Deskripsi: Halaman jadwal perkuliahan untuk Mahasiswa (View-Only)
// ============================================================

session_start();
require_once '../includes/config.php';

/** @var mysqli $koneksi */
cekLogin();
cekMahasiswa();

$judul_halaman = "Jadwal Kuliah";

$mhs_info = getMahasiswaId();
if (!$mhs_info) {
    die("<div class='container mt-5'><div class='alert alert-danger'>ID Mahasiswa Anda tidak ditemukan dalam sistem. Hubungi Admin.</div></div>");
}

$prodi = $mhs_info['prodi'];

// Ambil jadwal perkuliahan berdasarkan prodi mahasiswa
$query = "SELECT j.*, d.nama as nama_dosen 
          FROM jadwal j 
          LEFT JOIN dosen d ON j.dosen_id = d.id 
          WHERE j.prodi = '$prodi' 
          ORDER BY FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), j.jam_mulai ASC";
$result = mysqli_query($koneksi, $query);

require_once '../includes/header_mahasiswa.php';
?>

<div class="page-header d-flex justify-content-between align-items-center mb-4 animate-in">
    <div>
        <h1 class="page-title"><i class="bi bi-calendar3 text-warning me-2"></i>Jadwal Kuliah</h1>
        <p class="text-muted mb-0">Daftar seluruh jadwal perkuliahan untuk Program Studi <strong><?= htmlspecialchars($prodi) ?></strong>.</p>
    </div>
</div>

<div class="card border-0 shadow-sm animate-in" style="animation-delay: 0.1s;">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4 py-3" style="width: 50px;">No</th>
                        <th class="py-3">Mata Kuliah</th>
                        <th class="py-3">Dosen Pengampu</th>
                        <th class="py-3">Hari</th>
                        <th class="py-3">Waktu</th>
                        <th class="py-3 pe-4" style="width: 150px;">Ruangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            ?>
                            <tr>
                                <td class="ps-4 fw-medium text-secondary"><?= $no++ ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($row['mata_kuliah']) ?></div>
                                    <small class="text-muted">ID Jadwal: #<?= $row['id'] ?></small>
                                </td>
                                <td>
                                    <div class="fw-medium text-secondary">
                                        <i class="bi bi-person me-1"></i><?= htmlspecialchars($row['nama_dosen'] ?? 'Belum ditentukan') ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-amber-light text-amber fw-semibold py-2 px-3">
                                        <i class="bi bi-calendar-check me-1"></i><?= htmlspecialchars($row['hari']) ?>
                                    </span>
                                </td>
                                <td class="fw-medium text-dark">
                                    <i class="bi bi-clock text-muted me-1"></i>
                                    <?= date('H:i', strtotime($row['jam_mulai'])) ?> - <?= date('H:i', strtotime($row['jam_selesai'])) ?>
                                </td>
                                <td class="pe-4">
                                    <span class="badge bg-light text-dark border px-2.5 py-1.5">
                                        <i class="bi bi-door-closed text-muted me-1"></i><?= htmlspecialchars($row['ruangan']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x fs-1 d-block mb-3 opacity-30"></i>
                                <span class="fw-medium">Belum ada jadwal perkuliahan terdaftar untuk Program Studi Anda.</span>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
