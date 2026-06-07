<?php
// ============================================================
// File: mahasiswa/dashboard.php
// Deskripsi: Dashboard utama mahasiswa
// ============================================================

session_start();
require_once '../includes/config.php';

/** @var mysqli $koneksi */
cekLogin();
cekMahasiswa();

$judul_halaman = "Dashboard";
$mhs_info = getMahasiswaId();

if (!$mhs_info) {
    die("<div class='container mt-5'><div class='alert alert-danger'>ID Mahasiswa Anda tidak ditemukan dalam sistem. Hubungi Admin.</div></div>");
}

$mhs_id = (int)$mhs_info['id'];
$nim = $mhs_info['nim'];
$prodi = $mhs_info['prodi'];
$semester = $mhs_info['semester'];

$query_hadir = "SELECT COUNT(*) as total FROM absensi WHERE mahasiswa_id = $mhs_id AND status = 'hadir'";
$total_hadir = mysqli_fetch_assoc(mysqli_query($koneksi, $query_hadir))['total'] ?? 0;

$query_izin = "SELECT COUNT(*) as total FROM absensi WHERE mahasiswa_id = $mhs_id AND status = 'izin'";
$total_izin = mysqli_fetch_assoc(mysqli_query($koneksi, $query_izin))['total'] ?? 0;

$query_alpa = "SELECT COUNT(*) as total FROM absensi WHERE mahasiswa_id = $mhs_id AND status = 'alpa'";
$total_alpa = mysqli_fetch_assoc(mysqli_query($koneksi, $query_alpa))['total'] ?? 0;

$query_tagihan = "SELECT COUNT(*) as total FROM pembayaran WHERE mahasiswa_id = $mhs_id AND status = 'belum_lunas'";
$total_tagihan_belum_lunas = mysqli_fetch_assoc(mysqli_query($koneksi, $query_tagihan))['total'] ?? 0;

$hari_indo = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
$hari_ini = $hari_indo[date('N')];

$query_jadwal = "SELECT j.*, d.nama as nama_dosen
                 FROM jadwal j
                 LEFT JOIN dosen d ON j.dosen_id = d.id
                 WHERE j.prodi = '$prodi' AND j.hari = '$hari_ini'
                 ORDER BY j.jam_mulai ASC";
$result_jadwal = mysqli_query($koneksi, $query_jadwal);

$query_pengumuman = "SELECT * FROM pengumuman ORDER BY tanggal DESC LIMIT 3";
$result_pengumuman = mysqli_query($koneksi, $query_pengumuman);

require_once '../includes/header_mahasiswa.php';
?>

