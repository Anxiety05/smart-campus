<?php
// ============================================================
// File: admin/parkir.php
// Deskripsi: Sistem Parkir - input masuk, keluar, riwayat
// ============================================================

session_start();
require_once '../includes/config.php';
/** @var mysqli $koneksi */
cekLogin();
cekAdmin();

$judul_halaman = "Parkir QR";
$pesan = '';
$tipe_pesan = '';

// INPUT KENDARAAN MASUK
if (isset($_POST['aksi']) && $_POST['aksi'] === 'masuk') {
    $plat    = strtoupper(bersihkan($_POST['plat_nomor']));
    $nama    = bersihkan($_POST['nama_pemilik']);
    $jenis   = bersihkan($_POST['jenis_kendaraan']);

    // Cek apakah plat ini sudah masuk dan belum keluar
    $cek = mysqli_query($koneksi, "SELECT id FROM parkir WHERE plat_nomor='$plat' AND status='masuk'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan = "Kendaraan $plat masih terparkir di dalam! Belum melakukan keluar.";
        $tipe_pesan = 'warning';
    } else {
        $sql = "INSERT INTO parkir (plat_nomor, nama_pemilik, jenis_kendaraan, jam_masuk, status)
                VALUES ('$plat', '$nama', '$jenis', NOW(), 'masuk')";
        if (mysqli_query($koneksi, $sql)) {
            $pesan = "Kendaraan $plat ($jenis) berhasil masuk parkir!";
            $tipe_pesan = 'success';
        }
    }
}

// PROSES KENDARAAN KELUAR
if (isset($_GET['keluar'])) {
    $id = (int)$_GET['keluar'];
    $sql = "UPDATE parkir SET jam_keluar=NOW(), status='keluar' WHERE id=$id";
    if (mysqli_query($koneksi, $sql)) {
        $row = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM parkir WHERE id=$id"));
        $pesan = "Kendaraan {$row['plat_nomor']} berhasil keluar parkir!";
        $tipe_pesan = 'success';
    }
}

// HAPUS
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM parkir WHERE id=$id");
    $pesan = "Data parkir dihapus!";
    $tipe_pesan = 'success';
}

// Data kendaraan yang SEDANG PARKIR
$parkir_aktif = mysqli_query($koneksi, "SELECT * FROM parkir WHERE status='masuk' ORDER BY jam_masuk DESC");
$total_aktif  = mysqli_num_rows($parkir_aktif);

