<?php
// ============================================================
// File: admin/mahasiswa.php
// Deskripsi: CRUD Data Mahasiswa
// ============================================================

session_start();
require_once '../includes/config.php';
/** @var mysqli $koneksi */
cekLogin();
cekAdmin();

$judul_halaman = "Data Mahasiswa";
$pesan = '';
$tipe_pesan = '';

// ============================================================
// PROSES TAMBAH MAHASISWA
// ============================================================
if (isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $nim    = bersihkan($_POST['nim']);
    $nama   = bersihkan($_POST['nama']);
    $email  = bersihkan($_POST['email']);
    $prodi  = bersihkan($_POST['prodi']);
    $semester = (int)$_POST['semester'];

    // Cek apakah NIM sudah ada
    $cek = mysqli_query($koneksi, "SELECT id FROM mahasiswa WHERE nim = '$nim'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan = "NIM $nim sudah terdaftar!";
        $tipe_pesan = 'danger';
    } else {
        $sql = "INSERT INTO mahasiswa (nim, nama, email, prodi, semester) 
                VALUES ('$nim', '$nama', '$email', '$prodi', $semester)";
        if (mysqli_query($koneksi, $sql)) {
            $pesan = "Mahasiswa $nama berhasil ditambahkan!";
            $tipe_pesan = 'success';
        } else {
            $pesan = "Gagal menambah data: " . mysqli_error($koneksi);
            $tipe_pesan = 'danger';
        }
    }
}

// ============================================================
// PROSES EDIT MAHASISWA
// ============================================================
if (isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id       = (int)$_POST['id'];
    $nim      = bersihkan($_POST['nim']);
    $nama     = bersihkan($_POST['nama']);
    $email    = bersihkan($_POST['email']);
    $prodi    = bersihkan($_POST['prodi']);
    $semester = (int)$_POST['semester'];

    $sql = "UPDATE mahasiswa SET nim='$nim', nama='$nama', email='$email', prodi='$prodi', semester=$semester WHERE id=$id";
    if (mysqli_query($koneksi, $sql)) {
        $pesan = "Data mahasiswa berhasil diperbarui!";
        $tipe_pesan = 'success';
    } else {
        $pesan = "Gagal update: " . mysqli_error($koneksi);
        $tipe_pesan = 'danger';
    }
}

// ============================================================
// PROSES HAPUS MAHASISWA
// ============================================================
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    // Hapus absensi & pembayaran dulu (kalau ada foreign key)
    mysqli_query($koneksi, "DELETE FROM absensi WHERE mahasiswa_id = $id");
    mysqli_query($koneksi, "DELETE FROM pembayaran WHERE mahasiswa_id = $id");
    mysqli_query($koneksi, "DELETE FROM mahasiswa WHERE id = $id");
    $pesan = "Data mahasiswa berhasil dihapus!";
    $tipe_pesan = 'success';
}

// ============================================================
// Ambil semua data mahasiswa (dengan pencarian)
// ============================================================
$cari = isset($_GET['cari']) ? bersihkan($_GET['cari']) : '';
$where = '';
if ($cari !== '') {
    $where = "WHERE nim LIKE '%$cari%' OR nama LIKE '%$cari%' OR prodi LIKE '%$cari%'";
}

$data_mhs = mysqli_query($koneksi, "SELECT * FROM mahasiswa $where ORDER BY id DESC");
$total_data = mysqli_num_rows($data_mhs);

// Ambil data untuk form edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_result = mysqli_query($koneksi, "SELECT * FROM mahasiswa WHERE id = $edit_id");
    $edit_data = mysqli_fetch_assoc($edit_result);
}

$list_prodi = ['Teknik Informatika', 'Sistem Informasi', 'Manajemen Informatika', 'Komputerisasi Akuntansi'];

require_once '../includes/header_admin.php';
?>

<!-- Page Header -->
<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h4><i class="bi bi-people-fill me-2 text-primary"></i>Data Mahasiswa</h4>
        <p>Kelola data seluruh mahasiswa yang terdaftar di sistem.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i> Tambah Mahasiswa
    </button>
</div>