<style>
    .student-hero {
        display: grid;
        grid-template-columns: 1.1fr .9fr;
        gap: 24px;
        margin-bottom: 32px;
    }

    .student-brief {
        position: relative;
        overflow: hidden;
        min-height: 280px;
        padding: 40px;
        border: 1px solid #1e2c31;
        border-radius: 20px;
        background: #000;
        color: #fff;
    }

    .student-brief::before {
        content: '';
        position: absolute;
        inset: 0;
        opacity: .28;
        background-image:
            linear-gradient(rgba(255,255,255,.12) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255,255,255,.12) 1px, transparent 1px);
        background-size: 48px 48px;
    }

    .student-brief > * { position: relative; z-index: 1; }

    .student-eyebrow {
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

    .student-title {
        max-width: 780px;
        font-size: clamp(42px, 5vw, 72px);
        line-height: 1;
        font-weight: 330;
        letter-spacing: .035em;
        margin: 0;
    }

    .student-title span { color: #c1fbd4; }

    .student-copy {
        max-width: 620px;
        margin: 24px 0 0;
        color: rgba(255,255,255,.68);
        font-size: 16px;
        line-height: 1.8;
    }

    .student-panel,
    .metric-card,
    .editorial-card {
        border: 1px solid #e4e4e7;
        background: #fff;
        box-shadow: 0 8px 8px rgba(0,0,0,.05), 0 2px 2px rgba(0,0,0,.04);
    }

    .student-panel {
        border-radius: 20px;
        padding: 28px;
    }

    .student-panel-label,
    .metric-label {
        color: #71717a;
        font-size: 12px;
        font-weight: 650;
        letter-spacing: .14em;
        text-transform: uppercase;
    }

    .student-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 18px 0;
        border-bottom: 1px solid #e4e4e7;
    }

    .student-row:last-child { border-bottom: 0; }
    .student-row strong { display: block; color: #000; font-size: 15px; font-weight: 650; }
    .student-row span { color: #71717a; font-size: 13px; }

    .metric-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 32px;
    }

    .metric-card {
        border-radius: 16px;
        padding: 24px;
        min-height: 160px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .metric-card.is-featured { background: #c1fbd4; border-color: #b4efc6; }
    .metric-value { font-size: 52px; line-height: 1; font-weight: 330; letter-spacing: .02em; color: #000; }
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
    .soft-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 999px;
        font-weight: 650;
        text-decoration: none;
        white-space: nowrap;
    }

    .link-pill { min-height: 38px; padding: 8px 14px; border: 1px solid #000; color: #000; background: #fff; font-size: 13px; }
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

    @media (max-width: 1200px) {
        .student-hero,
        .content-grid { grid-template-columns: 1fr; }
        .metric-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 640px) {
        .metric-grid { grid-template-columns: 1fr; }
    }
</style>

<section class="student-hero">
    <div class="student-brief animate-in">
        <div class="student-eyebrow">
            <i class="bi bi-mortarboard-fill"></i>
            Portal Mahasiswa
        </div>
        <h1 class="student-title">Hari kuliah yang <span>lebih jelas</span>.</h1>
        <p class="student-copy">Lihat jadwal hari ini, pantau kehadiran, cek tagihan UKT, dan baca pengumuman kampus tanpa tampilan yang berisik.</p>
    </div>

    <aside class="student-panel animate-in animate-in-1">
        <div class="student-panel-label">Identitas akademik</div>
        <div class="student-row">
            <div>
                <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong>
                <span><?= htmlspecialchars($nim) ?></span>
            </div>
            <span class="soft-pill"><i class="bi bi-person-check"></i>Aktif</span>
        </div>
        <div class="student-row">
            <div>
                <strong><?= htmlspecialchars($prodi) ?></strong>
                <span>Program studi</span>
            </div>
            <span class="soft-pill">Semester <?= htmlspecialchars($semester) ?></span>
        </div>
        <div class="student-row">
            <div>
                <strong><?= $hari_ini ?></strong>
                <span><?= date('d F Y') ?></span>
            </div>
            <a href="jadwal.php" class="link-pill">Jadwal</a>
        </div>
    </aside>
</section>

<section class="metric-grid" aria-label="Ringkasan mahasiswa">
    <article class="metric-card is-featured animate-in animate-in-1">
        <div class="metric-label">Hadir</div>
        <div class="metric-value"><?= $total_hadir ?></div>
        <div class="metric-footnote">Catatan hadir yang sudah tersimpan.</div>
    </article>
    <article class="metric-card animate-in animate-in-2">
        <div class="metric-label">Izin</div>
        <div class="metric-value"><?= $total_izin ?></div>
        <div class="metric-footnote">Kehadiran dengan status izin atau sakit.</div>
    </article>
    <article class="metric-card animate-in animate-in-3">
        <div class="metric-label">Alpa</div>
        <div class="metric-value"><?= $total_alpa ?></div>
        <div class="metric-footnote">Catatan ketidakhadiran tanpa izin.</div>
    </article>
    <article class="metric-card animate-in animate-in-4">
        <div class="metric-label">Tagihan</div>
        <div class="metric-value"><?= $total_tagihan_belum_lunas ?></div>
        <div class="metric-footnote">Tagihan UKT yang belum lunas.</div>
    </article>
</section>

<section class="content-grid">
    <article class="editorial-card animate-in" style="animation-delay: 0.3s;">
        <header class="editorial-card-header">
            <div>
                <h2 class="editorial-card-title">Jadwal kuliah hari ini</h2>
                <p class="editorial-card-subtitle"><?= $hari_ini ?>, <?= date('d F Y') ?></p>
            </div>
            <a href="jadwal.php" class="link-pill"><i class="bi bi-arrow-right"></i>Lihat semua</a>
        </header>
        <div class="table-responsive">
            <table class="schedule-table">
                <thead>
                    <tr>
                        <th>Mata Kuliah</th>
                        <th>Dosen</th>
                        <th>Jam</th>
                        <th>Ruang</th>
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
                                <td><?= htmlspecialchars($row['nama_dosen'] ?? 'Belum Ditentukan') ?></td>
                                <td><?= date('H:i', strtotime($row['jam_mulai'])) ?>—<?= date('H:i', strtotime($row['jam_selesai'])) ?></td>
                                <td><span class="soft-pill"><i class="bi bi-door-closed"></i><?= htmlspecialchars($row['ruangan']) ?></span></td>
                            </tr>
                            <?php
                        }
                    }
                    if (!$has_rows) {
                        ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <i class="bi bi-calendar-x"></i>
                                    <p class="mb-0 fw-medium">Tidak ada jadwal kuliah untuk hari ini.</p>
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
