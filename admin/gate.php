<?php
// admin/gate.php - Gate devices + manual buka + logs
session_start();
require_once '../includes/config.php';
cekLogin(); cekAdmin();
$judul_halaman = "Gate & Palang";

$pesan = '';
if (isset($_POST['aksi']) && $_POST['aksi'] === 'buka_manual') {
    $gate = (int)$_POST['gate_id'];
    logGate($gate, null, null, null, 'buka_manual', 'berhasil', 'Buka manual oleh admin');
    $pesan = "Perintah buka palang manual dicatat (simulasi).";
}

// Ambil devices & logs
$devices = mysqli_query($koneksi, "SELECT * FROM gate_devices ORDER BY tipe, id");
$logs = mysqli_query($koneksi, "
    SELECT g.*, m.nama as mhs, k.plat_nomor, gd.nama_gate 
    FROM gate_logs g 
    LEFT JOIN mahasiswa m ON g.mahasiswa_id = m.id
    LEFT JOIN kendaraan k ON g.kendaraan_id = k.id
    LEFT JOIN gate_devices gd ON g.gate_device_id = gd.id
    ORDER BY g.created_at DESC LIMIT 30
");

require_once '../includes/header_admin.php';
?>
<div class="page-header"><h4><i class="bi bi-door-open-fill"></i> Gate Devices & Log Palang</h4></div>

<?php if ($pesan): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>

<div class="row g-3">
    <?php while ($d = mysqli_fetch_assoc($devices)): ?>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <div class="fs-1 mb-2"><i class="bi bi-<?= $d['tipe']==='masuk' ? 'box-arrow-in-right' : 'box-arrow-right' ?>"></i></div>
                <div><strong><?= htmlspecialchars($d['nama_gate']) ?></strong></div>
                <div class="small text-muted"><?= $d['lokasi'] ?> • <?= $d['tipe'] ?></div>
                <div class="mt-2"><span class="badge bg-<?= $d['status']==='online'?'success':'secondary' ?>"><?= $d['status'] ?></span></div>
                <form method="POST" class="mt-3">
                    <input type="hidden" name="aksi" value="buka_manual">
                    <input type="hidden" name="gate_id" value="<?= $d['id'] ?>">
                    <button class="btn btn-sm btn-warning w-100">Buka Manual (Simulasi)</button>
                </form>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<div class="card mt-4">
    <div class="card-header"><strong>Gate Logs (Scan & Manual)</strong></div>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead><tr><th>Waktu</th><th>Gate</th><th>Mahasiswa</th><th>Plat</th><th>Aksi</th><th>Hasil</th><th>Ket</th></tr></thead>
            <tbody>
            <?php while ($l = mysqli_fetch_assoc($logs)): ?>
                <tr>
                    <td class="small"><?= $l['created_at'] ?></td>
                    <td><?= htmlspecialchars($l['nama_gate'] ?? $l['gate_device_id']) ?></td>
                    <td><?= htmlspecialchars($l['mhs'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($l['plat_nomor'] ?? '-') ?></td>
                    <td><?= $l['aksi'] ?></td>
                    <td><span class="badge bg-<?= $l['hasil']==='berhasil'?'success':'danger' ?>"><?= $l['hasil'] ?></span></td>
                    <td class="small text-muted"><?= htmlspecialchars($l['keterangan'] ?? '') ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>