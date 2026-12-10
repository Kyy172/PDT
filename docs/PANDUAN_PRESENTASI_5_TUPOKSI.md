# Panduan Presentasi Proyek: Pembagian 5 Tupoksi (SIM-KLASTER SMK)

Dokumen ini disusun sebagai pegangan tim untuk mempresentasikan sistem **SIM-KLASTER SMK** (Sistem Informasi Akademik & Sarpras SMK pada Basis Data Terdistribusi 4-Node MySQL + Pengelompokan K-Means) yang dibagi menjadi **5 Tupoksi**:
1. **UML (Perancang Sistem & Alur)**
2. **Basis Data (Arsitek 4-Node MySQL & UU PDP)**
3. **Front End (Antarmuka & Visualisasi Data)**
4. **Back End 1 (Core, Akademik, Sarpras & Sinkronisasi Lintas Database)**
5. **Back End 2 (ETL, Mesin Klasterisasi K-Means & Pengujian Otomatis)**

---

## Ringkasan Pembagian 5 Tupoksi

| No | Tupoksi | Fokus Utama | File Kunci yang Dikuasai |
|---|---|---|---|
| 1 | **UML** | Pemodelan struktur & perilaku sistem, diagram arsitektur, alur bisnis | [UML_SIM_KLASTER_SMK.md](./uml/UML_SIM_KLASTER_SMK.md), [docs/adr/](./adr/) |
| 2 | **Basis Data** | 4 database MySQL terpisah, fragmentasi vertikal, tabel replika, Outbox/Inbox, enkripsi & backup | [config/database.php](../config/database.php), [database/migrations/](../database/migrations/), [docker-compose.yml](../docker-compose.yml) |
| 3 | **Front End** | Blade UI sederhana untuk awam, RBAC menu 3 peran, grafik Scatter PCA 2D SVG, cetak PDF/CSV | [public/css/app.css](../public/css/app.css), [resources/views/](../resources/views/) |
| 4 | **Back End 1** | Auth/RBAC, CRUD Akademik & Sarpras, Outbox/Inbox, Saga peminjaman ruang, Audit & Backup | [AkademikController](../app/Http/Controllers/AkademikController.php), [SarprasController](../app/Http/Controllers/SarprasController.php), [DistribusiController](../app/Http/Controllers/DistribusiController.php), `app/Domain/{Core,Akademik,Sarpras,Distribusi}` |
| 5 | **Back End 2** | Pipeline ETL ber-pseudonim, K-Means (Python FastAPI + PHP Fallback), Silhouette/Elbow/PCA, PHPUnit | [KlasterController](../app/Http/Controllers/KlasterController.php), `app/Domain/Klaster/`, [klaster-service/app.py](../klaster-service/app.py), [tests/Feature/](../tests/Feature/) |

---

## Penjelasan Detail Setiap Tupoksi & Skrip Presentasi

### 1. Tupoksi UML (Perancang Sistem & Alur)
**Apa yang dikerjakan:**
- Menerjemahkan kebutuhan PRD menjadi **6 diagram UML inti** di [docs/uml/UML_SIM_KLASTER_SMK.md](./uml/UML_SIM_KLASTER_SMK.md):
  - **3 Diagram Struktur:** *Component Diagram*, *Deployment Diagram*, dan *Class Diagram*.
  - **3 Diagram Perilaku:** *Use Case Diagram* (3 peran: Admin, Waka Sarpras, Guru/Wali Kelas), *Sequence Diagram* (Sinkronisasi Outbox/Inbox & Pipeline K-Means), dan *Activity Diagram* (Urutan pengisian data & penanganan saat database mati).
- Mendokumentasikan keputusan arsitektur (ADR) di [docs/adr/](./adr/).

**Cara menjelaskan saat presentasi (±2 menit):**
> *"Bagian saya adalah merancang cetak biru sistem sebelum dan saat kode dibangun. Di sisi **Diagram Struktur**, kami memodelkan pemisahan aplikasi menjadi 4 database MySQL terpisah (Core, Akademik, Sarpras, Analitik) melalui Component dan Deployment Diagram, serta memastikan di Class Diagram bahwa setiap model terikat ke satu koneksi database tertentu dan tidak ada relasi langsung lintas database. Di sisi **Diagram Perilaku**, Use Case Diagram membagi hak akses ke 3 peran inti—Admin, Waka Sarpras, dan Guru. Lalu Sequence dan Activity Diagram menjelaskan bagaimana data disinkronkan lewat antrean Outbox/Inbox, bagaimana data siswa disamarkan sebelum masuk ke analitik K-Means, dan bagaimana sistem tetap berjalan jika salah satu database mati."*

