<?php
// ============================================================
// dosen/absensi.php - Absensi (Dosen scan QR mahasiswa)
// Flow: Mahasiswa tampilkan QR → Dosen scan dengan kamera
// ============================================================
session_start();
require_once '../includes/config.php';

cekLogin();
cekDosen();

$judul_halaman = "Absensi - Scan QR Mahasiswa";
$pesan = $tipe_pesan = '';

$dosen_id = getDosenId();
if (!$dosen_id) {
    die("<div class='container mt-5'><div class='alert alert-danger'>ID Dosen tidak ditemukan.</div></div>");
}

// Ambil jadwal dosen
$jadwal_list = mysqli_query($koneksi, "SELECT * FROM jadwal WHERE dosen_id=$dosen_id ORDER BY FIELD(hari,'Senin','Selasa','Rabu','Kamis','Jumat'), jam_mulai ASC");

// Proses scan QR dari mahasiswa (via AJAX atau form)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['scan_token'])) {
    $token = trim($_POST['scan_token']);
    $jadwal_id = (int)$_POST['jadwal_id'];

    $result = prosesScanQRMahasiswa($token, $dosen_id, $jadwal_id);

    $isAjax = !empty($_POST['ajax']) || !empty($_SERVER['HTTP_X_REQUESTED_WITH']);

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result);
        exit;
    } else {
        // Regular form submit (manual token input)
        $pesan = $result['message'];
        $tipe_pesan = $result['success'] ? 'success' : 'danger';
    }
}

// Filter untuk manual input & list hadir
$selected_jadwal_id = isset($_GET['jadwal_id']) ? (int)$_GET['jadwal_id'] : 0;
$selected_tanggal = isset($_GET['tanggal']) ? bersihkan($_GET['tanggal']) : date('Y-m-d');

$jadwal_info = null;
$mahasiswa_list = [];
$hadir_list = [];

