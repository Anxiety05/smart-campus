# Lanjutan Pengembangan Smart Campus

Dokumen ini berisi kebutuhan fitur lanjutan untuk melengkapi sistem Smart Campus, terutama pada role **Admin**, **Dosen**, dan **Mahasiswa**. Fokus utama: absensi QR, tugas dan nilai, serta parkir QR tanpa karcis/e-money.

## 1. Kondisi Sistem Saat Ini

Berdasarkan struktur sistem yang sudah ada:

- Admin sudah memiliki halaman kelola mahasiswa, dosen, jadwal, absensi, parkir, pembayaran, dan pengumuman.
- Absensi sudah bisa diinput manual oleh admin dengan status `hadir`, `izin`, dan `alpa`.
- Parkir masih memakai input manual berdasarkan plat nomor, nama pemilik, dan jenis kendaraan.
- Database sudah memiliki tabel dasar: `users`, `mahasiswa`, `dosen`, `jadwal`, `absensi`, `parkir`, `pembayaran`, dan `pengumuman`.
- Role login baru mencakup `admin` dan `mahasiswa`; role `dosen` belum tersedia sebagai user login.
- Belum ada modul tugas, upload tugas, penilaian mahasiswa, absensi QR, parkir QR, atau kontrol palang otomatis.

## 2. Kekurangan yang Perlu Ditambahkan

### 2.1 Role Admin

Admin perlu mencakup seluruh monitoring dan pengelolaan sistem:

- Mengelola akun dosen sebagai user login.
- Melihat dan mengoreksi absensi QR maupun manual.
- Melihat rekap absensi per mahasiswa, kelas, mata kuliah, dosen, dan tanggal.
- Memantau tugas yang dibuat dosen dan pengumpulan tugas mahasiswa.
- Melihat data nilai mahasiswa.
- Mengelola data kendaraan mahasiswa.
- Memantau parkir masuk/keluar berbasis QR.
- Memantau status palang/gate parkir.
- Melihat log scan QR parkir dan absensi.

### 2.2 Role Dosen

Dosen perlu memiliki halaman sendiri, bukan hanya data master dari admin.

Fitur dosen yang perlu ditambahkan:

- Login dosen.
- Dashboard dosen berisi jadwal mengajar, jumlah mahasiswa, tugas aktif, dan absensi hari ini.
- Membuat sesi absensi berdasarkan jadwal/mata kuliah.
- Memproses QR absensi mahasiswa.
- Input absensi manual jika QR bermasalah.
- Menginput status `hadir`, `izin`, dan `alpa`.
- Membuat tugas untuk mahasiswa.
- Menambahkan deskripsi tugas, deadline, file lampiran, dan mata kuliah.
- Melihat daftar mahasiswa yang sudah/belum mengumpulkan tugas.
- Memberikan nilai dan feedback untuk tugas mahasiswa.
- Melihat rekap nilai mahasiswa per mata kuliah.

### 2.3 Role Mahasiswa

Mahasiswa perlu memiliki fitur aktif, bukan hanya melihat data.

Fitur mahasiswa yang perlu ditambahkan:

- Melihat jadwal kuliah.
- Melakukan absensi menggunakan QR.
- Melihat riwayat absensi sendiri.
- Melihat daftar tugas dari dosen.
- Upload tugas sesuai deadline.
- Melihat status tugas: belum dikumpulkan, sudah dikumpulkan, terlambat, sudah dinilai.
- Melihat nilai dan feedback dari dosen.
- Melihat QR parkir dari HP.
- Menggunakan QR untuk masuk dan keluar parkir.
- Melihat riwayat parkir sendiri.

## 3. Modul Absensi QR

### 3.1 Tujuan

Absensi mahasiswa dibuat lebih cepat dan valid menggunakan QR. Dosen tetap bisa input manual untuk kondisi khusus seperti izin, alpa, atau QR bermasalah.

### 3.2 Alur Absensi QR

1. Dosen login ke sistem.
2. Dosen memilih jadwal/mata kuliah.
3. Dosen membuka sesi absensi.
4. Sistem membuat QR/token absensi untuk sesi tersebut.
5. Mahasiswa melakukan absensi menggunakan QR.
6. Sistem memvalidasi mahasiswa, jadwal, waktu, dan token QR.
7. Jika valid, absensi tercatat sebagai `hadir`.
8. Dosen dapat melihat daftar mahasiswa yang sudah hadir.
9. Dosen bisa menandai mahasiswa lain sebagai `izin` atau `alpa` secara manual.
10. Admin dapat melihat dan mengoreksi rekap absensi.

