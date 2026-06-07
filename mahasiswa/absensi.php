<?php
// ============================================================
// mahasiswa/absensi.php - QR Absensi (Mahasiswa menampilkan QR)
// Flow: Mahasiswa pilih matkul → muncul QR pribadi → arahkan ke kamera dosen
// ============================================================
session_start();
require_once '../includes/config.php';

cekLogin();
cekMahasiswa();

$judul_halaman = "Absensi QR";
$mhs = getMahasiswaId();
if (!$mhs) die("Data mahasiswa tidak ditemukan.");
$mhs_id = (int)$mhs['id'];

$pesan = $tipe = '';

// === Active QR (dari POST atau session agar tetap muncul setelah reload) ===
$active_jadwal_id = 0;
$active_token = '';
$active_jadwal_info = null;

// Cek dari POST generate
if (isset($_POST['generate_qr'])) {
    $jadwal_id = (int)$_POST['jadwal_id'];
    $token = generateStudentAbsensiQR($mhs_id, $jadwal_id);
    if ($token) {
        $active_jadwal_id = $jadwal_id;
        $active_token = $token;

        $active_jadwal_info = mysqli_fetch_assoc(mysqli_query($koneksi, "
            SELECT j.*, d.nama as nama_dosen 
            FROM jadwal j 
            LEFT JOIN dosen d ON j.dosen_id = d.id 
            WHERE j.id = $jadwal_id
        "));

        // Simpan ke session supaya QR tetap tampil setelah refresh
        $_SESSION['last_student_qr'] = [
            'jadwal_id' => $active_jadwal_id,
            'token' => $active_token,
            'jadwal_info' => $active_jadwal_info
        ];

        $pesan = "QR berhasil dibuat! Arahkan QR di HP Anda ke kamera laptop dosen.";
        $tipe = 'success';
    } else {
        $pesan = "Gagal membuat QR. Silakan coba lagi.";
        $tipe = 'danger';
    }
}

// Jika tidak ada dari POST, coba ambil dari session (supaya QR tidak hilang saat refresh)
if (!$active_token && isset($_SESSION['last_student_qr'])) {
    $last = $_SESSION['last_student_qr'];
    // Validasi sederhana: token masih valid di DB
    $check = mysqli_query($koneksi, "SELECT * FROM student_absensi_tokens WHERE token = '" . bersihkan($last['token']) . "' AND used_at IS NULL AND expired_at > NOW() LIMIT 1");
    if ($check && mysqli_num_rows($check) > 0) {
        $active_jadwal_id = $last['jadwal_id'];
        $active_token = $last['token'];
        $active_jadwal_info = $last['jadwal_info'];
    } else {
        // Token sudah expired/used → bersihkan session
        unset($_SESSION['last_student_qr']);
    }
}

// Ambil jadwal hari ini untuk mahasiswa
$jadwal_hari_ini = getJadwalHariIniForMahasiswa($mhs_id);

// Riwayat absensi (tetap tampilkan)
$hadir = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) t FROM absensi WHERE mahasiswa_id=$mhs_id AND status='hadir'"))['t'] ?? 0;
$izin  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) t FROM absensi WHERE mahasiswa_id=$mhs_id AND status='izin'"))['t'] ?? 0;
$alpa  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) t FROM absensi WHERE mahasiswa_id=$mhs_id AND status='alpa'"))['t'] ?? 0;
$total = $hadir + $izin + $alpa;
$persen = $total > 0 ? round($hadir / $total * 100) : 0;

