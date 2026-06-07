<?php
// ============================================================
// admin/absensi.php - Monitoring + Koreksi + QR support
// ============================================================
session_start();
require_once '../includes/config.php';

cekLogin();
cekAdmin();

$judul_halaman = "Absensi";
$pesan = $tipe = '';

// Koreksi / update absensi
if (isset($_POST['aksi']) && $_POST['aksi'] === 'koreksi') {
    $id = (int)$_POST['absensi_id'];
    $status = bersihkan($_POST['status']);
    $ket = bersihkan($_POST['keterangan']);
    mysqli_query($koneksi, "UPDATE absensi SET status='$status', keterangan='$ket' WHERE id=$id");
    $pesan = "Absensi diperbarui (koreksi admin).";
    $tipe = 'success';
}

// Hapus
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM absensi WHERE id=$id");
    $pesan = "Data absensi dihapus.";
    $tipe = 'success';
}

// Filters
$where = "1=1";
if (!empty($_GET['tgl'])) $where .= " AND a.tanggal = '" . bersihkan($_GET['tgl']) . "'";
if (!empty($_GET['prodi'])) $where .= " AND m.prodi = '" . bersihkan($_GET['prodi']) . "'";
if (!empty($_GET['status'])) $where .= " AND a.status = '" . bersihkan($_GET['status']) . "'";
if (!empty($_GET['metode'])) $where .= " AND a.metode = '" . bersihkan($_GET['metode']) . "'";

$data = mysqli_query($koneksi, "
    SELECT a.*, m.nama as nama_mhs, m.nim, j.mata_kuliah, d.nama as nama_dosen, s.status as sesi_status
    FROM absensi a
    JOIN mahasiswa m ON a.mahasiswa_id = m.id
    LEFT JOIN jadwal j ON a.jadwal_id = j.id
    LEFT JOIN dosen d ON j.dosen_id = d.id
    LEFT JOIN sesi_absensi s ON a.sesi_absensi_id = s.id
    WHERE $where
    ORDER BY a.tanggal DESC, a.created_at DESC
    LIMIT 150
");

// Stats
$stats = [
    'hadir' => mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) t FROM absensi WHERE status='hadir'"))['t'],
    'izin'  => mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) t FROM absensi WHERE status='izin'"))['t'],
    'alpa'  => mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) t FROM absensi WHERE status='alpa'"))['t'],
    'qr'    => mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) t FROM absensi WHERE metode='qr'"))['t'],
];

$list_mhs = mysqli_query($koneksi, "SELECT id, nim, nama FROM mahasiswa ORDER BY nama LIMIT 50");
$list_jadwal = mysqli_query($koneksi, "SELECT j.id, j.mata_kuliah, d.nama as dosen FROM jadwal j LEFT JOIN dosen d ON j.dosen_id=d.id ORDER BY j.hari");

require_once '../includes/header_admin.php';
?>

<div class="page-header d-flex justify-content-between">
    <div>
        <h4><i class="bi bi-check2-square"></i> Monitoring Absensi (QR + Manual)</h4>
        <p class="text-muted">Lihat, filter, dan koreksi data kehadiran. QR tercatat otomatis dari sesi dosen.</p>
    </div>
</div>

<?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div><?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col"><div class="card p-3 text-center"><div class="fs-4 fw-bold text-success"><?= $stats['hadir'] ?></div><div class="small">Hadir</div></div></div>
    <div class="col"><div class="card p-3 text-center"><div class="fs-4 fw-bold text-warning"><?= $stats['izin'] ?></div><div class="small">Izin</div></div></div>
    <div class="col"><div class="card p-3 text-center"><div class="fs-4 fw-bold text-danger"><?= $stats['alpa'] ?></div><div class="small">Alpa</div></div></div>
    <div class="col"><div class="card p-3 text-center"><div class="fs-4 fw-bold text-primary"><?= $stats['qr'] ?></div><div class="small">Via QR</div></div></div>
</div>

<form class="card mb-3 p-3">
    <div class="row g-2">
        <div class="col-md-2"><input type="date" name="tgl" value="<?= $_GET['tgl'] ?? '' ?>" class="form-control" placeholder="Tanggal"></div>
        <div class="col-md-2"><input type="text" name="prodi" value="<?= $_GET['prodi'] ?? '' ?>" class="form-control" placeholder="Prodi"></div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="hadir" <?= ($_GET['status'] ?? '')=='hadir'?'selected':'' ?>>Hadir</option>
                <option value="izin" <?= ($_GET['status'] ?? '')=='izin'?'selected':'' ?>>Izin</option>
                <option value="alpa" <?= ($_GET['status'] ?? '')=='alpa'?'selected':'' ?>>Alpa</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="metode" class="form-select">
                <option value="">Semua Metode</option>
                <option value="qr" <?= ($_GET['metode'] ?? '')=='qr'?'selected':'' ?>>QR</option>
                <option value="manual" <?= ($_GET['metode'] ?? '')=='manual'?'selected':'' ?>>Manual</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
        <div class="col-md-2"><a href="absensi.php" class="btn btn-outline-secondary w-100">Reset</a></div>
    </div>
</form>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr>
                    <th>Tgl</th><th>Mahasiswa</th><th>MK / Dosen</th><th>Status</th><th>Metode</th><th>Keterangan</th><th width="140">Koreksi</th>
                </tr></thead>
                <tbody>
                <?php while ($a = mysqli_fetch_assoc($data)): ?>
                    <tr>
                        <td><?= $a['tanggal'] ?></td>
                        <td><?= htmlspecialchars($a['nama_mhs']) ?><br><small class="text-muted"><?= $a['nim'] ?></small></td>
                        <td><?= htmlspecialchars($a['mata_kuliah'] ?? '-') ?><br><small><?= htmlspecialchars($a['nama_dosen'] ?? '') ?></small></td>
                        <td><span class="badge bg-<?= $a['status']==='hadir'?'success':($a['status']==='izin'?'warning':'danger') ?>"><?= $a['status'] ?></span></td>
                        <td><span class="badge bg-dark"><?= $a['metode'] ?? 'manual' ?></span></td>
                        <td class="small text-muted"><?= htmlspecialchars($a['keterangan'] ?? '-') ?></td>
                        <td>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="aksi" value="koreksi">
                                <input type="hidden" name="absensi_id" value="<?= $a['id'] ?>">
                                <select name="status" class="form-select form-select-sm">
                                    <option value="hadir" <?= $a['status']=='hadir'?'selected':'' ?>>Hadir</option>
                                    <option value="izin" <?= $a['status']=='izin'?'selected':'' ?>>Izin</option>
                                    <option value="alpa" <?= $a['status']=='alpa'?'selected':'' ?>>Alpa</option>
                                </select>
                                <input type="text" name="keterangan" value="<?= htmlspecialchars($a['keterangan'] ?? '') ?>" class="form-control form-control-sm" placeholder="ket">
                                <button class="btn btn-sm btn-primary">Simpan</button>
                            </form>
                            <a href="?hapus=<?= $a['id'] ?>" class="btn btn-sm btn-link text-danger" onclick="return confirm('Hapus?')">Hapus</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>