if ($selected_jadwal_id > 0) {
    $check = mysqli_query($koneksi, "SELECT * FROM jadwal WHERE id=$selected_jadwal_id AND dosen_id=$dosen_id LIMIT 1");
    if (mysqli_num_rows($check) > 0) {
        $jadwal_info = mysqli_fetch_assoc($check);
        $prodi = $jadwal_info['prodi'];

        // Daftar mahasiswa prodi untuk manual
        $resM = mysqli_query($koneksi, "SELECT id, nim, nama FROM mahasiswa WHERE prodi='$prodi' ORDER BY nama");
        while ($m = mysqli_fetch_assoc($resM)) {
            $mid = $m['id'];
            $absQ = mysqli_query($koneksi, "SELECT status, keterangan, metode, waktu_absen FROM absensi WHERE mahasiswa_id=$mid AND jadwal_id=$selected_jadwal_id AND tanggal='$selected_tanggal' LIMIT 1");
            $a = mysqli_fetch_assoc($absQ);
            $m['status'] = $a['status'] ?? '';
            $m['keterangan'] = $a['keterangan'] ?? '';
            $m['metode'] = $a['metode'] ?? '';
            $mahasiswa_list[] = $m;
        }

        // Daftar yang sudah hadir hari ini (real-time)
        $hadir_list = mysqli_query($koneksi, "
            SELECT a.*, m.nim, m.nama 
            FROM absensi a
            JOIN mahasiswa m ON a.mahasiswa_id = m.id
            WHERE a.jadwal_id = $selected_jadwal_id AND a.tanggal = '$selected_tanggal' AND a.status = 'hadir'
            ORDER BY a.waktu_absen DESC
        ");
    }
}

// Simpan absensi manual (masih didukung)
if (isset($_POST['aksi']) && $_POST['aksi'] === 'simpan_massal') {
    $post_jadwal_id = (int)$_POST['jadwal_id'];
    $post_tanggal = bersihkan($_POST['tanggal']);
    $check = mysqli_query($koneksi, "SELECT id FROM jadwal WHERE id=$post_jadwal_id AND dosen_id=$dosen_id");
    if (mysqli_num_rows($check) > 0) {
        $statuses = $_POST['status'] ?? [];
        $kets = $_POST['keterangan'] ?? [];
        $berhasil = 0;
        foreach ($statuses as $mhs_id => $st) {
            $mhs_id = (int)$mhs_id; $st = bersihkan($st);
            $ket = isset($kets[$mhs_id]) ? bersihkan($kets[$mhs_id]) : '';
            $cek = mysqli_query($koneksi, "SELECT id FROM absensi WHERE mahasiswa_id=$mhs_id AND jadwal_id=$post_jadwal_id AND tanggal='$post_tanggal' LIMIT 1");
            if (mysqli_num_rows($cek) > 0) {
                $sql = "UPDATE absensi SET status='$st', keterangan='$ket', metode='manual' WHERE mahasiswa_id=$mhs_id AND jadwal_id=$post_jadwal_id AND tanggal='$post_tanggal'";
            } else {
                $sql = "INSERT INTO absensi (mahasiswa_id, jadwal_id, tanggal, status, keterangan, metode) VALUES ($mhs_id, $post_jadwal_id, '$post_tanggal', '$st', '$ket', 'manual')";
            }
            if (mysqli_query($koneksi, $sql)) $berhasil++;
        }
        $pesan = "Absensi manual disimpan untuk $berhasil mahasiswa.";
        $tipe_pesan = 'success';
        // refresh selected
        $selected_jadwal_id = $post_jadwal_id;
        $selected_tanggal = $post_tanggal;
    }
}

require_once '../includes/header_dosen.php';
?>

<style>
.scanner-container { border: 3px dashed #10b981; border-radius: 16px; padding: 20px; background: #f8fafc; }
#reader { width: 100%; max-width: 420px; margin: 0 auto; }
.scan-result { font-size: 1.1rem; }
</style>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1 class="page-title"><i class="bi bi-qr-code-scan"></i> Absensi - Scan QR Mahasiswa</h1>
        <p class="text-muted mb-0">Mahasiswa menampilkan QR dari HP → Anda scan dengan kamera laptop.</p>
    </div>
</div>

<?php if ($pesan): ?>
<div class="alert alert-<?= $tipe_pesan ?> alert-dismissible"><?= htmlspecialchars($pesan) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Scanner Section -->
<div class="card mb-4 border-success">
    <div class="card-header bg-success text-white">
        <strong><i class="bi bi-camera-video"></i> SCAN QR MAHASISWA (Kamera)</strong>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-lg-5">
                <form method="GET" class="mb-3">
                    <label class="form-label fw-semibold">Pilih Jadwal yang Sedang Berlangsung</label>
                    <select name="jadwal_id" class="form-select" required onchange="this.form.submit()">
                        <option value="">-- Pilih Jadwal --</option>
                        <?php 
                        mysqli_data_seek($jadwal_list, 0);
                        while ($j = mysqli_fetch_assoc($jadwal_list)) {
                            $sel = ($j['id'] == $selected_jadwal_id) ? 'selected' : '';
                            echo "<option value='{$j['id']}' $sel>" . htmlspecialchars($j['mata_kuliah'] . ' - ' . $j['hari'] . ' (' . $j['jam_mulai'] . ')') . "</option>";
                        }
                        ?>
                    </select>
                    <input type="hidden" name="tanggal" value="<?= $selected_tanggal ?>">
                </form>

                <?php if ($selected_jadwal_id && $jadwal_info): ?>
                    <div class="mb-3">
                        <strong><?= htmlspecialchars($jadwal_info['mata_kuliah']) ?></strong><br>
                        <span class="small text-muted"><?= $jadwal_info['hari'] ?> • <?= $jadwal_info['jam_mulai'] ?>-<?= $jadwal_info['jam_selesai'] ?> • <?= $jadwal_info['ruangan'] ?></span>
                    </div>

                    <!-- Scanner -->
                    <div class="scanner-container text-center">
                        <div id="reader"></div>
                        <div class="mt-2">
                            <button id="start-scan" class="btn btn-success">Mulai Kamera</button>
                            <button id="stop-scan" class="btn btn-outline-danger d-none">Stop Kamera</button>
                        </div>
                        <div id="scan-status" class="mt-2 small text-muted">Siap untuk scan QR mahasiswa</div>
                        <div class="mt-2 small text-warning">
                            <strong>PENTING:</strong> Pilih jadwal di atas yang <u>sama persis</u> dengan yang dipilih mahasiswa saat generate QR.
                        </div>
                    </div>

                    <!-- Manual token input as fallback -->
                    <div class="mt-3">
                        <label class="small fw-semibold">Atau masukkan token manual:</label>
                        <form method="POST" class="d-flex gap-2">
                            <input type="hidden" name="jadwal_id" value="<?= $selected_jadwal_id ?>">
                            <input type="text" name="scan_token" class="form-control form-control-sm" placeholder="MHS-XXXXXXXXXXXX" required>
                            <button type="submit" class="btn btn-sm btn-dark">Proses</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="alert alert-light">Pilih jadwal di atas untuk mengaktifkan scanner.</div>
                <?php endif; ?>
            </div>

            <!-- Daftar Hadir Real-time -->
            <div class="col-lg-7">
                <h6 class="fw-bold">Mahasiswa yang Sudah Absen Hari Ini</h6>
                <div class="table-responsive" style="max-height: 320px; overflow:auto;">
                    <table class="table table-sm table-hover">
                        <thead><tr><th>NIM</th><th>Nama</th><th>Waktu</th><th>Metode</th></tr></thead>
                        <tbody id="hadir-list">
                            <?php if ($selected_jadwal_id && mysqli_num_rows($hadir_list) > 0): ?>
                                <?php while ($h = mysqli_fetch_assoc($hadir_list)): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($h['nim']) ?></td>
                                        <td><?= htmlspecialchars($h['nama']) ?></td>
                                        <td class="small"><?= $h['waktu_absen'] ? date('H:i:s', strtotime($h['waktu_absen'])) : '-' ?></td>
                                        <td><span class="badge bg-success">QR</span></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-muted small text-center py-3">Belum ada yang absen via QR.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Manual Input (masih tersedia) -->
<div class="card mb-4">
    <div class="card-header"><strong>Input Manual (Cadangan)</strong></div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3 align-items-end">
            <div class="col-md-5">
                <select name="jadwal_id" class="form-select" required onchange="this.form.submit()">
                    <option value="">-- Pilih Jadwal --</option>
                    <?php 
                    mysqli_data_seek($jadwal_list, 0);
                    while ($j = mysqli_fetch_assoc($jadwal_list)) {
                        $sel = ($j['id'] == $selected_jadwal_id) ? 'selected' : '';
                        echo "<option value='{$j['id']}' $sel>" . htmlspecialchars($j['mata_kuliah']) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-3"><input type="date" name="tanggal" class="form-control" value="<?= $selected_tanggal ?>" onchange="this.form.submit()"></div>
        </form>

        <?php if ($selected_jadwal_id && $jadwal_info && !empty($mahasiswa_list)): ?>
            <form method="POST">
                <input type="hidden" name="aksi" value="simpan_massal">
                <input type="hidden" name="jadwal_id" value="<?= $selected_jadwal_id ?>">
                <input type="hidden" name="tanggal" value="<?= $selected_tanggal ?>">

                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>NIM</th><th>Nama</th><th class="text-center">Status</th><th>Keterangan</th></tr></thead>
                        <tbody>
                        <?php foreach ($mahasiswa_list as $m): ?>
                            <tr>
                                <td><?= htmlspecialchars($m['nim']) ?></td>
                                <td><?= htmlspecialchars($m['nama']) ?></td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <input type="radio" class="btn-check" name="status[<?= $m['id'] ?>]" value="hadir" id="h<?= $m['id'] ?>" <?= ($m['status']==='hadir' || empty($m['status'])) ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-success" for="h<?= $m['id'] ?>">Hadir</label>

                                        <input type="radio" class="btn-check" name="status[<?= $m['id'] ?>]" value="izin" id="i<?= $m['id'] ?>" <?= $m['status']==='izin' ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-warning" for="i<?= $m['id'] ?>">Izin</label>

                                        <input type="radio" class="btn-check" name="status[<?= $m['id'] ?>]" value="alpa" id="a<?= $m['id'] ?>" <?= $m['status']==='alpa' ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-danger" for="a<?= $m['id'] ?>">Alpa</label>
                                    </div>
                                </td>
                                <td><input type="text" name="keterangan[<?= $m['id'] ?>]" class="form-control form-control-sm" value="<?= htmlspecialchars($m['keterangan']) ?>"></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary mt-2">Simpan Absensi Manual</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Library untuk QR Scanner -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>
let html5QrCode = null;

let scannerRunning = false;

function startScanner() {
    const readerEl = document.getElementById('reader');
    const startBtn = document.getElementById('start-scan');
    const stopBtn = document.getElementById('stop-scan');
    const statusEl = document.getElementById('scan-status');

    if (!readerEl) return;

    startBtn.classList.add('d-none');
    stopBtn.classList.remove('d-none');
    statusEl.textContent = 'Kamera aktif. Arahkan QR mahasiswa ke kamera...';
    scannerRunning = true;

    html5QrCode = new Html5Qrcode("reader");

    const config = { fps: 10, qrbox: { width: 250, height: 250 } };

    html5QrCode.start(
        { facingMode: "environment" },
        config,
        (decodedText, decodedResult) => {
            if (!scannerRunning) return;

            statusEl.innerHTML = `<span class="text-success fw-bold">QR terdeteksi! Mengirim...</span>`;

            // Stop scanner immediately and safely
            safeStopScanner().then(() => {
                // Kirim ke server setelah stop bersih
                sendScannedToken(decodedText);
            });
        },
        (errorMessage) => {
            // ignore continuous scan errors
        }
    ).catch(err => {
        statusEl.textContent = 'Gagal mengakses kamera. Izinkan akses kamera di browser.';
        console.error(err);
        safeStopScanner();
    });
}

function safeStopScanner() {
    const startBtn = document.getElementById('start-scan');
    const stopBtn = document.getElementById('stop-scan');
    const statusEl = document.getElementById('scan-status');

    return new Promise((resolve) => {
        if (html5QrCode && scannerRunning) {
            html5QrCode.stop().then(() => {
                scannerRunning = false;
                if (startBtn) startBtn.classList.remove('d-none');
                if (stopBtn) stopBtn.classList.add('d-none');
                resolve();
            }).catch(err => {
                // This is the error the user was seeing - safe to ignore
                console.warn('Scanner stop warning (normal in some cases):', err.message || err);
                scannerRunning = false;
                if (startBtn) startBtn.classList.remove('d-none');
                if (stopBtn) stopBtn.classList.add('d-none');
                resolve();
            });
        } else {
            scannerRunning = false;
            if (startBtn) startBtn.classList.remove('d-none');
            if (stopBtn) stopBtn.classList.add('d-none');
            resolve();
        }
    });
}

function stopScanner() {
    safeStopScanner().then(() => {
        const statusEl = document.getElementById('scan-status');
        if (statusEl) statusEl.textContent = 'Kamera dimatikan.';
    });
}

function stopScanner() {
    const startBtn = document.getElementById('start-scan');
    const stopBtn = document.getElementById('stop-scan');
    const statusEl = document.getElementById('scan-status');

    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            startBtn.classList.remove('d-none');
            stopBtn.classList.add('d-none');
            statusEl.textContent = 'Kamera dimatikan.';
        }).catch(err => console.error(err));
    }
}