// Riwayat semua parkir hari ini
$riwayat = mysqli_query($koneksi, "
    SELECT * FROM parkir 
    WHERE DATE(jam_masuk) = CURDATE()
    ORDER BY jam_masuk DESC
");

// Statistik
$total_motor = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM parkir WHERE status='masuk' AND jenis_kendaraan='motor'"))['t'];
$total_mobil = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM parkir WHERE status='masuk' AND jenis_kendaraan='mobil'"))['t'];

require_once '../includes/header_admin.php';
?>
<div class="alert alert-info py-2">Parkir QR aktif. Total token QR mahasiswa: <strong><?= $qr_active ?? 0 ?></strong>. Gunakan menu Kendaraan & Gate untuk pengelolaan lebih lanjut.</div>


<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h4><i class="bi bi-p-square-fill me-2 text-primary"></i>Sistem Parkir</h4>
        <p>Kelola kendaraan masuk dan keluar area kampus.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalMasuk">
        <i class="bi bi-plus-lg me-1"></i> Kendaraan Masuk
    </button>
</div>

<?php if ($pesan): ?>
<div class="alert alert-<?= $tipe_pesan ?> alert-dismissible alert-auto-close fade show">
    <i class="bi bi-info-circle-fill me-2"></i><?= $pesan ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistik Parkir -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3 d-flex flex-row align-items-center gap-3" style="border-left:4px solid #1a56db;">
            <div style="width:44px;height:44px;background:#e8f0fe;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;color:#1a56db;">
                <i class="bi bi-p-circle-fill"></i>
            </div>
            <div>
                <div style="font-size:28px;font-weight:800;color:#0f172a;"><?= $total_aktif ?></div>
                <div style="font-size:12px;color:#64748b;">Total Kendaraan Parkir</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 d-flex flex-row align-items-center gap-3" style="border-left:4px solid #10b981;">
            <div style="width:44px;height:44px;background:#d1fae5;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;color:#059669;">
                <i class="bi bi-bicycle"></i>
            </div>
            <div>
                <div style="font-size:28px;font-weight:800;color:#0f172a;"><?= $total_motor ?></div>
                <div style="font-size:12px;color:#64748b;">Motor</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 d-flex flex-row align-items-center gap-3" style="border-left:4px solid #7c3aed;">
            <div style="width:44px;height:44px;background:#ede9fe;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;color:#7c3aed;">
                <i class="bi bi-car-front-fill"></i>
            </div>
            <div>
                <div style="font-size:28px;font-weight:800;color:#0f172a;"><?= $total_mobil ?></div>
                <div style="font-size:12px;color:#64748b;">Mobil</div>
            </div>
        </div>
    </div>
</div>

<!-- Kendaraan Sedang Parkir -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-broadcast me-1 text-success"></i> Kendaraan Sedang Parkir
        <span class="badge bg-success ms-1"><?= $total_aktif ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Plat Nomor</th>
                        <th>Nama Pemilik</th>
                        <th>Jenis</th>
                        <th>Jam Masuk</th>
                        <th>Durasi</th>
                        <th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $ada = false;
                    mysqli_data_seek($parkir_aktif, 0);
                    while ($p = mysqli_fetch_assoc($parkir_aktif)): 
                        $ada = true;
                        $durasi_menit = round((time() - strtotime($p['jam_masuk'])) / 60);
                        $durasi_text  = $durasi_menit >= 60 
                            ? floor($durasi_menit/60) . ' jam ' . ($durasi_menit%60) . ' mnt'
                            : $durasi_menit . ' menit';
                    ?>
                    <tr>
                        <td class="ps-3">
                            <span style="background:#0f172a;color:#38bdf8;padding:4px 12px;border-radius:6px;font-weight:700;font-size:14px;letter-spacing:1px;">
                                <?= htmlspecialchars($p['plat_nomor']) ?>
                            </span>
                        </td>
                        <td style="font-weight:600;font-size:13px;"><?= htmlspecialchars($p['nama_pemilik']) ?></td>
                        <td>
                            <span class="badge <?= $p['jenis_kendaraan'] === 'mobil' ? 'bg-purple text-white' : 'bg-success' ?>">
                                <i class="bi bi-<?= $p['jenis_kendaraan'] === 'mobil' ? 'car-front-fill' : 'bicycle' ?> me-1"></i>
                                <?= ucfirst($p['jenis_kendaraan']) ?>
                            </span>
                        </td>
                        <td style="font-size:13px;"><?= date('H:i', strtotime($p['jam_masuk'])) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= $durasi_text ?></span></td>
                        <td>
                            <a href="?keluar=<?= $p['id'] ?>" class="btn btn-sm btn-success me-1"
                               onclick="return confirm('Tandai kendaraan <?= addslashes($p['plat_nomor']) ?> sudah keluar?')">
                                <i class="bi bi-box-arrow-right me-1"></i>Keluar
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if (!$ada): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">
                        <i class="bi bi-p-square" style="font-size:32px;display:block;margin-bottom:8px;"></i>
                        Tidak ada kendaraan yang sedang parkir
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Riwayat Hari Ini -->
<div class="card">
    <div class="card-header"><i class="bi bi-clock-history me-1"></i> Riwayat Parkir Hari Ini</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Plat Nomor</th>
                        <th>Pemilik</th>
                        <th>Jenis</th>
                        <th>Masuk</th>
                        <th>Keluar</th>
                        <th>Status</th>
                        <th width="80">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = mysqli_fetch_assoc($riwayat)): ?>
                    <tr>
                        <td class="ps-3">
                            <span style="background:#f1f5f9;color:#0f172a;padding:2px 10px;border-radius:4px;font-weight:700;font-size:13px;">
                                <?= htmlspecialchars($r['plat_nomor']) ?>
                            </span>
                        </td>
                        <td style="font-size:13px;"><?= htmlspecialchars($r['nama_pemilik']) ?></td>
                        <td style="font-size:12px;"><?= ucfirst($r['jenis_kendaraan']) ?></td>
                        <td style="font-size:13px;"><?= date('H:i', strtotime($r['jam_masuk'])) ?></td>
                        <td style="font-size:13px;"><?= $r['jam_keluar'] ? date('H:i', strtotime($r['jam_keluar'])) : '-' ?></td>
                        <td>
                            <span class="badge bg-<?= $r['status'] === 'masuk' ? 'success' : 'secondary' ?>">
                                <?= $r['status'] === 'masuk' ? 'Parkir' : 'Sudah Keluar' ?>
                            </span>
                        </td>
                        <td>
                            <a href="?hapus=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Hapus data ini?')">
                                <i class="bi bi-trash-fill"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Input Masuk -->
<div class="modal fade" id="modalMasuk" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="masuk">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="bi bi-box-arrow-in-right text-primary me-2"></i>Kendaraan Masuk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Plat Nomor <span class="text-danger">*</span></label>
                        <input type="text" name="plat_nomor" class="form-control" placeholder="Contoh: B 1234 AB" 
                               style="text-transform:uppercase; font-size:18px; font-weight:700; letter-spacing:2px;" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Pemilik</label>
                        <input type="text" name="nama_pemilik" class="form-control" placeholder="Nama pemilik kendaraan">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jenis Kendaraan</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="jenis_kendaraan" value="motor" id="motor" checked>
                                <label class="form-check-label fw-semibold" for="motor">
                                    <i class="bi bi-bicycle me-1"></i>Motor
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="jenis_kendaraan" value="mobil" id="mobil">
                                <label class="form-check-label fw-semibold" for="mobil">
                                    <i class="bi bi-car-front-fill me-1"></i>Mobil
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save-fill me-1"></i>Catat Masuk</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .bg-purple { background-color: #7c3aed !important; }
</style>

<?php require_once '../includes/footer.php'; ?>