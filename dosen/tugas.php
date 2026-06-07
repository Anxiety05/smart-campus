<?php
// ============================================================
// dosen/tugas.php - CRUD Tugas untuk Dosen
// ============================================================
session_start();
require_once '../includes/config.php';

cekLogin();
cekDosen();

$judul_halaman = "Tugas";
$dosen_id = getDosenId();
$pesan = $tipe = '';

if (!$dosen_id) die("Dosen ID tidak ditemukan.");

// Ambil jadwal dosen untuk dropdown
$jadwals = mysqli_query($koneksi, "SELECT * FROM jadwal WHERE dosen_id=$dosen_id ORDER BY hari, jam_mulai");

// ============================================================
// CREATE / UPDATE TUGAS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    if ($_POST['aksi'] === 'simpan_tugas') {
        $jadwal_id = (int)$_POST['jadwal_id'];
        $judul = bersihkan($_POST['judul']);
        $desk = bersihkan($_POST['deskripsi']);
        $deadline = bersihkan($_POST['deadline']);
        $tid = isset($_POST['tugas_id']) ? (int)$_POST['tugas_id'] : 0;

        $file_lamp = null;
        if (!empty($_FILES['lampiran']['name'])) {
            $up = handleTugasUpload('lampiran', 'lampiran');
            if ($up['success']) $file_lamp = $up['filename'];
        }

        if ($tid > 0) {
            // update
            $sql = "UPDATE tugas SET jadwal_id=$jadwal_id, judul='$judul', deskripsi='$desk', deadline='$deadline', status='aktif' ";
            if ($file_lamp) $sql .= ", file_lampiran='$file_lamp' ";
            $sql .= "WHERE id=$tid AND dosen_id=$dosen_id";
            $ok = mysqli_query($koneksi, $sql);
            $pesan = $ok ? "Tugas diperbarui." : "Gagal update.";
        } else {
            $lamp = $file_lamp ? "'$file_lamp'" : "NULL";
            $sql = "INSERT INTO tugas (dosen_id, jadwal_id, judul, deskripsi, file_lampiran, deadline) 
                    VALUES ($dosen_id, $jadwal_id, '$judul', '$desk', $lamp, '$deadline')";
            $ok = mysqli_query($koneksi, $sql);
            $pesan = $ok ? "Tugas baru berhasil dibuat." : "Gagal menyimpan tugas.";
        }
        $tipe = $ok ? 'success' : 'danger';
    }

    if ($_POST['aksi'] === 'hapus_tugas') {
        $tid = (int)$_POST['tugas_id'];
        // hapus file lampiran jika ada
        $old = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT file_lampiran FROM tugas WHERE id=$tid AND dosen_id=$dosen_id"));
        if ($old && $old['file_lampiran']) @unlink(__DIR__ . '/../uploads/tugas_lampiran/' . $old['file_lampiran']);
        mysqli_query($koneksi, "DELETE FROM tugas WHERE id=$tid AND dosen_id=$dosen_id");
        $pesan = "Tugas dihapus.";
        $tipe = 'success';
    }
}