**Yang ditampilkan saat presentasi:** Buka [UML_SIM_KLASTER_SMK.md](./uml/UML_SIM_KLASTER_SMK.md) dalam mode Preview dan tunjukkan Component Diagram, Use Case Diagram, dan Sequence Diagram secara singkat.

---

### 2. Tupoksi Basis Data (Arsitek 4-Node MySQL & Privasi UU PDP)
**Apa yang dikerjakan:**
- Merancang dan mengimplementasikan **4 database MySQL terpisah** (`klaster_core`, `klaster_akademik`, `klaster_sarpras`, `klaster_analitik` beserta `*_test`) pada [config/database.php](../config/database.php) dan [config/distribution.php](../config/distribution.php).
- Membuat migrasi per koneksi di [database/migrations/core/](../database/migrations/core/), [akademik/](../database/migrations/akademik/), [sarpras/](../database/migrations/sarpras/), dan [analitik/](../database/migrations/analitik/).
- Menerapkan **fragmentasi vertikal** (pemisahan tabel berdasarkan domain), **referensi logis berbasis ULID** (tanpa *foreign key* lintas database), **tabel replika lokal** (`*_replika`, `ruang_ref`) agar tidak perlu *join* lintas server, **tabel `outbox_event` & `inbox_event`** untuk sinkronisasi, serta kesiapan **partisi horizontal** pada `nilai` & `presensi`.
- Menerapkan kepatuhan **UU PDP (UU No. 27 Tahun 2022)**: kolom sensitif siswa terenkripsi (`alamat_encrypted`, `kontak_ortu_encrypted`, `nik_encrypted`) dan tabel analitik `fitur_klaster_siswa` hanya memakai `pseudonim_id`.
- Menyediakan [docker-compose.yml](../docker-compose.yml) untuk 4 kontainer MySQL terpisah serta [DatabaseSeeder.php](../database/seeders/DatabaseSeeder.php) dan panduan pengisian data asli di [PANDUAN_PENGISIAN_DATA.md](./PANDUAN_PENGISIAN_DATA.md).

**Cara menjelaskan saat presentasi (±2–3 menit):**
> *"Tugas saya adalah merancang arsitektur basis data terdistribusi di MySQL. Kami tidak menaruh seluruh tabel dalam satu database, melainkan memecahnya menjadi 4 database MySQL terpisah sesuai tanggung jawabnya: `klaster_core` untuk login dan master data, `klaster_akademik` untuk siswa dan nilai, `klaster_sarpras` untuk ruang dan aset, serta `klaster_analitik` khusus untuk hasil pengelompokan K-Means. Karena lintas database MySQL tidak bisa memakai foreign key fisik atau join langsung, kami memakai ID unik `ULID` dan tabel salinan lokal (`*_replika` dan `ruang_ref`) yang disinkronkan lewat tabel `outbox_event` dan `inbox_event`. Untuk keamanan data anak sesuai UU PDP, NIK dan kontak siswa disimpan dalam bentuk terenkripsi di database Akademik, sedangkan database Analitik hanya menerima ID samaran (pseudonim) sehingga privasi siswa tetap terjaga."*

**Yang didemokan saat presentasi:** Buka **phpMyAdmin** (`http://localhost/phpmyadmin/`), tunjukkan ke-4 database terpisah di sidebar kiri, perlihatkan tabel `siswa` (kolom `nik_encrypted` yang sudah terenkripsi acak) dan tabel `fitur_klaster_siswa` (kolom `pseudonim_id` tanpa nama asli siswa).

---

