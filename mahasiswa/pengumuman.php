<?php
// ============================================================
// File: mahasiswa/pengumuman.php
// Deskripsi: Halaman pengumuman untuk Mahasiswa (View-Only)
// ============================================================

session_start();
require_once '../includes/config.php';

/** @var mysqli $koneksi */
cekLogin();
cekMahasiswa();

$judul_halaman = "Pengumuman";

// Ambil data pengumuman terurut dari yang terbaru
$query = "SELECT * FROM pengumuman ORDER BY tanggal DESC";
$result = mysqli_query($koneksi, $query);

require_once '../includes/header_mahasiswa.php';
?>

<div class="page-header d-flex justify-content-between align-items-center mb-4 animate-in">
    <div>
        <h1 class="page-title"><i class="bi bi-megaphone-fill text-warning me-2"></i>Pengumuman Kampus</h1>
        <p class="text-muted mb-0">Informasi dan pengumuman terbaru seputar kegiatan akademik dan kampus.</p>
    </div>
</div>

<div class="row g-4 animate-in" style="animation-delay: 0.1s;">
    <?php 
    if (mysqli_num_rows($result) > 0) {
        $delay = 1;
        while ($row = mysqli_fetch_assoc($result)) {
            $kategori = htmlspecialchars($row['kategori']);
            
            // Tentukan style badge & icon berdasarkan kategori
            $badge_class = 'bg-secondary';
            $icon_class = 'bi-megaphone-fill';
            
            switch ($kategori) {
                case 'akademik':
                    $badge_class = 'bg-primary-light text-primary';
                    $icon_class = 'bi-mortarboard-fill';
                    break;
                case 'keuangan':
                    $badge_class = 'bg-success-light text-success';
                    $icon_class = 'bi-credit-card-fill';
                    break;
                case 'kegiatan':
                    $badge_class = 'bg-warning-light text-warning';
                    $icon_class = 'bi-calendar-event-fill';
                    break;
                case 'umum':
                    $badge_class = 'bg-secondary-light text-secondary';
                    $icon_class = 'bi-info-circle-fill';
                    break;
            }
            
            // Truncate isi pengumuman
            $isi = $row['isi'];
            $isi_truncated = (strlen($isi) > 180) ? substr($isi, 0, 180) . '...' : $isi;
            ?>
            <div class="col-md-6 col-lg-4 animate-in" style="animation-delay: <?= 0.1 + ($delay++ * 0.05) ?>s;">
                <div class="card border-0 shadow-sm h-100 transition-base card-hover">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge <?= $badge_class ?> text-capitalize px-3 py-2 fw-semibold">
                                <i class="bi <?= $icon_class ?> me-1"></i><?= $kategori ?>
                            </span>
                            <small class="text-muted">
                                <i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($row['tanggal'])) ?>
                            </small>
                        </div>
                        
                        <h5 class="card-title fw-bold text-dark mb-2"><?= htmlspecialchars($row['judul']) ?></h5>
                        
                        <p class="card-text text-secondary mb-4 flex-grow-1" style="font-size: 13.5px; line-height: 1.6;">
                            <?= htmlspecialchars($isi_truncated) ?>
                        </p>
                        
                        <div>
                            <button type="button" class="btn btn-sm btn-warning text-dark w-100 fw-semibold" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#modalPengumuman_<?= $row['id'] ?>">
                                <i class="bi bi-envelope-open me-1"></i>Baca Selengkapnya
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Detail Pengumuman -->
            <div class="modal fade" id="modalPengumuman_<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
                        <div class="modal-header border-0 pb-0">
                            <span class="badge <?= $badge_class ?> text-capitalize px-3 py-2 fw-semibold">
                                <i class="bi <?= $icon_class ?> me-1"></i><?= $kategori ?>
                            </span>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body pt-3 px-4">
                            <div class="mb-3">
                                <small class="text-muted"><i class="bi bi-calendar3 me-1"></i>Diposting pada <?= date('l, d F Y', strtotime($row['tanggal'])) ?></small>
                            </div>
                            <h4 class="modal-title fw-bold text-dark mb-3"><?= htmlspecialchars($row['judul']) ?></h4>
                            <div class="text-secondary" style="font-size: 14.5px; line-height: 1.7; white-space: pre-line;">
                                <?= htmlspecialchars($row['isi']) ?>
                            </div>
                        </div>
                        <div class="modal-footer border-0 pt-0 px-4 pb-4">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        }
    } else {
        ?>
        <div class="col-12 text-center py-5 text-muted">
            <i class="bi bi-megaphone fs-1 d-block mb-3 opacity-30"></i>
            <span class="fw-medium">Belum ada pengumuman kampus yang diposting.</span>
        </div>
        <?php
    }
    ?>
</div>

<?php require_once '../includes/footer.php'; ?>