function sendScannedToken(token) {
    const jadwalId = <?= (int)$selected_jadwal_id ?>;
    const statusEl = document.getElementById('scan-status');

    if (!jadwalId) {
        alert('Pilih jadwal terlebih dahulu di dropdown!');
        return;
    }

    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: new URLSearchParams({
            scan_token: token,
            jadwal_id: jadwalId,
            ajax: '1'   // extra flag for reliable detection
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            statusEl.innerHTML = `<span class="text-success fw-bold">${data.message}</span>`;
            // Refresh the whole page so the "Sudah Absen" list updates
            setTimeout(() => {
                location.reload();
            }, 1200);
        } else {
            statusEl.innerHTML = `<span class="text-danger fw-bold">${data.message}</span>`;
        }
    })
    .catch(err => {
        console.error(err);
        if (statusEl) statusEl.textContent = 'Gagal menghubungi server. Coba scan ulang.';
    });
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    const startBtn = document.getElementById('start-scan');
    const stopBtn = document.getElementById('stop-scan');

    if (startBtn) startBtn.addEventListener('click', startScanner);
    if (stopBtn) stopBtn.addEventListener('click', stopScanner);
});

// Optional: stop scanner if user leaves the page
window.addEventListener('beforeunload', function() {
    if (html5QrCode && scannerRunning) {
        try { html5QrCode.stop(); } catch(e) {}
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>