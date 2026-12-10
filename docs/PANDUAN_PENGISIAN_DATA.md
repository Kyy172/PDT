# Panduan Mengisi File Konfigurasi & Data Asli Sekolah

Dokumen ini menjadi petunjuk lengkap untuk mengisi data asli sekolah ke dalam sistem **SIM-KLASTER SMK** setelah seluruh data contoh/rekayasa dikosongkan.

---

## 1. Daftar File Penting & Kegunaannya

| File / Folder | Fungsi | Perlu Diisi / Diubah? |
|---|---|---|
| [.env](../../.env) | Konfigurasi nama aplikasi, koneksi ke 4 database MySQL (`DB_CORE_*`, `DB_AKADEMIK_*`, `DB_SARPRAS_*`, `DB_ANALITIK_*`), serta pengaturan mesin K-Means (`KLASTER_ENGINE`). | Hanya jika host/port/password MySQL berbeda. |
| [config/database.php](../../config/database.php) | Definisi koneksi `core`, `akademik`, `sarpras`, `analitik`. | Sudah siap dipakai, tidak perlu diubah. |
| [config/distribution.php](../../config/distribution.php) | Peta tabel ke masing-masing database & aturan replikasi Outbox. | Sudah siap dipakai, tidak perlu diubah. |
| [database/seeders/DatabaseSeeder.php](../../database/seeders/DatabaseSeeder.php) | Hanya mengisi **3 akun login & 3 peran**. | Biarkan minimal, atau tambahkan seeder data asli Anda sendiri. |
| [docs/templates/](./templates/) | Contoh format CSV untuk persiapan data sekolah sebelum diinput. | Isi/sesuaikan dengan data Excel sekolah Anda. |

### Akun Login Bawaan (Setelah Kosongkan Data)
Kata sandi semua akun: **`password123`**
1. **Admin Sekolah**: `admin@smk.test`
2. **Waka Sarpras**: `sarpras@smk.test`
3. **Guru / Wali Kelas**: `guru@smk.test`

---

## 2. Urutan Pengisian Data Asli (WAJIB BERURUTAN)

Karena sistem memisahkan data ke 4 database dan memakai salinan referensi antar-database, ikuti urutan pengisian berikut melalui **aplikasi web (`http://127.0.0.1:8000`)** agar `ulid`, enkripsi data pribadi siswa, dan sinkronisasi antardatabase berjalan otomatis:

### Tahap 1 — Login sebagai Admin (`admin@smk.test`)
Buka menu **Data Master Sekolah** (`/core/master`), lalu isi secara berurutan:
1. **Kompetensi Keahlian / Jurusan** (contoh: `TJKT`, `PPLG`, `TPM`).
2. **Tingkat Kelas Referensi** (isi `X`, `XI`, `XII`).
3. **Tahun Ajaran** (centang *Jadikan Aktif* pada tahun ajaran berjalan, misal `2026/2027`).
4. **Semester** (pilih Tahun Ajaran di atas, centang *Jadikan Aktif* pada semester berjalan).
   > *Tips analisis klaster:* Jika ingin menghitung **tren kenaikan/penurunan nilai**, isi 2 semester (semester sebelumnya nonaktif + semester berjalan aktif).
5. **Mata Pelajaran** (kode, nama mapel, kelompok, KKM, dan jurusan jika mapel kejuruan).

*Catatan:* Setiap kali Admin menyimpan data di Tahap 1, sistem otomatis menyalinnya ke database Akademik dan Sarpras via mekanisme Outbox &rarr; Inbox.

