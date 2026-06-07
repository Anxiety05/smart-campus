<?php
// ============================================================
// File: admin/pembayaran.php
// Deskripsi: Kelola data pembayaran / tagihan mahasiswa
// ============================================================

session_start();
require_once '../includes/config.php';
/** @var mysqli $koneksi */
cekLogin();
cekAdmin();

$judul_halaman = "Pembayaran";
$pesan = '';
$tipe_pesan = '';

// TAMBAH TAGIHAN
if (isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $mhs_id  = (int)$_POST['mahasiswa_id'];
    $jenis   = bersihkan($_POST['jenis_pembayaran']);
    $jumlah  = (float)str_replace(['.', ','], ['', '.'], $_POST['jumlah']);
    $tgl_tgh = bersihkan($_POST['tanggal_tagihan']);
    $ket     = bersihkan($_POST['keterangan']);

    $sql = "INSERT INTO pembayaran (mahasiswa_id, jenis_pembayaran, jumlah, status, tanggal_tagihan, keterangan)
            VALUES ($mhs_id, '$jenis', $jumlah, 'belum_lunas', '$tgl_tgh', '$ket')";
    if (mysqli_query($koneksi, $sql)) {
        $pesan = "Tagihan berhasil ditambahkan!";
        $tipe_pesan = 'success';
    }
}

// UBAH STATUS JADI LUNAS
if (isset($_GET['lunas'])) {
    $id = (int)$_GET['lunas'];
    mysqli_query($koneksi, "UPDATE pembayaran SET status='lunas', tanggal_bayar=CURDATE() WHERE id=$id");
    $pesan = "Status pembayaran berhasil diubah menjadi LUNAS!";
    $tipe_pesan = 'success';
}

// HAPUS
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM pembayaran WHERE id=$id");
    $pesan = "Data pembayaran dihapus!";
    $tipe_pesan = 'success';
}

// Filter status
$filter = isset($_GET['status']) ? bersihkan($_GET['status']) : '';
$where  = $filter ? "WHERE p.status='$filter'" : '';

