<?php
// ============================================================
// mahasiswa/parkir.php - QR Parkir + Riwayat + Simulasi
// ============================================================
session_start();
require_once '../includes/config.php';

cekLogin();
cekMahasiswa();

$judul_halaman = "Parkir QR";
$mhs = getMahasiswaId();
$mhs_id = (int)$mhs['id'];

$pesan = $tipe = '';

// Aksi: regenerate token
if (isset($_GET['regen'])) {
    $new = generateParkirToken();
    mysqli_query($koneksi, "UPDATE parkir_qr_tokens SET token='$new', created_at=NOW() WHERE mahasiswa_id=$mhs_id AND status='aktif' LIMIT 1");
    $pesan = "QR Token diperbarui.";
    $tipe = 'success';
}

// Aksi simulasi scan (masuk/keluar) dari tombol
if (isset($_GET['simulasi'])) {
    $token_row = getOrCreateParkirToken($mhs_id);
    $token = $token_row['token'] ?? '';
    if ($_GET['simulasi'] === 'masuk') {
        $res = prosesParkirMasukQR($token, 1);
    } else {
        $res = prosesParkirKeluarQR($token, 2);
    }
    $pesan = $res['message'];
    $tipe = $res['success'] ? 'success' : 'danger';
}

// Ambil token parkir
$parkir_token = getOrCreateParkirToken($mhs_id);

// Ambil kendaraan + status
$kendaraans = getKendaraanWithParkirStatus($mhs_id);

// Riwayat parkir
$riwayat = mysqli_query($koneksi, "
    SELECT p.*, k.plat_nomor, k.jenis_kendaraan, g1.nama_gate as gate_masuk, g2.nama_gate as gate_keluar
    FROM parkir p
    LEFT JOIN kendaraan k ON p.kendaraan_id = k.id
    LEFT JOIN gate_devices g1 ON p.gate_masuk_id = g1.id
    LEFT JOIN gate_devices g2 ON p.gate_keluar_id = g2.id
    WHERE p.mahasiswa_id = $mhs_id
    ORDER BY p.jam_masuk DESC LIMIT 15
");

// Status parkir aktif
$aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM parkir WHERE mahasiswa_id=$mhs_id AND status='masuk' ORDER BY jam_masuk DESC LIMIT 1"));

require_once '../includes/header_mahasiswa.php';
?>

<style>.qr-big { max-width: 260px; margin: 0 auto; }</style>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1 class="page-title"><i class="bi bi-p-square-fill"></i> Parkir QR</h1>
        <p class="text-muted mb-0">Tunjukkan QR ini ke scanner gerbang. Tanpa karcis / e-money.</p>
    </div>
    <a href="?regen=1" class="btn btn-outline-secondary btn-sm" onclick="return confirm('Perbarui QR token Anda? Token lama akan tidak berlaku.')"><i class="bi bi-arrow-clockwise"></i> Perbarui QR</a>
</div>

<?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div><?php endif; ?>

<div class="row g-4">
    <!-- QR Display -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header text-center"><strong>QR Parkir Anda</strong></div>
            <div class="card-body text-center">
                <?php if ($parkir_token): ?>
                    <div id="qr-parkir" class="qr-big"></div>
                    <div class="mt-3"><code class="small"><?= htmlspecialchars($parkir_token['token']) ?></code></div>
                    <div class="mt-2 text-muted small">Token ini digunakan untuk masuk & keluar parkir.</div>
                <?php else: ?>
                    <div class="text-muted">Token QR belum tersedia.</div>
                <?php endif; ?>

                <div class="mt-4">
                    <a href="?simulasi=masuk" class="btn btn-success btn-sm me-2"><i class="bi bi-box-arrow-in-right"></i> Simulasi Masuk</a>
                    <a href="?simulasi=keluar" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Simulasi Keluar</a>
                </div>
                <div class="small text-muted mt-2">Tombol simulasi untuk testing (seperti scan di gate).</div>
            </div>
        </div>
    </div>

    <!-- Status & Kendaraan -->
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><strong>Status Parkir Saat Ini</strong></div>
            <div class="card-body">
                <?php if ($aktif): ?>
                    <div class="alert alert-warning mb-2">Kendaraan Anda <strong>masih parkir</strong> sejak <?= date('d M H:i', strtotime($aktif['jam_masuk'])) ?>.</div>
                    <div>Plat: <strong><?= htmlspecialchars($aktif['plat_nomor']) ?></strong></div>
                <?php else: ?>
                    <div class="text-success">Tidak ada kendaraan yang sedang parkir atas nama Anda.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <strong>Kendaraan Terdaftar</strong>
                <small class="text-muted">Hubungi admin jika perlu tambah kendaraan</small>
            </div>
            <div class="card-body">
                <?php if (count($kendaraans) > 0): ?>
                    <div class="list-group">
                        <?php foreach ($kendaraans as $k): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?= htmlspecialchars($k['plat_nomor']) ?></strong> 
                                    <span class="badge bg-secondary"><?= $k['jenis_kendaraan'] ?></span>
                                </div>
                                <div>
                                    <?php if (!empty($k['parkir_status']) && $k['parkir_status']==='masuk'): ?>
                                        <span class="badge bg-danger">Sedang Parkir</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Siap</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted">Belum ada kendaraan terdaftar. Minta admin menambahkan di menu Kendaraan.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Riwayat -->
<div class="card mt-4">
    <div class="card-header"><strong>Riwayat Parkir</strong></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Masuk</th><th>Keluar</th><th>Plat / Jenis</th><th>Gate</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (mysqli_num_rows($riwayat) > 0): while ($r = mysqli_fetch_assoc($riwayat)): ?>
                    <tr>
                        <td><?= date('d M H:i', strtotime($r['jam_masuk'])) ?></td>
                        <td><?= $r['jam_keluar'] ? date('d M H:i', strtotime($r['jam_keluar'])) : '<span class="text-danger">—</span>' ?></td>
                        <td><?= htmlspecialchars($r['plat_nomor'] ?? $r['plat_nomor']) ?> <small class="text-muted">(<?= $r['jenis_kendaraan'] ?? '' ?>)</small></td>
                        <td class="small"><?= htmlspecialchars($r['gate_masuk'] ?? '-') ?> → <?= htmlspecialchars($r['gate_keluar'] ?? '-') ?></td>
                        <td><span class="badge bg-<?= $r['status']==='masuk'?'warning':'success' ?>"><?= ucfirst($r['status']) ?></span></td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat parkir.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
<?php if ($parkir_token && $parkir_token['token']): ?>
document.addEventListener('DOMContentLoaded', function() {
    new QRCode(document.getElementById('qr-parkir'), {
        text: '<?= $parkir_token['token'] ?>',
        width: 220, height: 220,
        colorDark: "#000000", colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
});
<?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>