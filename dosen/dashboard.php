<?php
// ============================================================
// File: dosen/dashboard.php
// Deskripsi: Dashboard utama dosen
// ============================================================

session_start();
require_once '../includes/config.php';

/** @var mysqli $koneksi */
cekLogin();
cekDosen();

$judul_halaman = "Dashboard";
$dosen_id = getDosenId();

if (!$dosen_id) {
    die("<div class='container mt-5'><div class='alert alert-danger'>ID Dosen Anda tidak ditemukan dalam sistem. Hubungi Admin.</div></div>");
}

$query_total_mk = "SELECT COUNT(*) as total FROM jadwal WHERE dosen_id = $dosen_id";
$total_mk = mysqli_fetch_assoc(mysqli_query($koneksi, $query_total_mk))['total'] ?? 0;

$hari_indo = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
$hari_ini = $hari_indo[date('N')];

$query_jadwal_hari_ini_count = "SELECT COUNT(*) as total FROM jadwal WHERE dosen_id = $dosen_id AND hari = '$hari_ini'";
$jadwal_hari_ini_count = mysqli_fetch_assoc(mysqli_query($koneksi, $query_jadwal_hari_ini_count))['total'] ?? 0;

$query_total_mhs = "SELECT COUNT(DISTINCT m.id) as total FROM mahasiswa m JOIN jadwal j ON m.prodi = j.prodi WHERE j.dosen_id = $dosen_id";
$total_mhs = mysqli_fetch_assoc(mysqli_query($koneksi, $query_total_mhs))['total'] ?? 0;

$query_jadwal = "SELECT * FROM jadwal WHERE dosen_id = $dosen_id AND hari = '$hari_ini' ORDER BY jam_mulai ASC";
$result_jadwal = mysqli_query($koneksi, $query_jadwal);

$query_pengumuman = "SELECT * FROM pengumuman ORDER BY tanggal DESC LIMIT 3";
$result_pengumuman = mysqli_query($koneksi, $query_pengumuman);

require_once '../includes/header_dosen.php';
?>

