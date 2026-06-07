<?php
// ============================================================
// File: admin/jadwal.php
// Deskripsi: CRUD Jadwal Kuliah
// ============================================================

session_start();
require_once '../includes/config.php';
/** @var mysqli $koneksi */
cekLogin();
cekAdmin();

$judul_halaman = "Jadwal Kuliah";
$pesan = '';
$tipe_pesan = '';

// TAMBAH
if (isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $mk         = bersihkan($_POST['mata_kuliah']);
    $dosen_id   = (int)$_POST['dosen_id'];
    $hari       = bersihkan($_POST['hari']);
    $jam_mulai  = bersihkan($_POST['jam_mulai']);
    $jam_selesai = bersihkan($_POST['jam_selesai']);
    $ruangan    = bersihkan($_POST['ruangan']);
    $prodi      = bersihkan($_POST['prodi']);

    $sql = "INSERT INTO jadwal (mata_kuliah, dosen_id, hari, jam_mulai, jam_selesai, ruangan, prodi)
            VALUES ('$mk', $dosen_id, '$hari', '$jam_mulai', '$jam_selesai', '$ruangan', '$prodi')";
    if (mysqli_query($koneksi, $sql)) {
        $pesan = "Jadwal $mk berhasil ditambahkan!";
        $tipe_pesan = 'success';
    }
}

// EDIT
if (isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id         = (int)$_POST['id'];
    $mk         = bersihkan($_POST['mata_kuliah']);
    $dosen_id   = (int)$_POST['dosen_id'];
    $hari       = bersihkan($_POST['hari']);
    $jam_mulai  = bersihkan($_POST['jam_mulai']);
    $jam_selesai = bersihkan($_POST['jam_selesai']);
    $ruangan    = bersihkan($_POST['ruangan']);
    $prodi      = bersihkan($_POST['prodi']);

    $sql = "UPDATE jadwal SET mata_kuliah='$mk', dosen_id=$dosen_id, hari='$hari', jam_mulai='$jam_mulai', jam_selesai='$jam_selesai', ruangan='$ruangan', prodi='$prodi' WHERE id=$id";
    if (mysqli_query($koneksi, $sql)) {
        $pesan = "Jadwal berhasil diperbarui!";
        $tipe_pesan = 'success';
    }
}

// HAPUS
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM jadwal WHERE id=$id");
    $pesan = "Jadwal berhasil dihapus!";
    $tipe_pesan = 'success';
}

