<?php
// ============================================================
// File: mahasiswa/pembayaran.php
// Deskripsi: Rekapitulasi pembayaran UKT/Keuangan Mahasiswa (View-Only)
// ============================================================

session_start();
require_once '../includes/config.php';

/** @var mysqli $koneksi */
cekLogin();
cekMahasiswa();

$judul_halaman = "Pembayaran";

$mhs_info = getMahasiswaId();
if (!$mhs_info) {
    die("<div class='container mt-5'><div class='alert alert-danger'>ID Mahasiswa Anda tidak ditemukan dalam sistem. Hubungi Admin.</div></div>");
}

$mhs_id = (int)$mhs_info['id'];

// 1. Ambil data statistik pembayaran untuk widget di atas
// Total Tagihan (keseluruhan)
$query_total = "SELECT SUM(jumlah) as total FROM pembayaran WHERE mahasiswa_id = $mhs_id";
$total_tagihan = mysqli_fetch_assoc(mysqli_query($koneksi, $query_total))['total'] ?? 0;

// Sudah Lunas
$query_lunas = "SELECT SUM(jumlah) as total FROM pembayaran WHERE mahasiswa_id = $mhs_id AND status = 'lunas'";
$total_lunas = mysqli_fetch_assoc(mysqli_query($koneksi, $query_lunas))['total'] ?? 0;

// Belum Lunas
$query_belum = "SELECT SUM(jumlah) as total FROM pembayaran WHERE mahasiswa_id = $mhs_id AND status = 'belum_lunas'";
$total_belum = mysqli_fetch_assoc(mysqli_query($koneksi, $query_belum))['total'] ?? 0;

// 2. Ambil list pembayaran
$query = "SELECT * FROM pembayaran WHERE mahasiswa_id = $mhs_id ORDER BY tanggal_tagihan DESC";
$result = mysqli_query($koneksi, $query);

require_once '../includes/header_mahasiswa.php';
?>

<div class="page-header d-flex justify-content-between align-items-center mb-4 animate-in">
    <div>
        <h1 class="page-title"><i class="bi bi-credit-card-fill text-warning me-2"></i>Status Keuangan</h1>
        <p class="text-muted mb-0">Informasi tagihan UKT, praktikum, dan status pembayaran Anda.</p>
    </div>
</div>

<!-- Widgets Keuangan -->
<div class="row g-4 mb-4 animate-in" style="animation-delay: 0.1s;">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm px-4 py-3 border-start border-primary border-4">
            <h6 class="text-secondary small mb-1 fw-bold">Total Tagihan</h6>
            <div class="text-primary fs-4 fw-bold"><?= formatRupiah($total_tagihan) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm px-4 py-3 border-start border-success border-4">
            <h6 class="text-secondary small mb-1 fw-bold">Sudah Dibayar (Lunas)</h6>
            <div class="text-success fs-4 fw-bold"><?= formatRupiah($total_lunas) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm px-4 py-3 border-start border-danger border-4">
            <h6 class="text-secondary small mb-1 fw-bold">Sisa Tagihan (Belum Lunas)</h6>
            <div class="text-danger fs-4 fw-bold"><?= formatRupiah($total_belum) ?></div>
        </div>
    </div>
</div>

<!-- Tabel Log Pembayaran -->
<div class="card border-0 shadow-sm animate-in" style="animation-delay: 0.2s;">
    <div class="card-header bg-white py-3 border-bottom">
        <h5 class="card-title mb-0 text-dark fw-bold"><i class="bi bi-receipt text-muted me-1"></i>Riwayat Pembayaran & Tagihan</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4 py-3" style="width: 50px;">No</th>
                        <th class="py-3">Jenis Pembayaran</th>
                        <th class="py-3">Jumlah Tagihan</th>
                        <th class="py-3">Tanggal Tagihan</th>
                        <th class="py-3">Tanggal Bayar</th>
                        <th class="py-3 text-center" style="width: 150px;">Status</th>
                        <th class="py-3 pe-4">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            $status = htmlspecialchars($row['status']);
                            
                            // Badge status
                            $badge_class = 'bg-secondary';
                            switch ($status) {
                                case 'lunas':
                                    $badge_class = 'bg-success-light text-success';
                                    break;
                                case 'belum_lunas':
                                    $badge_class = 'bg-danger-light text-danger';
                                    break;
                            }
                            ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-secondary"><?= $no++ ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($row['jenis_pembayaran']) ?></div>
                                    <small class="text-muted">ID Transaksi: #<?= $row['id'] ?></small>
                                </td>
                                <td class="fw-bold text-dark"><?= formatRupiah($row['jumlah']) ?></td>
                                <td class="fw-medium text-secondary">
                                    <i class="bi bi-calendar-minus me-1 text-muted"></i>
                                    <?= date('d M Y', strtotime($row['tanggal_tagihan'])) ?>
                                </td>
                                <td class="fw-medium text-secondary">
                                    <?php if ($row['tanggal_bayar']): ?>
                                        <i class="bi bi-calendar-check me-1 text-success"></i>
                                        <?= date('d M Y', strtotime($row['tanggal_bayar'])) ?>
                                    <?php else: ?>
                                        <span class="text-danger small fw-semibold"><i class="bi bi-clock-history me-1"></i>Menunggu</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $badge_class ?> text-capitalize px-3 py-2 fw-semibold" style="min-width: 100px;">
                                        <?= str_replace('_', ' ', $status) ?>
                                    </span>
                                </td>
                                <td class="pe-4 text-muted small">
                                    <?= !empty($row['keterangan']) ? htmlspecialchars($row['keterangan']) : '-' ?>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-credit-card-2-back fs-1 d-block mb-3 opacity-30"></i>
                                <span class="fw-medium">Tidak ada catatan tagihan keuangan untuk Anda saat ini.</span>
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
