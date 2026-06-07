<?php
// ============================================================
// File: admin/dashboard.php
// Deskripsi: Dashboard utama admin dengan statistik premium
// ============================================================

session_start();
require_once '../includes/config.php';

/** @var mysqli $koneksi */
// Cek login dan role admin
cekLogin();
cekAdmin();

$judul_halaman = "Dashboard";

// ============================================================
// Ambil data statistik untuk card
// ============================================================

// Total mahasiswa
$total_mhs = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM mahasiswa"))['total'];

// Total dosen
$total_dosen = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM dosen"))['total'];

// Total absensi HARI INI
$total_absensi_hari_ini = mysqli_fetch_assoc(mysqli_query($koneksi, 
    "SELECT COUNT(*) as total FROM absensi WHERE tanggal = CURDATE()"))['total'];

// Total kendaraan parkir yang sedang masuk
$total_parkir = mysqli_fetch_assoc(mysqli_query($koneksi, 
    "SELECT COUNT(*) as total FROM parkir WHERE status = 'masuk'"))['total'];

// Total pembayaran (yang sudah lunas)
$total_bayar = mysqli_fetch_assoc(mysqli_query($koneksi, 
    "SELECT SUM(jumlah) as total FROM pembayaran WHERE status = 'lunas'"))['total'];

// Total jadwal aktif
$total_jadwal = mysqli_fetch_assoc(mysqli_query($koneksi, 
    "SELECT COUNT(*) as total FROM jadwal"))['total'];