// Data jadwal dengan join dosen
$data_jadwal = mysqli_query($koneksi, "
    SELECT j.*, d.nama as nama_dosen
    FROM jadwal j
    LEFT JOIN dosen d ON j.dosen_id = d.id
    ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai
");

// Data dosen untuk dropdown
$data_dosen = mysqli_query($koneksi, "SELECT id, nama, mata_kuliah FROM dosen ORDER BY nama");
$list_dosen = [];
while ($d = mysqli_fetch_assoc($data_dosen)) {
    $list_dosen[] = $d;
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM jadwal WHERE id=" . (int)$_GET['edit']));
}

$list_hari  = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$list_prodi = ['Teknik Informatika', 'Sistem Informasi', 'Manajemen Informatika', 'Komputerisasi Akuntansi'];
$badge_hari = ['Senin'=>'primary','Selasa'=>'success','Rabu'=>'warning','Kamis'=>'info','Jumat'=>'danger','Sabtu'=>'secondary'];

require_once '../includes/header_admin.php';
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h4><i class="bi bi-calendar3 me-2 text-primary"></i>Jadwal Kuliah</h4>
        <p>Atur jadwal perkuliahan per hari, ruangan, dan dosen pengampu.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i> Tambah Jadwal
    </button>
</div>

<?php if ($pesan): ?>
<div class="alert alert-<?= $tipe_pesan ?> alert-dismissible alert-auto-close fade show">
    <i class="bi bi-check-circle-fill me-2"></i><?= $pesan ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><i class="bi bi-calendar-week me-1"></i> Daftar Jadwal Kuliah</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" width="50">No</th>
                        <th>Mata Kuliah</th>
                        <th>Dosen</th>
                        <th>Hari</th>
                        <th>Jam</th>
                        <th>Ruangan</th>
                        <th>Prodi</th>
                        <th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($j = mysqli_fetch_assoc($data_jadwal)): 
                        $bc = $badge_hari[$j['hari']] ?? 'secondary';
                    ?>
                    <tr>
                        <td class="ps-3 text-muted"><?= $no++ ?></td>
                        <td style="font-weight:600;"><?= htmlspecialchars($j['mata_kuliah']) ?></td>
                        <td style="font-size:13px; color:#64748b;"><?= htmlspecialchars($j['nama_dosen'] ?? '-') ?></td>
                        <td><span class="badge bg-<?= $bc ?>"><?= $j['hari'] ?></span></td>
                        <td style="font-size:13px;">
                            <i class="bi bi-clock me-1 text-muted"></i>
                            <?= date('H:i', strtotime($j['jam_mulai'])) ?> - <?= date('H:i', strtotime($j['jam_selesai'])) ?>
                        </td>
                        <td>
                            <span class="badge" style="background:#f1f5f9; color:#475569;">
                                <i class="bi bi-door-open me-1"></i><?= htmlspecialchars($j['ruangan']) ?>
                            </span>
                        </td>
                        <td style="font-size:12px; color:#64748b;"><?= htmlspecialchars($j['prodi']) ?></td>
                        <td>
                            <a href="?edit=<?= $j['id'] ?>" class="btn btn-sm btn-outline-warning me-1">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <a href="?hapus=<?= $j['id'] ?>" class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Hapus jadwal ini?')">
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

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="bi bi-calendar-plus text-primary me-2"></i>Tambah Jadwal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mata Kuliah <span class="text-danger">*</span></label>
                            <input type="text" name="mata_kuliah" class="form-control" placeholder="Nama mata kuliah" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Dosen Pengampu</label>
                            <select name="dosen_id" class="form-select">
                                <option value="0">-- Pilih Dosen --</option>
                                <?php foreach ($list_dosen as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Hari</label>
                            <select name="hari" class="form-select">
                                <?php foreach ($list_hari as $h): ?>
                                <option value="<?= $h ?>"><?= $h ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Mulai</label>
                            <input type="time" name="jam_mulai" class="form-control" value="08:00" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Selesai</label>
                            <input type="time" name="jam_selesai" class="form-control" value="10:00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Ruangan</label>
                            <input type="text" name="ruangan" class="form-control" placeholder="Contoh: Lab 101">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Program Studi</label>
                            <select name="prodi" class="form-select">
                                <?php foreach ($list_prodi as $p): ?>
                                <option value="<?= $p ?>"><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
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
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Jadwal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mata Kuliah</label>
                            <input type="text" name="mata_kuliah" class="form-control" value="<?= htmlspecialchars($edit_data['mata_kuliah']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Dosen Pengampu</label>
                            <select name="dosen_id" class="form-select">
                                <option value="0">-- Pilih Dosen --</option>
                                <?php foreach ($list_dosen as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= $edit_data['dosen_id'] == $d['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d['nama']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Hari</label>
                            <select name="hari" class="form-select">
                                <?php foreach ($list_hari as $h): ?>
                                <option value="<?= $h ?>" <?= $edit_data['hari'] === $h ? 'selected' : '' ?>><?= $h ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Mulai</label>
                            <input type="time" name="jam_mulai" class="form-control" value="<?= $edit_data['jam_mulai'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Selesai</label>
                            <input type="time" name="jam_selesai" class="form-control" value="<?= $edit_data['jam_selesai'] ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Ruangan</label>
                            <input type="text" name="ruangan" class="form-control" value="<?= htmlspecialchars($edit_data['ruangan']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Program Studi</label>
                            <select name="prodi" class="form-select">
                                <?php foreach ($list_prodi as $p): ?>
                                <option value="<?= $p ?>" <?= $edit_data['prodi'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <a href="jadwal.php" class="btn btn-light">Batal</a>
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