### 3.3 Fitur Dosen pada Absensi

- Buat sesi absensi.
- Tampilkan QR absensi.
- Scan/proses QR mahasiswa.
- Input manual absensi.
- Pilih status: `hadir`, `izin`, `alpa`.
- Tambah keterangan absensi.
- Tutup sesi absensi.
- Lihat rekap absensi per pertemuan.

### 3.4 Fitur Mahasiswa pada Absensi

- Melihat jadwal hari ini.
- Melakukan absensi QR.
- Melihat status absensi: hadir, izin, alpa.
- Melihat riwayat absensi per mata kuliah.

### 3.5 Fitur Admin pada Absensi

- Melihat seluruh absensi.
- Filter berdasarkan tanggal, kelas/prodi, mahasiswa, dosen, dan mata kuliah.
- Koreksi absensi jika ada kesalahan.
- Export rekap absensi.
- Melihat log QR absensi.

### 3.6 Data yang Dibutuhkan

Tabel tambahan yang disarankan:

- `sesi_absensi`
  - `id`
  - `jadwal_id`
  - `dosen_id`
  - `tanggal`
  - `jam_mulai`
  - `jam_selesai`
  - `status` (`dibuka`, `ditutup`)
  - `created_at`

- `absensi_qr_tokens`
  - `id`
  - `sesi_absensi_id`
  - `token`
  - `expired_at`
  - `created_at`

Update tabel `absensi`:

- Tambahkan `sesi_absensi_id`.
- Tambahkan `metode` (`qr`, `manual`).
- Tambahkan `waktu_absen`.
- Tetap gunakan status `hadir`, `izin`, `alpa`.

## 4. Modul Tugas dan Nilai

### 4.1 Tujuan

Dosen dapat memberikan tugas, mahasiswa dapat mengupload tugas, dan dosen dapat memberikan nilai serta feedback.

### 4.2 Alur Tugas

1. Dosen login.
2. Dosen memilih mata kuliah/jadwal.
3. Dosen membuat tugas baru.
4. Dosen mengisi judul, deskripsi, deadline, dan lampiran jika ada.
5. Mahasiswa melihat tugas pada dashboard mahasiswa.
6. Mahasiswa upload file tugas.
7. Sistem menyimpan status pengumpulan.
8. Dosen membuka daftar pengumpulan.
9. Dosen memberi nilai dan feedback.
10. Mahasiswa melihat nilai dan feedback.

### 4.3 Fitur Dosen pada Tugas

- Tambah tugas.
- Edit tugas.
- Hapus/nonaktifkan tugas.
- Upload lampiran tugas.
- Menentukan deadline.
- Melihat daftar pengumpulan mahasiswa.
- Download file tugas mahasiswa.
- Memberikan nilai.
- Memberikan feedback/catatan.
- Melihat mahasiswa yang belum mengumpulkan.

### 4.4 Fitur Mahasiswa pada Tugas

- Melihat daftar tugas aktif.
- Melihat detail tugas.
- Upload file tugas.
- Mengubah file sebelum deadline jika diizinkan.
- Melihat status pengumpulan.
- Melihat nilai dan feedback.

### 4.5 Fitur Admin pada Tugas dan Nilai

- Melihat seluruh tugas dari dosen.
- Melihat pengumpulan tugas mahasiswa.
- Melihat rekap nilai mahasiswa.
- Memantau tugas yang melewati deadline.
- Mengelola data jika ada kesalahan administratif.

### 4.6 Data yang Dibutuhkan

Tabel tambahan yang disarankan:

- `tugas`
  - `id`
  - `dosen_id`
  - `jadwal_id`
  - `judul`
  - `deskripsi`
  - `file_lampiran`
  - `deadline`
  - `status` (`aktif`, `nonaktif`)
  - `created_at`

- `pengumpulan_tugas`
  - `id`
  - `tugas_id`
  - `mahasiswa_id`
  - `file_tugas`
  - `catatan_mahasiswa`
  - `waktu_upload`
  - `status` (`dikumpulkan`, `terlambat`)
  - `created_at`

