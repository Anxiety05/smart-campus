<?php
// ============================================================
// File: admin/pengumuman.php
// Deskripsi: CRUD Pengumuman
// ============================================================

session_start();
require_once '../includes/config.php';
/** @var mysqli $koneksi */
cekLogin();
cekAdmin();

$judul_halaman = "Pengumuman";
$pesan = '';
$tipe_pesan = '';

// TAMBAH
if (isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $judul    = bersihkan($_POST['judul']);
    $isi      = bersihkan($_POST['isi']);
    $kategori = bersihkan($_POST['kategori']);
    $tanggal  = bersihkan($_POST['tanggal']);

    $sql = "INSERT INTO pengumuman (judul, isi, kategori, tanggal) VALUES ('$judul', '$isi', '$kategori', '$tanggal')";
    if (mysqli_query($koneksi, $sql)) {
        $pesan = "Pengumuman berhasil dipublikasikan!";
        $tipe_pesan = 'success';
    }
}

// EDIT
if (isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id       = (int)$_POST['id'];
    $judul    = bersihkan($_POST['judul']);
    $isi      = bersihkan($_POST['isi']);
    $kategori = bersihkan($_POST['kategori']);
    $tanggal  = bersihkan($_POST['tanggal']);

    $sql = "UPDATE pengumuman SET judul='$judul', isi='$isi', kategori='$kategori', tanggal='$tanggal' WHERE id=$id";
    if (mysqli_query($koneksi, $sql)) {
        $pesan = "Pengumuman berhasil diperbarui!";
        $tipe_pesan = 'success';
    }
}

// HAPUS
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM pengumuman WHERE id=$id");
    $pesan = "Pengumuman dihapus!";
    $tipe_pesan = 'success';
}

$data_peng = mysqli_query($koneksi, "SELECT * FROM pengumuman ORDER BY tanggal DESC, id DESC");
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengumuman WHERE id=" . (int)$_GET['edit']));
}

$list_kategori = ['akademik' => 'Akademik', 'keuangan' => 'Keuangan', 'kegiatan' => 'Kegiatan', 'umum' => 'Umum'];
$kat_color     = ['akademik' => 'primary', 'keuangan' => 'success', 'kegiatan' => 'warning', 'umum' => 'secondary'];

require_once '../includes/header_admin.php';
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h4><i class="bi bi-megaphone-fill me-2 text-primary"></i>Pengumuman</h4>
        <p>Buat dan kelola pengumuman yang akan tampil ke seluruh mahasiswa.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i> Buat Pengumuman
    </button>
</div>

<?php if ($pesan): ?>
<div class="alert alert-<?= $tipe_pesan ?> alert-dismissible alert-auto-close fade show">
    <i class="bi bi-check-circle-fill me-2"></i><?= $pesan ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Daftar Pengumuman dalam bentuk card -->
<div class="row g-3">
    <?php 
    $ada = false;
    while ($p = mysqli_fetch_assoc($data_peng)): 
        $ada = true;
        $bc = $kat_color[$p['kategori']] ?? 'secondary';
    ?>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="badge bg-<?= $bc ?>"><?= $list_kategori[$p['kategori']] ?? $p['kategori'] ?></span>
                    <small class="text-muted"><?= date('d M Y', strtotime($p['tanggal'])) ?></small>
                </div>
                <h6 style="font-weight:700; color:#0f172a; margin-bottom:8px;">
                    <?= htmlspecialchars($p['judul']) ?>
                </h6>
                <p style="font-size:13px; color:#64748b; line-height:1.6; margin-bottom:16px;">
                    <?= htmlspecialchars(substr($p['isi'], 0, 150)) ?><?= strlen($p['isi']) > 150 ? '...' : '' ?>
                </p>
                <div class="d-flex gap-2">
                    <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline-warning">
                        <i class="bi bi-pencil-fill me-1"></i>Edit
                    </a>
                    <a href="?hapus=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger"
                       onclick="return confirm('Hapus pengumuman ini?')">
                        <i class="bi bi-trash-fill me-1"></i>Hapus
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
    <?php if (!$ada): ?>
    <div class="col-12">
        <div class="card">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-megaphone" style="font-size:48px;display:block;margin-bottom:12px;opacity:0.3;"></i>
                <p class="mb-0">Belum ada pengumuman. Klik tombol "Buat Pengumuman" untuk memulai.</p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="bi bi-megaphone-fill text-primary me-2"></i>Buat Pengumuman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul Pengumuman <span class="text-danger">*</span></label>
                        <input type="text" name="judul" class="form-control" placeholder="Judul pengumuman" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kategori</label>
                            <select name="kategori" class="form-select">
                                <?php foreach ($list_kategori as $k => $v): ?>
                                <option value="<?= $k ?>"><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Isi Pengumuman <span class="text-danger">*</span></label>
                        <textarea name="isi" class="form-control" rows="5" placeholder="Tulis isi pengumuman di sini..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send-fill me-1"></i>Publikasikan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<?php if ($edit_data): ?>
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Pengumuman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul</label>
                        <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($edit_data['judul']) ?>" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kategori</label>
                            <select name="kategori" class="form-select">
                                <?php foreach ($list_kategori as $k => $v): ?>
                                <option value="<?= $k ?>" <?= $edit_data['kategori'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= $edit_data['tanggal'] ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Isi Pengumuman</label>
                        <textarea name="isi" class="form-control" rows="5" required><?= htmlspecialchars($edit_data['isi']) ?></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <a href="pengumuman.php" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-warning text-white"><i class="bi bi-save-fill me-1"></i>Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    window.addEventListener('DOMContentLoaded', function() {
        new bootstrap.Modal(document.getElementById('modalEdit')).show();
    });
</script>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
