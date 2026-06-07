<?php
// ============================================================
// File: dosen/jadwal.php
// Deskripsi: Halaman jadwal mengajar dosen (View-Only)
// ============================================================

session_start();
require_once '../includes/config.php';

/** @var mysqli $koneksi */
cekLogin();
cekDosen();

$judul_halaman = "Jadwal Saya";

$dosen_id = getDosenId();
if (!$dosen_id) {
    die("<div class='container mt-5'><div class='alert alert-danger'>ID Dosen Anda tidak ditemukan dalam sistem. Hubungi Admin.</div></div>");
}

// Ambil jadwal terurut berdasarkan hari
$query = "SELECT * FROM jadwal 
          WHERE dosen_id = $dosen_id 
          ORDER BY FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), jam_mulai ASC";
$result = mysqli_query($koneksi, $query);

require_once '../includes/header_dosen.php';
?>

<div class="page-header d-flex justify-content-between align-items-center mb-4 animate-in">
    <div>
        <h1 class="page-title"><i class="bi bi-calendar3 text-emerald me-2"></i>Jadwal Saya</h1>
        <p class="text-muted mb-0">Daftar seluruh jadwal mengajar Anda di semester ini.</p>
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
                        <th class="py-3">Hari</th>
                        <th class="py-3">Waktu</th>
                        <th class="py-3">Ruangan</th>
                        <th class="py-3">Program Studi</th>
                        <th class="py-3 pe-4 text-end" style="width: 150px;">Aksi</th>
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
                                    <span class="badge bg-emerald-light text-emerald fw-semibold py-2 px-3">
                                        <i class="bi bi-calendar-check me-1"></i><?= htmlspecialchars($row['hari']) ?>
                                    </span>
                                </td>
                                <td class="fw-medium text-dark">
                                    <i class="bi bi-clock text-muted me-1"></i>
                                    <?= date('H:i', strtotime($row['jam_mulai'])) ?> - <?= date('H:i', strtotime($row['jam_selesai'])) ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border px-2 py-1.5">
                                        <i class="bi bi-door-closed text-muted me-1"></i><?= htmlspecialchars($row['ruangan']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary py-1.5 px-2.5"><?= htmlspecialchars($row['prodi']) ?></span>
                                </td>
                                <td class="pe-4 text-end">
                                    <a href="absensi.php?jadwal_id=<?= $row['id'] ?>" class="btn btn-sm btn-emerald text-white">
                                        <i class="bi bi-clipboard-check me-1"></i>Kelola Absensi
                                    </a>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x fs-1 d-block mb-3 opacity-30"></i>
                                <span class="fw-medium">Anda belum memiliki jadwal mengajar terdaftar.</span>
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