- `nilai`
  - `id`
  - `pengumpulan_tugas_id`
  - `dosen_id`
  - `nilai`
  - `feedback`
  - `created_at`
  - `updated_at`

## 5. Modul Parkir QR

### 5.1 Tujuan

Parkir tidak lagi menggunakan karcis atau e-money. Mahasiswa cukup menampilkan QR dari HP. Saat QR valid, palang otomatis terbuka. Proses keluar parkir juga memakai QR yang sama.

### 5.2 Alur Masuk Parkir

1. Mahasiswa membuka halaman QR Parkir di HP.
2. Mahasiswa menampilkan QR ke scanner gerbang masuk.
3. Sistem membaca token QR.
4. Sistem memvalidasi akun mahasiswa dan kendaraan.
5. Sistem mengecek apakah mahasiswa/kendaraan belum sedang parkir.
6. Jika valid, sistem mencatat `jam_masuk`.
7. Sistem mengirim perintah buka palang.
8. Palang terbuka otomatis.
9. Status parkir menjadi `masuk`.

### 5.3 Alur Keluar Parkir

1. Mahasiswa menampilkan QR ke scanner gerbang keluar.
2. Sistem membaca token QR.
3. Sistem memvalidasi data parkir aktif.
4. Sistem mencatat `jam_keluar`.
5. Status parkir menjadi `keluar`.
6. Sistem mengirim perintah buka palang keluar.
7. Palang terbuka otomatis.

### 5.4 Fitur Mahasiswa pada Parkir

- Melihat QR parkir dari HP.
- Melihat kendaraan terdaftar.
- Melihat status parkir aktif.
- Melihat riwayat parkir.

### 5.5 Fitur Admin pada Parkir

- Mengelola data kendaraan mahasiswa.
- Melihat kendaraan sedang parkir.
- Melihat riwayat parkir masuk/keluar.
- Melihat log scan QR.
- Melihat status gate/palang.
- Membuka palang manual jika terjadi error.
- Menonaktifkan QR jika akun/kendaraan bermasalah.

### 5.6 Data yang Dibutuhkan

Tabel tambahan yang disarankan:

- `kendaraan`
  - `id`
  - `mahasiswa_id`
  - `plat_nomor`
  - `jenis_kendaraan` (`motor`, `mobil`)
  - `status` (`aktif`, `nonaktif`)
  - `created_at`

- `parkir_qr_tokens`
  - `id`
  - `mahasiswa_id`
  - `kendaraan_id`
  - `token`
  - `expired_at`
  - `status` (`aktif`, `nonaktif`)
  - `created_at`

Update tabel `parkir`:

- Tambahkan `mahasiswa_id`.
- Tambahkan `kendaraan_id`.
- Tambahkan `metode` (`qr`, `manual`).
- Tambahkan `gate_masuk_id`.
- Tambahkan `gate_keluar_id`.

Tabel tambahan untuk gate:

- `gate_devices`
  - `id`
  - `nama_gate`
  - `lokasi`
  - `tipe` (`masuk`, `keluar`)
  - `status` (`online`, `offline`)
  - `last_seen`

- `gate_logs`
  - `id`
  - `gate_device_id`
  - `mahasiswa_id`
  - `kendaraan_id`
  - `parkir_id`
  - `aksi` (`scan_masuk`, `scan_keluar`, `buka_manual`)
  - `hasil` (`berhasil`, `gagal`)
  - `keterangan`
  - `created_at`

## 6. Kebutuhan Role dan Login

Role `dosen` perlu ditambahkan agar dosen bisa login dan mengelola absensi, tugas, dan nilai.

Perubahan yang disarankan:

- Update tabel `users`:
  - role menjadi `admin`, `dosen`, `mahasiswa`.

- Update tabel `dosen`:
  - tambahkan `user_id` agar data dosen terhubung ke akun login.

- Tambahkan pengecekan role:
  - `cekDosen()` untuk halaman dosen.
  - `cekMahasiswa()` untuk halaman mahasiswa.

## 7. Halaman yang Perlu Dibuat atau Dikembangkan

### 7.1 Halaman Admin

- `admin/dashboard.php`
  - ringkasan mahasiswa, dosen, absensi, tugas, parkir.