<style>
    .faculty-hero {
        display: grid;
        grid-template-columns: 1.1fr .9fr;
        gap: 24px;
        margin-bottom: 32px;
    }

    .faculty-brief {
        position: relative;
        overflow: hidden;
        min-height: 280px;
        padding: 40px;
        border: 1px solid #1e2c31;
        border-radius: 20px;
        background: #000;
        color: #fff;
    }

    .faculty-brief::before {
        content: '';
        position: absolute;
        inset: 0;
        opacity: .28;
        background-image:
            linear-gradient(rgba(255,255,255,.12) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255,255,255,.12) 1px, transparent 1px);
        background-size: 48px 48px;
    }

    .faculty-brief > * { position: relative; z-index: 1; }

    .faculty-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        border: 1px solid rgba(255,255,255,.18);
        border-radius: 999px;
        color: rgba(255,255,255,.72);
        font-size: 12px;
        letter-spacing: .16em;
        text-transform: uppercase;
        margin-bottom: 28px;
    }

    .faculty-title {
        max-width: 760px;
        font-size: clamp(42px, 5vw, 72px);
        line-height: 1;
        font-weight: 330;
        letter-spacing: .035em;
        margin: 0;
    }

    .faculty-title span { color: #c1fbd4; }

    .faculty-copy {
        max-width: 620px;
        margin: 24px 0 0;
        color: rgba(255,255,255,.68);
        font-size: 16px;
        line-height: 1.8;
    }

    .faculty-panel,
    .metric-card,
    .editorial-card {
        border: 1px solid #e4e4e7;
        background: #fff;
        box-shadow: 0 8px 8px rgba(0,0,0,.05), 0 2px 2px rgba(0,0,0,.04);
    }

    .faculty-panel {
        border-radius: 20px;
        padding: 28px;
    }

    .faculty-panel-label,
    .metric-label {
        color: #71717a;
        font-size: 12px;
        font-weight: 650;
        letter-spacing: .14em;
        text-transform: uppercase;
    }

    .faculty-today {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 18px 0;
        border-bottom: 1px solid #e4e4e7;
    }

    .faculty-today:last-child { border-bottom: 0; }
    .faculty-today strong { display: block; color: #000; font-size: 15px; font-weight: 650; }
    .faculty-today span { color: #71717a; font-size: 13px; }

    .metric-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 32px;
    }

    .metric-card {
        border-radius: 16px;
        padding: 24px;
        min-height: 170px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .metric-card.is-featured { background: #c1fbd4; border-color: #b4efc6; }
    .metric-value { font-size: 56px; line-height: 1; font-weight: 330; letter-spacing: .02em; color: #000; }
    .metric-footnote { color: #71717a; font-size: 13px; line-height: 1.5; }

    .content-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(320px, .65fr);
        gap: 24px;
    }

    .editorial-card { border-radius: 16px; overflow: hidden; }

    .editorial-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 22px 24px;
        border-bottom: 1px solid #e4e4e7;
    }

    .editorial-card-title { margin: 0; color: #000; font-size: 20px; font-weight: 500; letter-spacing: .02em; }
    .editorial-card-subtitle { margin: 4px 0 0; color: #71717a; font-size: 13px; }

    .link-pill,
    .action-pill,
    .soft-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 999px;
        font-weight: 650;
        text-decoration: none;
        white-space: nowrap;
    }

    .link-pill,
    .action-pill { min-height: 38px; padding: 8px 14px; font-size: 13px; }
    .link-pill { border: 1px solid #000; color: #000; background: #fff; }
    .action-pill { border: 1px solid #000; color: #fff; background: #000; }
    .soft-pill { padding: 6px 10px; background: #fbfbf5; border: 1px solid #e4e4e7; color: #3f3f46; font-size: 12px; }

    .schedule-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .schedule-table th { padding: 14px 24px; color: #71717a; background: #fbfbf5; border-bottom: 1px solid #e4e4e7; font-size: 11px; font-weight: 650; letter-spacing: .12em; text-transform: uppercase; }
    .schedule-table td { padding: 18px 24px; border-bottom: 1px solid #e4e4e7; color: #27272a; vertical-align: middle; }
    .subject-title { font-weight: 650; color: #000; }

    .announcement-list { padding: 8px 24px; }
    .announcement-item { padding: 18px 0; border-bottom: 1px solid #e4e4e7; }
    .announcement-item:last-child { border-bottom: 0; }
    .announcement-title { color: #000; font-size: 14px; font-weight: 650; line-height: 1.45; margin-bottom: 10px; }
    .announcement-meta { display: flex; flex-wrap: wrap; gap: 8px; color: #71717a; font-size: 12px; }

    .empty-state { padding: 48px 24px; text-align: center; color: #71717a; }
    .empty-state i { display: block; margin-bottom: 14px; color: #a1a1aa; font-size: 34px; }

    @media (max-width: 1100px) {
        .faculty-hero,
        .content-grid { grid-template-columns: 1fr; }
        .metric-grid { grid-template-columns: 1fr; }
    }
</style>

<section class="faculty-hero">
    <div class="faculty-brief animate-in">
        <div class="faculty-eyebrow">
            <i class="bi bi-mortarboard-fill"></i>
            Portal Dosen
        </div>
        <h1 class="faculty-title">Ruang ajar yang <span>lebih tertata</span>.</h1>
        <p class="faculty-copy">Pantau jadwal mengajar hari ini, buka presensi kelas, dan ikuti pengumuman kampus dari satu panel yang bersih.</p>
    </div>

    <aside class="faculty-panel animate-in animate-in-1">
        <div class="faculty-panel-label">Ringkasan hari ini</div>
        <div class="faculty-today">
            <div>
                <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong>
                <span>Dosen aktif Smart Campus</span>
            </div>
            <span class="soft-pill"><i class="bi bi-person-check"></i>Dosen</span>
        </div>
        <div class="faculty-today">
            <div>
                <strong><?= $hari_ini ?></strong>
                <span><?= date('d F Y') ?></span>
            </div>
            <span class="soft-pill"><i class="bi bi-calendar3"></i>Hari ini</span>
        </div>
        <div class="faculty-today">
            <div>
                <strong><?= $jadwal_hari_ini_count ?> agenda</strong>
                <span>Jadwal mengajar terdaftar</span>
            </div>
            <a href="jadwal.php" class="link-pill">Jadwal</a>
        </div>
    </aside>
</section>

<section class="metric-grid" aria-label="Statistik dosen">
    <article class="metric-card is-featured animate-in animate-in-1">
        <div class="metric-label">Mata kuliah diampu</div>
        <div class="metric-value"><?= $total_mk ?></div>
        <div class="metric-footnote">Kelas aktif yang terhubung dengan akun dosen Anda.</div>
    </article>
    <article class="metric-card animate-in animate-in-2">
        <div class="metric-label">Jadwal hari ini</div>
        <div class="metric-value"><?= $jadwal_hari_ini_count ?></div>
        <div class="metric-footnote">Agenda mengajar untuk <?= $hari_ini ?>.</div>
    </article>
    <article class="metric-card animate-in animate-in-3">
        <div class="metric-label">Mahasiswa terkait</div>
        <div class="metric-value"><?= $total_mhs ?></div>
        <div class="metric-footnote">Mahasiswa pada program studi yang Anda ampu.</div>
    </article>
</section>

<section class="content-grid">
    <article class="editorial-card animate-in" style="animation-delay: 0.3s;">
        <header class="editorial-card-header">
            <div>
                <h2 class="editorial-card-title">Jadwal mengajar hari ini</h2>
                <p class="editorial-card-subtitle"><?= $hari_ini ?>, <?= date('d F Y') ?></p>
            </div>
            <a href="jadwal.php" class="link-pill"><i class="bi bi-arrow-right"></i>Lihat semua</a>
        </header>
        <div class="table-responsive">
            <table class="schedule-table">
                <thead>
                    <tr>
                        <th>Mata Kuliah</th>
                        <th>Jam</th>
                        <th>Ruang</th>
                        <th>Prodi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $has_rows = false;
                    if (mysqli_num_rows($result_jadwal) > 0) {
                        $has_rows = true;
                        while ($row = mysqli_fetch_assoc($result_jadwal)) {
                            ?>
                            <tr>
                                <td><div class="subject-title"><?= htmlspecialchars($row['mata_kuliah']) ?></div></td>
                                <td><?= date('H:i', strtotime($row['jam_mulai'])) ?>—<?= date('H:i', strtotime($row['jam_selesai'])) ?></td>
                                <td><span class="soft-pill"><i class="bi bi-door-closed"></i><?= htmlspecialchars($row['ruangan']) ?></span></td>
                                <td><span class="soft-pill"><?= htmlspecialchars($row['prodi']) ?></span></td>
                                <td>
                                    <a href="absensi.php?jadwal_id=<?= $row['id'] ?>" class="action-pill">
                                        <i class="bi bi-clipboard-check"></i>Presensi
                                    </a>
                                </td>
                            </tr>
                            <?php
                        }
                    }
                    if (!$has_rows) {
                        ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <i class="bi bi-calendar-x"></i>
                                    <p class="mb-0 fw-medium">Tidak ada jadwal mengajar untuk hari ini.</p>
                                </div>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="editorial-card animate-in" style="animation-delay: 0.4s;">
        <header class="editorial-card-header">
            <div>
                <h2 class="editorial-card-title">Pengumuman terbaru</h2>
                <p class="editorial-card-subtitle">Informasi kampus terakhir</p>
            </div>
            <a href="pengumuman.php" class="link-pill">Semua</a>
        </header>
        <div class="announcement-list">
            <?php
            if (mysqli_num_rows($result_pengumuman) > 0) {
                while ($peng = mysqli_fetch_assoc($result_pengumuman)) {
                    $kategori = htmlspecialchars($peng['kategori']);
                    ?>
                    <div class="announcement-item">
                        <div class="announcement-title" title="<?= htmlspecialchars($peng['judul']) ?>"><?= htmlspecialchars($peng['judul']) ?></div>
                        <div class="announcement-meta">
                            <span class="soft-pill"><?= $kategori ?></span>
                            <span class="soft-pill"><i class="bi bi-calendar3"></i><?= date('d M Y', strtotime($peng['tanggal'])) ?></span>
                        </div>
                    </div>
                    <?php
                }
            } else {
                ?>
                <div class="empty-state">
                    <i class="bi bi-megaphone"></i>
                    <p class="mb-0 fw-medium">Tidak ada pengumuman.</p>
                </div>
                <?php
            }
            ?>
        </div>
    </article>
</section>

<?php require_once '../includes/footer.php'; ?>