// Ambil daftar tugas dosen
$tugas_list = mysqli_query($koneksi, "
    SELECT t.*, j.mata_kuliah, j.prodi 
    FROM tugas t 
    JOIN jadwal j ON t.jadwal_id = j.id 
    WHERE t.dosen_id = $dosen_id 
    ORDER BY t.deadline DESC
");

require_once '../includes/header_dosen.php';
?>

<div class="page-header d-flex justify-content-between">
    <div>
        <h1 class="page-title"><i class="bi bi-journal-text"></i> Kelola Tugas</h1>
        <p class="text-muted">Buat, edit, dan kelola tugas mahasiswa per mata kuliah.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTugas"><i class="bi bi-plus-lg"></i> Tambah Tugas</button>
</div>

<?php if ($pesan): ?>
<div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Mata Kuliah</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($tugas_list) > 0): while ($t = mysqli_fetch_assoc($tugas_list)): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($t['judul']) ?></strong>
                            <?php if ($t['file_lampiran']): ?>
                                <a href="../uploads/tugas_lampiran/<?= htmlspecialchars($t['file_lampiran']) ?>" target="_blank" class="ms-2 small"><i class="bi bi-paperclip"></i></a>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($t['mata_kuliah']) ?> <small class="text-muted">(<?= $t['prodi'] ?>)</small></td>
                        <td>
                            <?= date('d M Y H:i', strtotime($t['deadline'])) ?>
                            <?php if (strtotime($t['deadline']) < time()): ?><span class="badge bg-danger ms-1">Lewat</span><?php endif; ?>
                        </td>
                        <td><span class="badge bg-<?= $t['status']==='aktif'?'success':'secondary' ?>"><?= $t['status'] ?></span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary" onclick='editTugas(<?= json_encode($t) ?>)'>Edit</button>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Hapus tugas ini?');">
                                <input type="hidden" name="aksi" value="hapus_tugas">
                                <input type="hidden" name="tugas_id" value="<?= $t['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                            <a href="pengumpulan.php?tugas_id=<?= $t['id'] ?>" class="btn btn-sm btn-emerald text-white">Lihat Pengumpulan</a>
                        </td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr><td colspan="5" class="text-center py-5 text-muted">Belum ada tugas dibuat.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit Tugas -->
<div class="modal fade" id="modalTugas" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="aksi" value="simpan_tugas">
        <input type="hidden" name="tugas_id" id="tugas_id">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Tambah Tugas Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Jadwal / Mata Kuliah</label>
                    <select name="jadwal_id" id="jadwal_id" class="form-select" required>
                        <?php mysqli_data_seek($jadwals,0); while($j=mysqli_fetch_assoc($jadwals)): ?>
                            <option value="<?= $j['id'] ?>"><?= htmlspecialchars($j['mata_kuliah']) ?> — <?= $j['hari'] ?> (<?= $j['prodi'] ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Deadline</label>
                    <input type="datetime-local" name="deadline" id="deadline" class="form-control" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Judul Tugas</label>
                    <input type="text" name="judul" id="judul" class="form-control" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Deskripsi / Instruksi</label>
                    <textarea name="deskripsi" id="deskripsi" rows="4" class="form-control"></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Lampiran (opsional, max 5MB)</label>
                    <input type="file" name="lampiran" id="lampiran" class="form-control">
                    <div id="current_lamp" class="small text-muted mt-1"></div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Tugas</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editTugas(t) {
    document.getElementById('modalTitle').innerText = 'Edit Tugas';
    document.getElementById('tugas_id').value = t.id;
    document.getElementById('jadwal_id').value = t.jadwal_id;
    document.getElementById('judul').value = t.judul;
    document.getElementById('deskripsi').value = t.deskripsi || '';
    // deadline format
    const d = new Date(t.deadline);
    document.getElementById('deadline').value = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0') + 'T' + String(d.getHours()).padStart(2,'0') + ':' + String(d.getMinutes()).padStart(2,'0');
    
    const lampDiv = document.getElementById('current_lamp');
    lampDiv.innerHTML = t.file_lampiran ? 'Lampiran saat ini: <a href="../uploads/tugas_lampiran/' + t.file_lampiran + '" target="_blank">' + t.file_lampiran + '</a>' : '';
    
    new bootstrap.Modal(document.getElementById('modalTugas')).show();
}

// Reset modal on close
document.getElementById('modalTugas').addEventListener('hidden.bs.modal', function () {
    document.getElementById('modalTitle').innerText = 'Tambah Tugas Baru';
    document.getElementById('tugas_id').value = '';
    document.getElementById('current_lamp').innerHTML = '';
    document.querySelector('#modalTugas form').reset();
});
</script>

<?php require_once '../includes/footer.php'; ?>