### 3. Tupoksi Front End (Antarmuka Pengguna & Visualisasi Data)
**Apa yang dikerjakan:**
- Merancang dan membangun antarmuka web yang **sederhana dan ramah pengguna awam** di [resources/views/](../resources/views/) dan [public/css/app.css](../public/css/app.css) (tanpa ketergantungan CDN eksternal sehingga tampil cepat dan stabil di jaringan lokal sekolah).
- Menyusun tata letak dan navigasi dinamis sesuai **3 peran** pada [layouts/app.blade.php](../resources/views/layouts/app.blade.php):
  - **Admin** melihat semua menu termasuk pengaturan master, status database & backup, pengguna, dan riwayat aktivitas.
  - **Waka Sarpras** fokus ke menu Ruang & Bengkel, Inventaris Aset & Alat, Peminjaman Ruang, serta Prioritas Perawatan Aset.
  - **Guru / Wali Kelas** fokus ke Data Siswa, Guru/Kelas/Jadwal, Nilai & Kehadiran, Peminjaman Ruang, serta Kelompok Profil Siswa.
- Membangun halaman utama [dashboard.blade.php](../resources/views/dashboard.blade.php) lengkap dengan panduan pengisian saat database kosong, indikator kondisi 4 database (`AKTIF` / `MATI`), serta pesan degradasi ramah pengguna ([node-degraded.blade.php](../resources/views/errors/node-degraded.blade.php)).
- Membangun visualisasi interaktif **Scatter Plot 2D (SVG)**, tabel evaluasi *Elbow/Silhouette*, tabel rata-rata kelompok (*centroid*), form penamaan kelompok manual (*human-in-the-loop*), dan halaman cetak PDF ([klaster/index.blade.php](../resources/views/klaster/index.blade.php), [laporan/print.blade.php](../resources/views/laporan/print.blade.php)).

**Cara menjelaskan saat presentasi (±2–3 menit):**
> *"Tupoksi Front End memastikan sistem terdistribusi yang kompleks di belakang layar tetap terasa seperti satu aplikasi yang sederhana dan mudah dipahami oleh pengguna sekolah. Menu di sidebar menyesuaikan peran yang login—Admin, Waka Sarpras, atau Guru. Di Beranda Utama, pengguna langsung melihat indikator kesehatan ke-4 database, jumlah data aktif, serta panduan pengisian jika database masih baru. Pada halaman Data Siswa, data sensitif seperti NIK dan nomor telepon disamarkan secara default. Di halaman Analisis Kelompok, kami menampilkan grafik sebaran 2D berbasis SVG tanpa CDN eksternal, tabel rata-rata tiap kelompok, form untuk memberi nama kelompok oleh guru atau sarpras, serta tombol langsung Ekspor CSV dan Cetak PDF."*

**Yang didemokan saat presentasi:** Login ke web, tunjukkan perbedaan menu antar-peran, tunjukkan penyamaran data siswa & tombol **Buka PDP**, serta tampilkan grafik Scatter 2D & form pemberian nama kelompok.

---

### 4. Tupoksi Back End 1 (Core, Akademik, Sarpras & Distribusi Lintas Database)
**Apa yang dikerjakan:**
- Membangun controller & middleware RBAC: [AuthController](../app/Http/Controllers/AuthController.php), [RoleMiddleware](../app/Http/Middleware/RoleMiddleware.php), [DashboardController](../app/Http/Controllers/DashboardController.php), [AkademikController](../app/Http/Controllers/AkademikController.php), [SarprasController](../app/Http/Controllers/SarprasController.php), dan [DistribusiController](../app/Http/Controllers/DistribusiController.php).
- Membangun layanan domain: [MasterReferensiService](../app/Domain/Core/Services/MasterReferensiService.php), [AkademikService](../app/Domain/Akademik/Services/AkademikService.php), [SarprasService](../app/Domain/Sarpras/Services/SarprasService.php), [AuditService](../app/Domain/Core/Services/AuditService.php), dan [PdpPrivacyService](../app/Domain/Core/Services/PdpPrivacyService.php).
- Membangun **Distributed Data Layer** di [app/Domain/Distribusi/](../app/Domain/Distribusi/):
  - `DataLocator` & `NodeHealth` (deteksi kesehatan 4 node + fitur simulasi node mati).
  - `OutboxPublisher` & `InboxConsumer` (sinkronisasi idempoten anti-duplikat berbasis `event_id` ULID, termasuk penandaan otomatis jadwal terdampak saat ruang dinonaktifkan).
  - `PeminjamanRuangSaga` (pola *Saga* lintas database Sarpras & Akademik untuk cek bentrok jadwal dengan kompensasi otomatis).
  - `BackupService` (`mysqldump` per node + verifikasi integritas backup) serta command Artisan (`distribusi:health`, `distribusi:migrate`, `distribusi:sync`, `distribusi:backup`).