### Tahap 2 — Login sebagai Waka Sarpras (`sarpras@smk.test`)
1. Buka menu **Ruang & Bengkel** (`/sarpras/ruang`) &rarr; tambahkan ruang kelas, lab, dan bengkel praktik (otomatis disalin ke `ruang_ref` di database Akademik untuk penjadwalan).
2. Buka menu **Inventaris Aset & Alat** (`/sarpras/aset`):
   - Isi **1. Kategori Aset** terlebih dahulu (misal: Komputer, Mesin Bengkel, Meubelair).
   - Isi **2. Tambah Aset / Alat Praktik** (pilih kategori & ruang).
   - Catat **Kondisi Aset (skor 1–5)** dan **Log Pemeliharaan** agar analisis prioritas perawatan memiliki dasar riwayat kondisi dan biaya.

### Tahap 3 — Login sebagai Guru / Wali Kelas (`guru@smk.test`) atau Admin
1. Buka menu **Guru, Kelas & Jadwal** (`/akademik/jadwal`):
   - Isi **1. Data Guru** terlebih dahulu.
   - Isi **2. Data Kelas / Rombel** (pilih Tahun Ajaran, Tingkat, Jurusan, dan Wali Kelas).
   - Isi **3. Jadwal Pelajaran** (memilih ruang dari salinan `ruang_ref`).
2. Buka menu **Data Siswa** (`/akademik/siswa`):
   - Masukkan data siswa asli (`NIS`, `Nama`, `JK`, `Tanggal Lahir`, `Jurusan`, serta `NIK`, `Kontak Ortu`, `Alamat`).
   - Kolom sensitif (`NIK`, `Kontak`, `Alamat`) otomatis dienkripsi sebelum disimpan ke database `klaster_akademik`.
3. Buka menu **Nilai & Kehadiran** (`/akademik/nilai-presensi`):
   - Input nilai siswa (minimal 1–3 mapel per siswa) dan kehadiran harian (`H`/`I`/`S`/`A`).

### Tahap 4 — Jalankan Pengelompokan (Klasterisasi K-Means)
> **Syarat minimal:** Harus tersedia **minimal 3 data siswa** (untuk Kelompok Profil Siswa) atau **minimal 3 data aset** (untuk Prioritas Perawatan Aset).
1. Buka **Kelompok Profil Siswa** (`/klaster?domain=siswa`), pilih semester aktif, lalu klik **Jalankan Pengelompokan**.
2. Buka **Prioritas Perawatan Aset** (`/klaster?domain=sarpras`), lalu klik **Jalankan Pengelompokan**.
3. Tinjau **Tabel Centroid** (rata-rata tiap kelompok) dan beri **Nama Kelompok + Tindak Lanjut** secara manual (*human-in-the-loop*).
4. Gunakan tombol **Ekspor CSV** atau **Cetak / PDF** jika ingin menyimpan laporan.

---

## 3. Mengisi / Memeriksa Database Lewat phpMyAdmin atau Terminal

- **phpMyAdmin Laragon**: Buka `http://localhost/phpmyadmin/`. Ke-4 database (`klaster_core`, `klaster_akademik`, `klaster_sarpras`, `klaster_analitik`) langsung tampil di sidebar kiri.
- **Perhatian saat mengisi langsung via SQL/phpMyAdmin**:
  - **Tidak disarankan** mengisi tabel `siswa`, `tahun_ajaran`, `semester`, atau `ruang` langsung lewat SQL mentah tanpa `ulid` valid (26 karakter) dan tanpa enkripsi Laravel (`Crypt::encryptString`), karena tabel replika (`*_replika`, `ruang_ref`) hanya terisi otomatis jika input dilakukan lewat aplikasi web atau `MasterReferensiService` / `SarprasService`.
  - Jika sudah terlanjur mengubah tabel master di `klaster_core`, jalankan sinkronisasi manual dari terminal:
    ```powershell
    php artisan distribusi:sync
    ```
  - Untuk memeriksa kesehatan koneksi ke-4 database:
    ```powershell
    php artisan distribusi:health
    ```
  - Untuk mengosongkan kembali seluruh data dari nol (hanya 3 akun login):
    ```powershell
    php artisan distribusi:migrate --fresh --seed
    ```