$riwayat = mysqli_query($koneksi, "
    SELECT a.*, j.mata_kuliah 
    FROM absensi a 
    LEFT JOIN jadwal j ON a.jadwal_id = j.id 
    WHERE a.mahasiswa_id = $mhs_id 
    ORDER BY a.tanggal DESC, a.waktu_absen DESC LIMIT 20
");

require_once '../includes/header_mahasiswa.php';
?>

<style>
.qr-container {
    background: #fff;
    border: 3px solid #000;
    border-radius: 20px;
    padding: 30px;
    display: inline-block;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}
.instruction {
    background: #fef3c7;
    border-left: 5px solid #f59e0b;
    padding: 12px 16px;
    border-radius: 8px;
}
</style>

<!-- Load QR library once -->
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-qr-code-scan"></i> Absensi QR</h1>
    <p class="text-muted">Pilih mata kuliah → Tampilkan QR Anda → Arahkan ke kamera dosen untuk absen otomatis.</p>
</div>

<?php if ($pesan): ?>
<div class="alert alert-<?= $tipe ?> alert-dismissible"><?= htmlspecialchars($pesan) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- BIG PROMINENT QR DISPLAY (ini yang user lihat setelah klik) -->
<?php if ($active_token && $active_jadwal_info): ?>
<div class="card mb-4 border-3 border-success shadow">
    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
        <strong><i class="bi bi-qr-code"></i> QR ABSENSI ANDA AKTIF — Tunjukkan ke Dosen!</strong>
        <form method="POST" class="m-0">
            <input type="hidden" name="jadwal_id" value="<?= $active_jadwal_id ?>">
            <button type="submit" name="generate_qr" class="btn btn-sm btn-light">Regenerate</button>
        </form>
    </div>
    <div class="card-body text-center py-4">
        <div class="mb-3">
            <div class="fw-bold fs-4"><?= htmlspecialchars($active_jadwal_info['mata_kuliah']) ?></div>
            <div class="text-muted"><?= htmlspecialchars($active_jadwal_info['hari']) ?> • <?= $active_jadwal_info['jam_mulai'] ?>–<?= $active_jadwal_info['jam_selesai'] ?> • Ruang <?= htmlspecialchars($active_jadwal_info['ruangan'] ?? '-') ?></div>
        </div>

        <div style="background:#fff; display:inline-block; padding:18px; border:5px solid #111; border-radius:20px;">
            <div id="big-student-qr" style="width:260px;height:260px;"></div>
        </div>

        <div class="mt-4 mx-auto" style="max-width: 460px;">
            <div class="alert alert-warning py-2 small mb-0">
                <strong>Cara pakai:</strong> Arahkan QR besar di HP kamu ke kamera laptop dosen.<br>
                Dosen akan langsung melihat namamu masuk sebagai <strong>HADIR</strong>.
            </div>
        </div>

        <div class="mt-2 text-muted small">
            Token: <code class="user-select-all"><?= htmlspecialchars($active_token) ?></code>
        </div>
    </div>
</div>

<script>
    // Pastikan library sudah load, lalu render QR
    function renderBigQR() {
        const el = document.getElementById('big-student-qr');
        if (!el) return;
        el.innerHTML = '';
        if (typeof QRCode !== 'undefined') {
            new QRCode(el, {
                text: "<?= addslashes($active_token) ?>",
                width: 240,
                height: 240,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
        } else {
            // fallback jika library lambat
            setTimeout(renderBigQR, 300);
        }
    }
    window.addEventListener('load', renderBigQR);
</script>
<?php else: ?>
    <div class="alert alert-info">
        Klik tombol <strong>"Tampilkan QR Saya"</strong> pada salah satu mata kuliah di bawah untuk munculkan QR.
    </div>
<?php endif; ?>

<!-- QR Generation Section -->
<div class="card mb-4">
    <div class="card-header bg-warning text-dark">
        <strong><i class="bi bi-phone"></i> Tampilkan QR Absensi Anda</strong>
    </div>
    <div class="card-body">
        <?php if (empty($jadwal_hari_ini)): ?>
            <div class="alert alert-secondary">Tidak ada jadwal kuliah untuk hari ini.</div>
            <div class="small text-muted mt-2">Jika kamu baru saja menambahkan jadwal, coba logout dan login kembali sebagai mahasiswa.</div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($jadwal_hari_ini as $j): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="border rounded p-3 h-100">
                            <div class="fw-bold"><?= htmlspecialchars($j['mata_kuliah']) ?></div>
                            <div class="small text-muted"><?= $j['hari'] ?> • <?= $j['jam_mulai'] ?> - <?= $j['jam_selesai'] ?> • <?= htmlspecialchars($j['ruangan']) ?></div>
                            <div class="small">Dosen: <?= htmlspecialchars($j['nama_dosen'] ?? '-') ?></div>

                            <form method="POST" class="mt-3">
                                <input type="hidden" name="jadwal_id" value="<?= $j['id'] ?>">
                                <?php if ($active_jadwal_id == $j['id']): ?>
                                    <button type="submit" name="generate_qr" class="btn btn-success w-100" disabled>
                                        <i class="bi bi-check-circle"></i> QR Sedang Aktif (lihat di atas)
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="generate_qr" class="btn btn-dark w-100">
                                        <i class="bi bi-qr-code"></i> Tampilkan QR Saya
                                    </button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Statistik & Riwayat -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card text-center p-3"><div class="fs-2 fw-bold text-success"><?= $hadir ?></div><div class="small">Hadir</div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card text-center p-3"><div class="fs-2 fw-bold text-warning"><?= $izin ?></div><div class="small">Izin</div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card text-center p-3"><div class="fs-2 fw-bold text-danger"><?= $alpa ?></div><div class="small">Alpa</div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card text-center p-3"><div class="fs-2 fw-bold text-primary"><?= $persen ?>%</div><div class="small">Persentase Hadir</div></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><strong>Riwayat Absensi</strong></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Mata Kuliah</th>
                        <th>Status</th>
                        <th>Metode</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($riwayat) > 0): while ($r = mysqli_fetch_assoc($riwayat)): ?>
                    <tr>
                        <td><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
                        <td><?= htmlspecialchars($r['mata_kuliah'] ?? '-') ?></td>
                        <td><span class="badge bg-<?= $r['status']==='hadir'?'success':($r['status']==='izin'?'warning':'danger') ?>"><?= ucfirst($r['status']) ?></span></td>
                        <td><span class="badge bg-secondary"><?= $r['metode'] ?? 'manual' ?></span></td>
                        <td class="small text-muted"><?= $r['waktu_absen'] ? date('H:i', strtotime($r['waktu_absen'])) : '-' ?></td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat absensi.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>