**Cara menjelaskan saat presentasi (±3 menit):**
> *"Back End 1 menangani seluruh logika bisnis operasional sekolah dan komunikasi antar-database. Pertama, setiap transaksi master di Node Core atau perubahan status ruang di Node Sarpras dicatat ke tabel `outbox_event` dalam transaksi yang sama, lalu `InboxConsumer` mengirimkannya secara idempoten (anti-duplikat) ke database tujuan. Jika ruang di Sarpras diubah menjadi 'perbaikan', jadwal yang memakai ruang itu di Akademik otomatis ditandai 'Perlu Dicek'. Kedua, untuk peminjaman ruang, `PeminjamanRuangSaga` mengecek bentrok jadwal ke database Akademik—jika bentrok, pengajuan ditolak otomatis; jika database Akademik sedang mati, pengajuan tetap tersimpan dengan status menunggu verifikasi manual. Ketiga, kami membangun `NodeHealth` dan `BackupService` sehingga jika satu database mati, modul lain tetap berjalan normal."*

**Yang didemokan saat presentasi:**
1. Jalankan `php artisan distribusi:health` atau buka menu **Status Database & Backup**.
2. Simulasikan **Node Sarpras Mati** &rarr; tunjukkan menu Akademik tetap bisa dibuka normal sementara Sarpras menampilkan pesan degradasi terkendali &rarr; pulihkan kembali.
3. Ajukan **Peminjaman Ruang** yang bentrok dengan jadwal untuk memperlihatkan kompensasi Saga otomatis.

---

### 5. Tupoksi Back End 2 (ETL, Mesin Klasterisasi K-Means & Pengujian Otomatis)
**Apa yang dikerjakan:**
- Membangun pipeline ekstraksi dan transformasi data ([EtlService.php](../app/Domain/Klaster/Services/EtlService.php) & command `distribusi:etl`): mengumpulkan nilai 2 semester (termasuk tren nilai, standar deviasi, nilai di bawah KKM, nilai praktik) dan presensi siswa dengan ID ter-pseudonimisasi (`HMAC-SHA256`), serta mengumpulkan fitur aset sarpras (umur aset, skor kondisi, jumlah kerusakan 12 bulan, biaya pemeliharaan, utilisasi ruang).
- Membangun layanan **Klasterisasi K-Means Hybrid**:
  - Layanan Python terpisah [klaster-service/app.py](../klaster-service/app.py) (`FastAPI` + `scikit-learn`: `StandardScaler`, `KMeans`, `silhouette_score`, `PCA`).
  - Mesin cadangan native PHP ([PhpKMeansFallbackService.php](../app/Domain/Klaster/Services/PhpKMeansFallbackService.php)) yang aktif otomatis bila layanan Python tidak dijalankan, sehingga sistem tetap berfungsi di lingkungan PHP/Laragon biasa.
  - Orkestrasi oleh [KlasterService.php](../app/Domain/Klaster/Services/KlasterService.php) & [KlasterController.php](../app/Http/Controllers/KlasterController.php), termasuk seleksi jumlah kelompok otomatis (*Elbow + Silhouette* pada `k = 2..6`), peringatan sampel kecil (`n < 30`), pembanding *Rule-Based Scoring* untuk aset Sarpras, penyimpanan riwayat & perbandingan antar-run, dan pelabelan manual oleh pendidik.
- Menulis seluruh **uji otomatis PHPUnit** di [tests/Feature/](../tests/Feature/) (`OutboxIdempotencyTest`, `NodeDegradationTest`, `PeminjamanRuangSagaTest`, `KlasterisasiPipelineTest`, `RbacAndPrivacyTest`).

