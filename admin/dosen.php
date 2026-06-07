<?php
// ============================================================
// File: admin/dosen.php
// Deskripsi: CRUD Data Dosen
// ============================================================

session_start();
require_once '../includes/config.php';
/** @var mysqli $koneksi */
cekLogin();
cekAdmin();

$judul_halaman = "Data Dosen";
$pesan = '';
$tipe_pesan = '';

// TAMBAH
if (isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $nidn  = bersihkan($_POST['nidn']);
    $nama  = bersihkan($_POST['nama']);
    $email = bersihkan($_POST['email']);
    $prodi = bersihkan($_POST['prodi']);
    $mk    = bersihkan($_POST['mata_kuliah']);

    $cek = mysqli_query($koneksi, "SELECT id FROM dosen WHERE nidn = '$nidn'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan = "NIDN $nidn sudah terdaftar!";
        $tipe_pesan = 'danger';
    } else {
        $sql = "INSERT INTO dosen (nidn, nama, email, prodi, mata_kuliah) VALUES ('$nidn','$nama','$email','$prodi','$mk')";
        if (mysqli_query($koneksi, $sql)) {
            $pesan = "Dosen $nama berhasil ditambahkan!";
            $tipe_pesan = 'success';
        }
    }
}

// EDIT
if (isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id    = (int)$_POST['id'];
    $nidn  = bersihkan($_POST['nidn']);
    $nama  = bersihkan($_POST['nama']);
    $email = bersihkan($_POST['email']);
    $prodi = bersihkan($_POST['prodi']);
    $mk    = bersihkan($_POST['mata_kuliah']);

    $sql = "UPDATE dosen SET nidn='$nidn', nama='$nama', email='$email', prodi='$prodi', mata_kuliah='$mk' WHERE id=$id";
    if (mysqli_query($koneksi, $sql)) {
        $pesan = "Data dosen berhasil diperbarui!";
        $tipe_pesan = 'success';
    }
}

// HAPUS
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM dosen WHERE id = $id");
    $pesan = "Data dosen berhasil dihapus!";
    $tipe_pesan = 'success';
}

$data_dosen = mysqli_query($koneksi, "SELECT * FROM dosen ORDER BY id DESC");
$total_data = mysqli_num_rows($data_dosen);

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM dosen WHERE id = $edit_id"));
}

$list_prodi = ['Teknik Informatika', 'Sistem Informasi', 'Manajemen Informatika', 'Komputerisasi Akuntansi'];

require_once '../includes/header_admin.php';
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h4><i class="bi bi-person-badge-fill me-2 text-primary"></i>Data Dosen</h4>
        <p>Kelola data seluruh dosen pengampu mata kuliah.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i> Tambah Dosen
    </button>
</div>

<?php if ($pesan): ?>
<div class="alert alert-<?= $tipe_pesan ?> alert-dismissible alert-auto-close fade show">
    <i class="bi bi-<?= $tipe_pesan === 'success' ? 'check-circle' : 'exclamation-triangle' ?>-fill me-2"></i>
    <?= $pesan ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <i class="bi bi-table me-1"></i> Daftar Dosen
        <span class="badge bg-primary ms-1"><?= $total_data ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" width="50">No</th>
                        <th>NIDN</th>
                        <th>Nama Dosen</th>
                        <th>Email</th>
                        <th>Program Studi</th>
                        <th>Mata Kuliah</th>
                        <th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($d = mysqli_fetch_assoc($data_dosen)): ?>
                    <tr>
                        <td class="ps-3 text-muted"><?= $no++ ?></td>
                        <td><code style="color:#059669; background:#d1fae5; padding:2px 8px; border-radius:4px;"><?= $d['nidn'] ?></code></td>
                        <td style="font-weight:600;"><?= htmlspecialchars($d['nama']) ?></td>
                        <td style="font-size:13px; color:#64748b;"><?= htmlspecialchars($d['email']) ?></td>
                        <td><span class="badge" style="background:#e8f0fe; color:#1a56db;"><?= htmlspecialchars($d['prodi']) ?></span></td>
                        <td style="font-size:13px;"><?= htmlspecialchars($d['mata_kuliah']) ?></td>
                        <td>
                            <a href="?edit=<?= $d['id'] ?>" class="btn btn-sm btn-outline-warning me-1">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <a href="?hapus=<?= $d['id'] ?>" class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Hapus data dosen <?= addslashes($d['nama']) ?>?')">
                                <i class="bi bi-trash-fill"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($total_data === 0): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox" style="font-size:36px; display:block; margin-bottom:8px;"></i>Belum ada data dosen
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="bi bi-person-plus-fill text-primary me-2"></i>Tambah Dosen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">NIDN <span class="text-danger">*</span></label>
                        <input type="text" name="nidn" class="form-control" placeholder="Contoh: 0012345601" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap + Gelar <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" placeholder="Dr. Nama Dosen, M.T." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email@dosen.ac.id">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Program Studi</label>
                        <select name="prodi" class="form-select">
                            <?php foreach ($list_prodi as $p): ?>
                            <option value="<?= $p ?>"><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mata Kuliah Diampu</label>
                        <input type="text" name="mata_kuliah" class="form-control" placeholder="Nama mata kuliah">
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

<!-- Modal Edit -->
<?php if ($edit_data): ?>
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Dosen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">NIDN</label>
                        <input type="text" name="nidn" class="form-control" value="<?= htmlspecialchars($edit_data['nidn']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($edit_data['nama']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($edit_data['email']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Program Studi</label>
                        <select name="prodi" class="form-select">
                            <?php foreach ($list_prodi as $p): ?>
                            <option value="<?= $p ?>" <?= $edit_data['prodi'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mata Kuliah</label>
                        <input type="text" name="mata_kuliah" class="form-control" value="<?= htmlspecialchars($edit_data['mata_kuliah']) ?>">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <a href="dosen.php" class="btn btn-light">Batal</a>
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