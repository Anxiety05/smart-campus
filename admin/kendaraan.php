<?php
// admin/kendaraan.php - Kelola kendaraan mahasiswa
session_start();
require_once '../includes/config.php';
cekLogin(); cekAdmin();
$judul_halaman = "Kendaraan";

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    if ($_POST['aksi'] === 'tambah') {
        $mhs = (int)$_POST['mahasiswa_id'];
        $plat = strtoupper(bersihkan($_POST['plat_nomor']));
        $jenis = bersihkan($_POST['jenis_kendaraan']);
        mysqli_query($koneksi, "INSERT INTO kendaraan (mahasiswa_id, plat_nomor, jenis_kendaraan) VALUES ($mhs, '$plat', '$jenis')");
        $pesan = "Kendaraan ditambahkan.";
    }
    if ($_POST['aksi'] === 'toggle') {
        $id = (int)$_POST['id'];
        mysqli_query($koneksi, "UPDATE kendaraan SET status = IF(status='aktif','nonaktif','aktif') WHERE id=$id");
        $pesan = "Status kendaraan diubah.";
    }
}

$kend = mysqli_query($koneksi, "
    SELECT k.*, m.nama, m.nim FROM kendaraan k 
    JOIN mahasiswa m ON k.mahasiswa_id = m.id 
    ORDER BY k.created_at DESC
");
$mhs_list = mysqli_query($koneksi, "SELECT id, nim, nama FROM mahasiswa ORDER BY nama");

require_once '../includes/header_admin.php';
?>
<div class="page-header d-flex justify-content-between">
    <h4><i class="bi bi-car-front-fill"></i> Data Kendaraan Mahasiswa</h4>
</div>

<?php if ($pesan): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>

<div class="card mb-3">
    <div class="card-body">
        <form method="POST" class="row g-2">
            <input type="hidden" name="aksi" value="tambah">
            <div class="col-md-4">
                <select name="mahasiswa_id" class="form-select" required>
                    <option value="">-- Pilih Mahasiswa --</option>
                    <?php while ($m = mysqli_fetch_assoc($mhs_list)): ?>
                        <option value="<?= $m['id'] ?>"><?= $m['nim'] ?> - <?= htmlspecialchars($m['nama']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3"><input name="plat_nomor" class="form-control" placeholder="Plat Nomor (B 1234 AB)" required></div>
            <div class="col-md-2">
                <select name="jenis_kendaraan" class="form-select"><option value="motor">Motor</option><option value="mobil">Mobil</option></select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Tambah</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Mahasiswa</th><th>Plat</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php while ($k = mysqli_fetch_assoc($kend)): ?>
                <tr>
                    <td><?= htmlspecialchars($k['nama']) ?> (<?= $k['nim'] ?>)</td>
                    <td><strong><?= htmlspecialchars($k['plat_nomor']) ?></strong></td>
                    <td><?= $k['jenis_kendaraan'] ?></td>
                    <td><span class="badge bg-<?= $k['status']==='aktif'?'success':'secondary' ?>"><?= $k['status'] ?></span></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="aksi" value="toggle">
                            <input type="hidden" name="id" value="<?= $k['id'] ?>">
                            <button class="btn btn-sm btn-outline-secondary">Toggle Aktif/Nonaktif</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>