**Cara menjelaskan saat presentasi (±3 menit):**
> *"Back End 2 bertanggung jawab mengubah data operasional dari database Akademik dan Sarpras menjadi pengelompokan yang bermanfaat lewat pipeline ETL dan algoritma K-Means. Sebelum data masuk ke database Analitik, `EtlService` menghitung indikator seperti rata-rata nilai, tren semester, persentase hadir, atau usia dan kerusakan aset, serta menyamarkan identitas siswa menjadi ID pseudonim. Setelah itu, `KlasterService` menormalisasi data dengan Z-Score, mencari jumlah kelompok optimal menggunakan Silhouette Score, menjalankan K-Means, lalu memproyeksikan hasil ke grafik 2D menggunakan PCA. Sistem mendukung layanan Python FastAPI + scikit-learn dan memiliki fallback otomatis berbasis PHP native agar selalu bisa dijalankan. Khusus data aset yang jumlahnya sedikit, sistem juga menampilkan pembanding berbasis aturan dan peringatan sampel kecil. Terakhir, seluruh keandalan sistem diuji otomatis dengan PHPUnit untuk skenario idempotensi Outbox, node mati, Saga, RBAC, enkripsi, dan pipeline K-Means."*

**Yang didemokan saat presentasi:**
1. Klik **Jalankan Pengelompokan** pada menu *Kelompok Profil Siswa* atau *Prioritas Perawatan Aset*.
2. Tunjukkan hasil jumlah kelompok `k`, *Silhouette Score*, grafik 2D PCA, tabel rata-rata kelompok, dan pembanding *Rule-Based* pada Sarpras.
3. Jalankan `php artisan test` di terminal untuk membuktikan seluruh **10 test (49 assertions)** lulus.

---

## Alur & Pembagian Waktu Presentasi Tim (±12–15 Menit)

1. **Pembukaan & Tupoksi 1 — UML (±2 menit):** Perkenalan masalah sekolah SMK, tujuan sistem, lalu jelaskan 6 diagram UML inti sebagai peta besar proyek.
2. **Tupoksi 2 — Basis Data (±2,5 menit):** Tunjukkan 4 database terpisah di phpMyAdmin, jelaskan fragmentasi, tabel replika, dan enkripsi/pseudonim UU PDP.
3. **Tupoksi 3 — Front End (±2,5 menit):** Demo tampilan web, alur pengisian data asli, perbedaan menu 3 peran, serta penyamaran data siswa.
4. **Tupoksi 4 — Back End 1 (±3 menit):** Demo sinkronisasi Outbox antar-database, simulasi salah satu database mati (*graceful degradation*), dan cek bentrok peminjaman ruang (Saga).
5. **Tupoksi 5 — Back End 2 (±3 menit):** Demo jalankan pengelompokan K-Means, beri nama kelompok, ekspor CSV/PDF, dan jalankan `php artisan test`.
6. **Penutup & Tanya Jawab (±2 menit).**

---

## Antisipasi Pertanyaan Penguji & Jawaban Singkat

- **T: Mengapa memisahkan jadi 4 database jika masih di satu server MySQL?**
  *J:* Di lingkungan pengembangan lokal Laragon memang berjalan di satu service MySQL agar ringan, namun setiap node sudah memiliki koneksi, skema, hak akses, dan migrasi terpisah (dan siap dipisah ke 4 kontainer Docker MySQL via `docker-compose.yml`). Tujuannya adalah pemisahan domain, isolasi kegagalan, dan menjaga beban analitik K-Means agar tidak mengganggu sistem operasional.
- **T: Bagaimana cara menjaga konsistensi data kalau tidak pakai Foreign Key lintas database?**
  *J:* Memakai ID unik `ULID`, larangan hapus fisik (*soft delete*), salinan referensi lokal (`*_replika` dan `ruang_ref`) via *Transactional Outbox + Idempotent Inbox*, serta pola *Saga* untuk transaksi lintas database seperti peminjaman ruang.
- **T: Bagaimana jika layanan Python FastAPI belum dijalankan?**
  *J:* `KlasterService` berjalan dalam mode `auto`—bila `klaster-service` Python tidak merespons, sistem otomatis memakai `PhpKMeansFallbackService` dengan perhitungan Z-Score, K-Means++, Silhouette, dan PCA 2D yang sama.
- **T: Apakah hasil klaster siswa otomatis menentukan siswa lulus atau tidak?**
  *J:* Tidak. Hasil klaster hanya sebagai alat bantu pendampingan wali kelas/guru BK, dan penamaan kelompok dilakukan secara manual oleh manusia (*human-in-the-loop*) setelah meninjau karakteristik rata-rata kelompok.