<!-- Alert pesan -->
<?php if ($pesan): ?>
<div class="alert alert-<?= $tipe_pesan ?> alert-dismissible alert-auto-close fade show" role="alert">
    <i class="bi bi-<?= $tipe_pesan === 'success' ? 'check-circle' : 'exclamation-triangle' ?>-fill me-2"></i>
    <?= $pesan ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Card Tabel -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-table me-1"></i> Daftar Mahasiswa 
            <span class="badge bg-primary ms-1"><?= $total_data ?></span>
        </span>
        <!-- Form Pencarian -->
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="cari" class="form-control form-control-sm" 
                   placeholder="Cari nama, NIM, prodi..." 
                   value="<?= htmlspecialchars($cari) ?>" style="width:220px;">
            <button class="btn btn-sm btn-outline-primary" type="submit">
                <i class="bi bi-search"></i>
            </button>
            <?php if ($cari): ?>
            <a href="mahasiswa.php" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-x"></i>
            </a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" width="50">No</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Email</th>
                        <th>Program Studi</th>
                        <th>Semester</th>
                        <th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while ($mhs = mysqli_fetch_assoc($data_mhs)): 
                    ?>
                    <tr>
                        <td class="ps-3 text-muted"><?= $no++ ?></td>
                        <td><code style="color:#1a56db; background:#e8f0fe; padding:2px 8px; border-radius:4px;"><?= $mhs['nim'] ?></code></td>
                        <td style="font-weight:600;"><?= htmlspecialchars($mhs['nama']) ?></td>
                        <td style="font-size:13px; color:#64748b;"><?= htmlspecialchars($mhs['email']) ?></td>
                        <td>
                            <span class="badge" style="background:#e8f0fe; color:#1a56db;">
                                <?= htmlspecialchars($mhs['prodi']) ?>
                            </span>
                        </td>
                        <td><span class="badge bg-light text-dark border">Sem. <?= $mhs['semester'] ?></span></td>
                        <td>
                            <a href="?edit=<?= $mhs['id'] ?>" class="btn btn-sm btn-outline-warning me-1" title="Edit">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <a href="?hapus=<?= $mhs['id'] ?>" class="btn btn-sm btn-outline-danger" title="Hapus"
                               onclick="return confirm('Yakin hapus data <?= addslashes($mhs['nama']) ?>? Semua data absensi dan pembayarannya juga akan terhapus!')">
                                <i class="bi bi-trash-fill"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($total_data === 0): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox" style="font-size:36px; display:block; margin-bottom:8px;"></i>
                            <?= $cari ? "Tidak ada hasil untuk \"$cari\"" : "Belum ada data mahasiswa" ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL TAMBAH MAHASISWA -->
<!-- ============================================================ -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-700">
                        <i class="bi bi-person-plus-fill text-primary me-2"></i>Tambah Mahasiswa
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">NIM <span class="text-danger">*</span></label>
                        <input type="text" name="nim" class="form-control" placeholder="Contoh: 2021001" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" placeholder="Nama lengkap mahasiswa" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email@student.ac.id">
                    </div>
                    <div class="row g-2">
                        <div class="col-8">
                            <label class="form-label fw-semibold">Program Studi <span class="text-danger">*</span></label>
                            <select name="prodi" class="form-select" required>
                                <option value="">-- Pilih Prodi --</option>
                                <?php foreach ($list_prodi as $p): ?>
                                <option value="<?= $p ?>"><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label fw-semibold">Semester</label>
                            <select name="semester" class="form-select">
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?= $i ?>"><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save-fill me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL EDIT MAHASISWA (tampil kalau ada ?edit=id) -->
<!-- ============================================================ -->
<?php if ($edit_data): ?>
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-700">
                        <i class="bi bi-pencil-square text-warning me-2"></i>Edit Mahasiswa
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">NIM</label>
                        <input type="text" name="nim" class="form-control" value="<?= htmlspecialchars($edit_data['nim']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($edit_data['nama']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($edit_data['email']) ?>">
                    </div>
                    <div class="row g-2">
                        <div class="col-8">
                            <label class="form-label fw-semibold">Program Studi</label>
                            <select name="prodi" class="form-select">
                                <?php foreach ($list_prodi as $p): ?>
                                <option value="<?= $p ?>" <?= $edit_data['prodi'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label fw-semibold">Semester</label>
                            <select name="semester" class="form-select">
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?= $i ?>" <?= $edit_data['semester'] == $i ? 'selected' : '' ?>><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <a href="mahasiswa.php" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-warning text-white">
                        <i class="bi bi-save-fill me-1"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    // Auto buka modal edit kalau ada parameter ?edit=
    window.addEventListener('DOMContentLoaded', function() {
        var modalEdit = new bootstrap.Modal(document.getElementById('modalEdit'));
        modalEdit.show();
    });
</script>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