- `admin/absensi.php`
  - tambah filter dan monitoring QR.
  - tetap dukung koreksi manual.

- `admin/tugas.php`
  - monitoring tugas dari semua dosen.

- `admin/nilai.php`
  - rekap nilai mahasiswa.

- `admin/parkir.php`
  - tambah monitoring QR, kendaraan aktif, dan gate log.

- `admin/kendaraan.php`
  - kelola kendaraan mahasiswa.

- `admin/gate.php`
  - kelola perangkat palang parkir.

### 7.2 Halaman Dosen

- `dosen/dashboard.php`
  - ringkasan jadwal, absensi, tugas, nilai.

- `dosen/absensi.php`
  - buat sesi absensi QR.
  - proses QR mahasiswa.
  - input manual hadir/izin/alpa.

- `dosen/tugas.php`
  - tambah/edit tugas.

- `dosen/pengumpulan.php`
  - lihat upload tugas mahasiswa.

- `dosen/nilai.php`
  - input nilai dan feedback.

### 7.3 Halaman Mahasiswa

- `mahasiswa/dashboard.php`
  - ringkasan jadwal, tugas, absensi, nilai, parkir.

- `mahasiswa/absensi.php`
  - scan/tampilkan QR absensi sesuai alur sistem.
  - lihat riwayat absensi.

- `mahasiswa/tugas.php`
  - lihat daftar tugas.
  - upload tugas.

- `mahasiswa/nilai.php`
  - lihat nilai dan feedback.

- `mahasiswa/parkir.php`
  - tampilkan QR parkir.
  - lihat kendaraan dan riwayat parkir.

## 8. Prioritas Implementasi

### Tahap 1 - Role Dosen

- Tambah role `dosen` pada login.
- Hubungkan tabel `dosen` dengan `users`.
- Buat layout dan dashboard dosen.

### Tahap 2 - Absensi QR dan Manual Dosen

- Buat sesi absensi.
- Generate QR/token.
- Proses QR mahasiswa.
- Input manual status `hadir`, `izin`, `alpa`.
- Rekap absensi untuk admin, dosen, dan mahasiswa.

### Tahap 3 - Tugas dan Nilai

- Dosen membuat tugas.
- Mahasiswa melihat dan upload tugas.
- Dosen memberi nilai dan feedback.
- Mahasiswa melihat nilai.
- Admin memantau tugas dan nilai.

### Tahap 4 - Parkir QR Simulasi

- Data kendaraan mahasiswa.
- QR parkir mahasiswa.
- Scan QR masuk dan keluar.
- Catat parkir otomatis.
- Simulasi buka palang dengan status/log di sistem.

### Tahap 5 - Integrasi Palang Otomatis

- Hubungkan sistem dengan scanner QR dan controller palang.
- Kirim perintah buka palang saat QR valid.
- Simpan log gate.
- Tambah fitur buka manual oleh admin/petugas.

## 9. Catatan Validasi dan Keamanan

- QR harus memiliki token unik, bukan hanya ID mahasiswa polos.
- Token QR harus bisa expired atau berubah berkala.
- Sistem harus mencegah absensi ganda pada sesi yang sama.
- Sistem harus mencegah kendaraan masuk dua kali tanpa keluar.
- Upload tugas harus dibatasi tipe dan ukuran file.
- Nilai hanya bisa diubah oleh dosen terkait atau admin.
- Gate parkir harus mencatat semua scan berhasil maupun gagal.
- Jika hardware palang belum tersedia, sistem bisa memakai simulasi gate terlebih dahulu.

## 10. Ringkasan Akhir

Pengembangan lanjutan perlu mencakup:

- **Absensi:** mahasiswa menggunakan QR, dosen memproses QR dan bisa input manual `hadir`, `izin`, `alpa`.
- **Tugas:** dosen menambahkan tugas, mahasiswa melihat dan upload tugas.
- **Nilai:** dosen memberi nilai dan feedback, mahasiswa melihat hasil nilai.
- **Parkir:** mahasiswa menampilkan QR dari HP untuk masuk dan keluar parkir, tanpa karcis/e-money, lalu palang otomatis terbuka.
- **Admin:** memantau dan mengelola seluruh modul dari sisi data, rekap, log, dan koreksi.