// Data pembayaran
$data_bayar = mysqli_query($koneksi, "
    SELECT p.*, m.nama as nama_mhs, m.nim
    FROM pembayaran p
    JOIN mahasiswa m ON p.mahasiswa_id = m.id
    $where
    ORDER BY p.created_at DESC
");

// Statistik
$total_lunas    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as t FROM pembayaran WHERE status='lunas'"))['t'] ?? 0;
$total_belum    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as t FROM pembayaran WHERE status='belum_lunas'"))['t'] ?? 0;
$jumlah_belum   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM pembayaran WHERE status='belum_lunas'"))['t'];

// Dropdown mahasiswa
$list_mhs = mysqli_query($koneksi, "SELECT id, nim, nama FROM mahasiswa ORDER BY nama");

require_once '../includes/header_admin.php';
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h4><i class="bi bi-credit-card-fill me-2 text-primary"></i>Pembayaran</h4>
        <p>Kelola tagihan dan status pembayaran mahasiswa.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i> Tambah Tagihan
    </button>
</div>

<?php if ($pesan): ?>
<div class="alert alert-<?= $tipe_pesan ?> alert-dismissible alert-auto-close fade show">
    <i class="bi bi-check-circle-fill me-2"></i><?= $pesan ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistik Pembayaran -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3 d-flex flex-row align-items-center gap-3" style="border-left:4px solid #10b981;">
            <div style="width:44px;height:44px;background:#d1fae5;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:#059669;">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <div>
                <div style="font-size:15px;font-weight:800;color:#0f172a;"><?= formatRupiah($total_lunas) ?></div>
                <div style="font-size:12px;color:#64748b;">Total Pembayaran Lunas</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 d-flex flex-row align-items-center gap-3" style="border-left:4px solid #ef4444;">
            <div style="width:44px;height:44px;background:#fee2e2;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:#dc2626;">
                <i class="bi bi-exclamation-circle-fill"></i>
            </div>
            <div>
                <div style="font-size:15px;font-weight:800;color:#0f172a;"><?= formatRupiah($total_belum) ?></div>
                <div style="font-size:12px;color:#64748b;">Total Tagihan Belum Lunas</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 d-flex flex-row align-items-center gap-3" style="border-left:4px solid #f59e0b;">
            <div style="width:44px;height:44px;background:#fef3c7;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:#d97706;">
                <i class="bi bi-people-fill"></i>
            </div>
            <div>
                <div style="font-size:24px;font-weight:800;color:#0f172a;"><?= $jumlah_belum ?></div>
                <div style="font-size:12px;color:#64748b;">Tagihan Belum Lunas</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter + Tabel -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-table me-1"></i> Data Pembayaran</span>
        <div class="d-flex gap-2">
            <a href="pembayaran.php" class="btn btn-sm <?= !$filter ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua</a>
            <a href="?status=belum_lunas" class="btn btn-sm <?= $filter === 'belum_lunas' ? 'btn-danger' : 'btn-outline-danger' ?>">Belum Lunas</a>
            <a href="?status=lunas" class="btn btn-sm <?= $filter === 'lunas' ? 'btn-success' : 'btn-outline-success' ?>">Lunas</a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Mahasiswa</th>
                        <th>Jenis Pembayaran</th>
                        <th>Jumlah</th>
                        <th>Tgl. Tagihan</th>
                        <th>Tgl. Bayar</th>
                        <th>Status</th>
                        <th width="140">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $ada = false;
                    while ($b = mysqli_fetch_assoc($data_bayar)): 
                        $ada = true;
                    ?>
                    <tr>
                        <td class="ps-3">
                            <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($b['nama_mhs']) ?></div>
                            <div style="font-size:12px;color:#94a3b8;"><?= $b['nim'] ?></div>
                        </td>
                        <td style="font-size:13px;"><?= htmlspecialchars($b['jenis_pembayaran']) ?></td>
                        <td style="font-weight:700;color:#0f172a;"><?= formatRupiah($b['jumlah']) ?></td>
                        <td style="font-size:13px;"><?= date('d M Y', strtotime($b['tanggal_tagihan'])) ?></td>
                        <td style="font-size:13px;color:#64748b;">
                            <?= $b['tanggal_bayar'] ? date('d M Y', strtotime($b['tanggal_bayar'])) : '-' ?>
                        </td>
                        <td>
                            <?php if ($b['status'] === 'lunas'): ?>
                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Lunas</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><i class="bi bi-clock me-1"></i>Belum Lunas</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($b['status'] === 'belum_lunas'): ?>
                            <a href="?lunas=<?= $b['id'] ?>&status=<?= $filter ?>" class="btn btn-sm btn-success me-1"
                               onclick="return confirm('Tandai tagihan ini sudah LUNAS?')">
                                <i class="bi bi-check2 me-1"></i>Lunas
                            </a>
                            <?php endif; ?>
                            <a href="?hapus=<?= $b['id'] ?>&status=<?= $filter ?>" class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Hapus data ini?')">
                                <i class="bi bi-trash-fill"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if (!$ada): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-credit-card" style="font-size:36px;display:block;margin-bottom:8px;"></i>
                        Tidak ada data pembayaran
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Tagihan -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="bi bi-plus-circle text-primary me-2"></i>Tambah Tagihan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mahasiswa <span class="text-danger">*</span></label>
                        <select name="mahasiswa_id" class="form-select" required>
                            <option value="">-- Pilih Mahasiswa --</option>
                            <?php while ($m = mysqli_fetch_assoc($list_mhs)): ?>
                            <option value="<?= $m['id'] ?>"><?= $m['nim'] ?> - <?= htmlspecialchars($m['nama']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jenis Pembayaran <span class="text-danger">*</span></label>
                        <select name="jenis_pembayaran" class="form-select" required>
                            <option value="UKT Semester 1">UKT Semester 1</option>
                            <option value="UKT Semester 2">UKT Semester 2</option>
                            <option value="UKT Semester 3">UKT Semester 3</option>
                            <option value="UKT Semester 4">UKT Semester 4</option>
                            <option value="UKT Semester 5" selected>UKT Semester 5</option>
                            <option value="UKT Semester 6">UKT Semester 6</option>
                            <option value="UKT Semester 7">UKT Semester 7</option>
                            <option value="UKT Semester 8">UKT Semester 8</option>
                            <option value="Biaya Praktikum">Biaya Praktikum</option>
                            <option value="Biaya Wisuda">Biaya Wisuda</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jumlah (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah" class="form-control" placeholder="Contoh: 4500000" required min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal Tagihan</label>
                        <input type="date" name="tanggal_tagihan" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keterangan</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Opsional">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save-fill me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>