// ============================================================
// Data untuk tabel absensi terbaru
// ============================================================
$absensi_terbaru = mysqli_query($koneksi, "
    SELECT a.*, m.nama as nama_mhs, m.nim, j.mata_kuliah
    FROM absensi a
    JOIN mahasiswa m ON a.mahasiswa_id = m.id
    LEFT JOIN jadwal j ON a.jadwal_id = j.id
    ORDER BY a.created_at DESC
    LIMIT 6
");

// ============================================================
// Data pengumuman terbaru
// ============================================================
$pengumuman_terbaru = mysqli_query($koneksi, "
    SELECT * FROM pengumuman 
    ORDER BY tanggal DESC 
    LIMIT 4
");

require_once '../includes/header_admin.php';
?>

<!-- ============================================================ -->
<!-- HALAMAN DASHBOARD                                            -->
<!-- ============================================================ -->

<style>
    /* Dashboard Specific Styles */

    /* Welcome Banner */
    .welcome-banner {
        background: linear-gradient(135deg, #4f46e5 0%, #6366f1 40%, #818cf8 70%, #06b6d4 100%);
        background-size: 300% 300%;
        animation: gradient-shift 8s ease infinite;
        border-radius: var(--radius-xl);
        padding: 32px 36px;
        color: white;
        position: relative;
        overflow: hidden;
        margin-bottom: 28px;
    }

    .welcome-banner::before {
        content: '';
        position: absolute;
        top: -50%; right: -10%;
        width: 400px; height: 400px;
        border-radius: 50%;
        background: rgba(255,255,255,0.06);
    }

    .welcome-banner::after {
        content: '';
        position: absolute;
        bottom: -60%; left: 20%;
        width: 300px; height: 300px;
        border-radius: 50%;
        background: rgba(255,255,255,0.04);
    }

    .welcome-banner h3 {
        font-size: 26px;
        font-weight: 800;
        margin: 0 0 6px;
        letter-spacing: -0.5px;
        position: relative;
        z-index: 1;
    }

    .welcome-banner p {
        font-size: 14.5px;
        opacity: 0.9;
        margin: 0;
        font-weight: 400;
        position: relative;
        z-index: 1;
    }

    .welcome-banner .welcome-icon {
        position: absolute;
        right: 40px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 80px;
        opacity: 0.12;
        z-index: 0;
    }

    .welcome-date {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255,255,255,0.15);
        backdrop-filter: blur(10px);
        padding: 6px 14px;
        border-radius: 50px;
        font-size: 12px;
        font-weight: 600;
        margin-top: 14px;
        border: 1px solid rgba(255,255,255,0.15);
        position: relative;
        z-index: 1;
    }

    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 20px;
        margin-bottom: 28px;
    }

    @media (max-width: 1400px) {
        .stats-grid { grid-template-columns: repeat(3, 1fr); }
    }

    @media (max-width: 768px) {
        .stats-grid { grid-template-columns: repeat(2, 1fr); }
    }

    @media (max-width: 480px) {
        .stats-grid { grid-template-columns: 1fr; }
    }

    /* Dashboard Cards */
    .dashboard-card {
        border-radius: var(--radius-lg);
        background: #fff;
        box-shadow: var(--shadow-sm);
        overflow: hidden;
        transition: all var(--transition-base);
        border: 1px solid rgba(0,0,0,0.03);
    }

    .dashboard-card:hover {
        box-shadow: var(--shadow-lg);
        border-color: rgba(99, 102, 241, 0.1);
    }

    .dashboard-card-header {
        padding: 20px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid #f1f5f9;
    }

    .dashboard-card-header-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
    }

    .dashboard-card-header-title .icon-wrap {
        width: 36px; height: 36px;
        border-radius: var(--radius-sm);
        display: flex; align-items: center; justify-content: center;
        font-size: 16px;
    }

    .icon-wrap-blue {
        background: var(--primary-50);
        color: var(--primary-600);
    }

    .icon-wrap-amber {
        background: #fef3c7;
        color: #d97706;
    }

    /* Pengumuman Item */
    .pengumuman-item {
        display: flex;
        gap: 14px;
        padding: 16px 0;
        border-bottom: 1px solid #f8fafc;
        transition: all var(--transition-fast);
    }

    .pengumuman-item:last-child {
        border-bottom: none;
    }

    .pengumuman-item:hover {
        background: var(--primary-50);
        margin: 0 -24px;
        padding-left: 24px;
        padding-right: 24px;
        border-radius: var(--radius-sm);
    }

    .pengumuman-icon {
        width: 42px; height: 42px;
        border-radius: var(--radius-sm);
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
        font-size: 16px;
    }

    .pengumuman-icon-akademik { background: var(--primary-50); color: var(--primary-600); }
    .pengumuman-icon-keuangan { background: #d1fae5; color: #059669; }
    .pengumuman-icon-kegiatan { background: #fef3c7; color: #d97706; }
    .pengumuman-icon-umum { background: #f1f5f9; color: #475569; }

    .pengumuman-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #0f172a;
        margin-bottom: 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 260px;
    }

    .pengumuman-meta {
        font-size: 12px;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .pengumuman-kategori {
        font-size: 10px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 4px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .kat-akademik { background: var(--primary-50); color: var(--primary-600); }
    .kat-keuangan { background: #d1fae5; color: #059669; }
    .kat-kegiatan { background: #fef3c7; color: #92400e; }
    .kat-umum { background: #f1f5f9; color: #475569; }

    /* Quick Action Cards */
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-top: 28px;
    }

    @media (max-width: 1200px) {
        .quick-actions { grid-template-columns: repeat(2, 1fr); }
    }

    @media (max-width: 480px) {
        .quick-actions { grid-template-columns: 1fr; }
    }

    .quick-action-card {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px 20px;
        background: #fff;
        border-radius: var(--radius-md);
        border: 1px solid #f1f5f9;
        text-decoration: none;
        color: #1e293b;
        transition: all var(--transition-base);
        box-shadow: var(--shadow-sm);
    }

    .quick-action-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-lg);
        border-color: var(--primary-200);
        color: #1e293b;
    }

    .quick-action-icon {
        width: 44px; height: 44px;
        border-radius: var(--radius-sm);
        display: flex; align-items: center; justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .qa-icon-blue { background: linear-gradient(135deg, #eef2ff, #e0e7ff); color: var(--primary-600); }
    .qa-icon-green { background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #059669; }
    .qa-icon-amber { background: linear-gradient(135deg, #fef3c7, #fde68a); color: #d97706; }
    .qa-icon-purple { background: linear-gradient(135deg, #ede9fe, #ddd6fe); color: #7c3aed; }

    .quick-action-text {
        font-size: 13px;
        font-weight: 600;
    }

    .quick-action-sub {
        font-size: 11px;
        color: #94a3b8;
        font-weight: 400;
        margin-top: 1px;
    }

    /* Empty state */
    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #94a3b8;
    }

    .empty-state i {
        font-size: 40px;
        margin-bottom: 12px;
        opacity: 0.4;
    }
</style>

<!-- Welcome Banner -->
<div class="welcome-banner animate-in">
    <div class="welcome-icon">
        <i class="bi bi-mortarboard-fill"></i>
    </div>
    <h3>👋 Selamat datang, <?= htmlspecialchars($_SESSION['nama']) ?>!</h3>
    <p>Berikut ringkasan data kampus Anda hari ini. Pastikan semuanya berjalan dengan baik.</p>
    <div class="welcome-date">
        <i class="bi bi-calendar3"></i>
        <?= date('l, d F Y') ?>
    </div>
</div>

<!-- ============================================================ -->
<!-- STATISTIK CARDS                                              -->
<!-- ============================================================ -->
<div class="stats-grid">
    <div class="stat-card stat-blue animate-in animate-in-1">
        <div class="stat-card-icon">
            <i class="bi bi-people-fill"></i>
        </div>
        <div class="stat-card-value"><?= $total_mhs ?></div>
        <div class="stat-card-label">Total Mahasiswa</div>
    </div>

    <div class="stat-card stat-green animate-in animate-in-2">
        <div class="stat-card-icon">
            <i class="bi bi-person-badge-fill"></i>
        </div>
        <div class="stat-card-value"><?= $total_dosen ?></div>
        <div class="stat-card-label">Total Dosen</div>
    </div>

    <div class="stat-card stat-orange animate-in animate-in-3">
        <div class="stat-card-icon">
            <i class="bi bi-check2-square"></i>
        </div>
        <div class="stat-card-value"><?= $total_absensi_hari_ini ?></div>
        <div class="stat-card-label">Absensi Hari Ini</div>
    </div>

    <div class="stat-card stat-purple animate-in animate-in-4">
        <div class="stat-card-icon">
            <i class="bi bi-p-square-fill"></i>
        </div>
        <div class="stat-card-value"><?= $total_parkir ?></div>
        <div class="stat-card-label">Kendaraan Parkir</div>
    </div>

    <div class="stat-card stat-red animate-in animate-in-5">
        <div class="stat-card-icon">
            <i class="bi bi-credit-card-fill"></i>
        </div>
        <div class="stat-card-value" style="font-size: 22px; margin-top: 6px; letter-spacing: -0.5px;"><?= formatRupiah($total_bayar ?? 0) ?></div>
        <div class="stat-card-label">Total Pembayaran Lunas</div>
    </div>
</div>

<!-- ============================================================ -->
<!-- TABEL ABSENSI + PENGUMUMAN                                   -->
<!-- ============================================================ -->
<div class="row g-4">
    <!-- Tabel Absensi Terbaru -->
    <div class="col-lg-7">
        <div class="dashboard-card animate-in" style="animation-delay: 0.3s;">
            <div class="dashboard-card-header">
                <div class="dashboard-card-header-title">
                    <div class="icon-wrap icon-wrap-blue">
                        <i class="bi bi-check2-square"></i>
                    </div>
                    Absensi Terbaru
                </div>
                <a href="absensi.php" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-arrow-right me-1"></i>Lihat Semua
                </a>
            </div>
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Mahasiswa</th>
                                <th>Mata Kuliah</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $has_rows = false;
                            while ($row = mysqli_fetch_assoc($absensi_terbaru)): 
                                $has_rows = true;
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div style="width: 36px; height: 36px; background: linear-gradient(135deg, var(--primary-100), var(--primary-50)); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 700; color: var(--primary-600); font-size: 13px; flex-shrink: 0;">
                                            <?= strtoupper(substr($row['nama_mhs'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 600; font-size: 13px; color: #0f172a;"><?= htmlspecialchars($row['nama_mhs']) ?></div>
                                            <div style="font-size: 11px; color: #94a3b8; font-weight: 500;"><?= $row['nim'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-size: 13px; color: #334155;"><?= htmlspecialchars($row['mata_kuliah'] ?? '-') ?></span>
                                </td>
                                <td>
                                    <span style="font-size: 13px; color: #64748b;">
                                        <i class="bi bi-calendar3 me-1" style="font-size: 11px;"></i>
                                        <?= date('d M Y', strtotime($row['tanggal'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $badge = ['hadir' => 'success', 'izin' => 'warning', 'alpa' => 'danger'];
                                    $status_class = $badge[$row['status']] ?? 'secondary';
                                    $icons = ['hadir' => 'check-circle', 'izin' => 'info-circle', 'alpa' => 'x-circle'];
                                    $icon = $icons[$row['status']] ?? 'question-circle';
                                    ?>
                                    <span class="badge bg-<?= $status_class ?>">
                                        <i class="bi bi-<?= $icon ?> me-1"></i><?= ucfirst($row['status']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if (!$has_rows): ?>
                            <tr>
                                <td colspan="4">
                                    <div class="empty-state">
                                        <i class="bi bi-inbox d-block"></i>
                                        <span style="font-size: 13px;">Belum ada data absensi hari ini</span>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Pengumuman Terbaru -->
    <div class="col-lg-5">
        <div class="dashboard-card animate-in" style="animation-delay: 0.35s;">
            <div class="dashboard-card-header">
                <div class="dashboard-card-header-title">
                    <div class="icon-wrap icon-wrap-amber">
                        <i class="bi bi-megaphone-fill"></i>
                    </div>
                    Pengumuman
                </div>
                <a href="pengumuman.php" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-gear me-1"></i>Kelola
                </a>
            </div>
            <div style="padding: 8px 24px 16px;">
                <?php 
                $has_pengumuman = false;
                while ($peng = mysqli_fetch_assoc($pengumuman_terbaru)): 
                    $has_pengumuman = true;
                    $kat = $peng['kategori'] ?? 'umum';
                    $kat_icons = [
                        'akademik' => 'mortarboard',
                        'keuangan' => 'wallet2',
                        'kegiatan' => 'calendar-event',
                        'umum' => 'info-circle'
                    ];
                    $icon = $kat_icons[$kat] ?? 'info-circle';
                ?>
                <div class="pengumuman-item">
                    <div class="pengumuman-icon pengumuman-icon-<?= $kat ?>">
                        <i class="bi bi-<?= $icon ?>"></i>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div class="pengumuman-title"><?= htmlspecialchars($peng['judul']) ?></div>
                        <div class="pengumuman-meta">
                            <i class="bi bi-clock" style="font-size: 10px;"></i>
                            <?= date('d M Y', strtotime($peng['tanggal'])) ?>
                            <span class="pengumuman-kategori kat-<?= $kat ?>"><?= $kat ?></span>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php if (!$has_pengumuman): ?>
                <div class="empty-state">
                    <i class="bi bi-megaphone d-block"></i>
                    <span style="font-size: 13px;">Belum ada pengumuman</span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- QUICK ACTIONS                                                -->
<!-- ============================================================ -->
<div class="quick-actions animate-in" style="animation-delay: 0.4s;">
    <a href="mahasiswa.php" class="quick-action-card">
        <div class="quick-action-icon qa-icon-blue">
            <i class="bi bi-person-plus-fill"></i>
        </div>
        <div>
            <div class="quick-action-text">Tambah Mahasiswa</div>
            <div class="quick-action-sub">Data akademik baru</div>
        </div>
    </a>
    <a href="jadwal.php" class="quick-action-card">
        <div class="quick-action-icon qa-icon-green">
            <i class="bi bi-calendar-plus"></i>
        </div>
        <div>
            <div class="quick-action-text">Kelola Jadwal</div>
            <div class="quick-action-sub">Atur mata kuliah</div>
        </div>
    </a>
    <a href="absensi.php" class="quick-action-card">
        <div class="quick-action-icon qa-icon-amber">
            <i class="bi bi-clipboard-check"></i>
        </div>
        <div>
            <div class="quick-action-text">Rekap Absensi</div>
            <div class="quick-action-sub">Lihat kehadiran</div>
        </div>
    </a>
    <a href="pembayaran.php" class="quick-action-card">
        <div class="quick-action-icon qa-icon-purple">
            <i class="bi bi-receipt"></i>
        </div>
        <div>
            <div class="quick-action-text">Cek Pembayaran</div>
            <div class="quick-action-sub">Status keuangan</div>
        </div>
    </a>
</div>

<?php require_once '../includes/footer.php'; ?>