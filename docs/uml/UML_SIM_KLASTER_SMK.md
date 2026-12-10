# UML Inti — SIM-KLASTER SMK

Dokumen ini berisi **6 diagram UML inti** (3 Diagram Struktur dan 3 Diagram Perilaku) yang diperbarui agar sesuai dengan sistem **SIM-KLASTER SMK** versi sederhana untuk **3 peran pengguna** (`Admin Sistem`, `Waka Sarpras`, dan `Guru / Wali Kelas`) di atas **4 database MySQL terpisah** (`klaster_core`, `klaster_akademik`, `klaster_sarpras`, `klaster_analitik`).

---

## A. Diagram Struktur

### 1. Component Diagram (Arsitektur Sistem 4 Database)

```mermaid
flowchart TB
    Browser["Browser Pengguna (Admin, Waka Sarpras, Guru)"]
    CLI["Perintah Terminal (php artisan distribusi:*)"]

    subgraph LaravelApp["Aplikasi Web Laravel 12"]
        Http["Controller & RoleMiddleware (3 Peran)"]
        CoreSvc["Layanan Inti (MasterReferensi, Audit, PdpPrivacy)"]
        DomainSvc["Layanan Sekolah (AkademikService, SarprasService)"]
        KlasterSvc["Layanan Pengelompokan (EtlService, KlasterService, PhpKMeansFallback)"]
        DistLayer["Lapisan Penghubung Database (DataLocator, NodeHealth, OutboxPublisher, InboxConsumer, PeminjamanRuangSaga, BackupService)"]
    end

    FastAPI["Layanan Python Opsional (klaster-service FastAPI :8001)"]

    subgraph Nodes["4 Database MySQL Terpisah"]
        CoreDB[("1. klaster_core (Akun, Master, Audit, Outbox)")]
        AkadDB[("2. klaster_akademik (Siswa, Guru, Kelas, Jadwal, Nilai, Presensi)")]
        SarpDB[("3. klaster_sarpras (Ruang, Kategori, Aset, Kondisi, Pemeliharaan, Pinjam)")]
        AnalDB[("4. klaster_analitik (Fitur Anonim, Hasil K-Means, Label Kelompok)")]
    end

    Browser --> Http
    CLI --> DistLayer
    CLI --> KlasterSvc
    Http --> CoreSvc
    Http --> DomainSvc
    Http --> KlasterSvc
    Http --> DistLayer

    CoreSvc --> DistLayer
    DomainSvc --> DistLayer
    KlasterSvc --> DistLayer
    KlasterSvc -->|"HTTP /cluster (otomatis fallback ke PHP)"| FastAPI

    CoreSvc --> CoreDB
    DistLayer --> CoreDB
    DomainSvc --> AkadDB
    DomainSvc --> SarpDB
    DistLayer --> AkadDB
    DistLayer --> SarpDB
    KlasterSvc --> AkadDB
    KlasterSvc --> SarpDB
    KlasterSvc --> AnalDB
```

---

### 2. Deployment Diagram (Penempatan Server & Database)

```mermaid
flowchart LR
    User["Pengguna Sekolah (Browser Web)"]

    subgraph Server["Server Lokal Laragon / Docker Compose"]
        App["Aplikasi Laravel 12 (PHP 8.3/8.5)"]
        PyML["Layanan Python K-Means Opsional (:8001)"]

        N1[("MySQL: klaster_core")]
        N2[("MySQL: klaster_akademik")]
        N3[("MySQL: klaster_sarpras")]
        N4[("MySQL: klaster_analitik")]
        Backup["Folder Backup SQL (storage/app/backups)"]
    end

    User -->|"HTTP"| App
    App -->|"HTTP Opsional"| PyML
    App --> N1
    App --> N2
    App --> N3
    App --> N4
    App -->|"mysqldump"| Backup
```

---

### 3. Class Diagram (Entitas & Layanan Inti)

Setiap model menetapkan koneksi `$connection` secara eksplisit (`core`, `akademik`, `sarpras`, `analitik`). Hubungan lintas database dijaga lewat `ulid` / `pseudonim_id` tanpa foreign key fisik lintas database.

```mermaid
classDiagram
    class User {
        +string $connection = "core"
        +string ulid
        +string name
        +string email
        +string role_slug
        +hasRole(string|array roles) bool
        +roleLabel() string
    }

    class MasterReferensiService {
        +createKompetensi(array data) KompetensiKeahlian
        +createTahunAjaran(array data) TahunAjaran
        +createSemester(array data) Semester
        +createKelasRef(array data) KelasRef
        +createMapelRef(array data) MapelRef
    }

    class OutboxPublisher {
        +publish(string sourceNode, string aggregateType, string aggregateId, string eventType, string targetNode, array payload) string
    }

    class InboxConsumer {
        +dispatchPending(string|null onlySourceNode) array
        +consumeEvent(string sourceNode, string targetNode, object event) bool
    }

    class NodeHealth {
        +setSimulatedDown(string node, bool isDown) void
        +checkAll() array
        +isAvailable(string node) bool
    }

    class PeminjamanRuangSaga {
        +ajukanDanValidasi(array data) PeminjamanRuang
    }

    class Siswa {
        +string $connection = "akademik"
        +string ulid
        +string nis
        +string nama
        +string alamat_encrypted
        +string kontak_ortu_encrypted
        +string nik_encrypted
        +string status
    }

    class Jadwal {
        +string $connection = "akademik"
        +string ulid
        +string ruang_ref_ulid
        +string hari
        +bool perlu_tinjauan
    }

    class Ruang {
        +string $connection = "sarpras"
        +string ulid
        +string kode
        +string nama
        +string status_k3
        +string status
    }

    class Aset {
        +string $connection = "sarpras"
        +string ulid
        +string kode
        +string ruang_ulid
        +bool is_alat_praktik
        +string status_k3
    }

    class KlasterRun {
        +string $connection = "analitik"
        +string ulid
        +string domain
        +string engine
        +int k
        +float silhouette
        +string status
    }

    class KlasterService {
        +runSiswaClustering(string semesterUlid, int|null k, bool autoK, bool refreshEtl) KlasterRun
        +runSarprasClustering(int|null k, bool autoK, bool refreshEtl) KlasterRun
        +saveLabel(string runUlid, int klasterNo, string label, string|null deskripsi, string|null rekomendasi) KlasterLabel
    }

    class EtlService {
        +syncSiswaFeatures(string semesterUlid) array
        +syncSarprasFeatures() array
    }

    class PdpPrivacyService {
        +pseudonymize(string siswaUlid) string
        +maskText(string|null value, int start, int end) string
    }

    MasterReferensiService --> OutboxPublisher : catat antrean kirim
    MasterReferensiService --> InboxConsumer : salin ke node lain
    InboxConsumer --> NodeHealth : cek koneksi tujuan
    PeminjamanRuangSaga --> NodeHealth : cek database akademik
    PeminjamanRuangSaga ..> Ruang : catat di sarpras
    PeminjamanRuangSaga ..> Jadwal : cek bentrok jadwal
    Ruang "1" --> "0..*" Aset
    Siswa ..> EtlService : disamarkan
    EtlService --> PdpPrivacyService : samarkan ID siswa
    KlasterService --> EtlService : siapkan data fitur
    KlasterService ..> KlasterRun : simpan hasil kelompok
```

---

## B. Diagram Perilaku

### 4. Use Case Diagram (3 Peran Pengguna)

```mermaid
flowchart LR
    Admin["Admin Sistem"]
    WakaSarp["Waka Sarpras"]
    Guru["Guru / Wali Kelas"]

    subgraph System["SIM-KLASTER SMK"]
        UC1(["UC-01 Masuk Sistem & Hak Akses"])
        UC2(["UC-02 Kelola Data Master Sekolah & Pengguna"])
        UC3(["UC-03 Kelola Siswa (Privasi Terenkripsi), Guru, Kelas & Jadwal"])
        UC4(["UC-04 Input & Rekap Nilai + Kehadiran"])
        UC5(["UC-05 Kelola Ruang/Bengkel, Kategori, Aset & Perawatan"])
        UC6(["UC-06 Ajukan Peminjaman Ruang (Cek Bentrok Otomatis)"])
        UC7(["UC-07 Pantau Status 4 Database, Sinkronisasi & Backup"])
        UC8(["UC-08 Jalankan Pengelompokan K-Means & Beri Nama Kelompok"])
        UC9(["UC-09 Unduh CSV, Cetak PDF & Lihat Riwayat Aktivitas"])
    end

    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4
    Admin --> UC5
    Admin --> UC6
    Admin --> UC7
    Admin --> UC8
    Admin --> UC9

    WakaSarp --> UC1
    WakaSarp --> UC5
    WakaSarp --> UC6
    WakaSarp --> UC8
    WakaSarp --> UC9

    Guru --> UC1
    Guru --> UC3
    Guru --> UC4
    Guru --> UC6
    Guru --> UC8
    Guru --> UC9
```

---

### 5. Sequence Diagram (Sinkronisasi Antar-Database & Pengelompokan K-Means)

```mermaid
sequenceDiagram
    actor Pengguna as Admin / Guru / Sarpras
    participant Web as Aplikasi Laravel
    participant Core as DB Core / Sarpras (Outbox)
    participant Akad as DB Akademik
    participant Analitik as DB Analitik
    participant KMeans as Mesin K-Means (Python / PHP)

    Note over Pengguna,Akad: Alur 1 — Sinkronisasi Data Master / Perubahan Status Ruang
    Pengguna->>Web: Simpan Data Master / Ubah Status Ruang
    Web->>Core: Simpan data utama + catat antrean outbox_event
    Web->>Akad: Cek event_id di inbox_event (anti-duplikat)
    alt Database Akademik Aktif
        Web->>Akad: Simpan salinan lokal (+ tandai jadwal jika ruang ditutup)
        Web->>Core: Tandai antrean outbox selesai
    else Database Akademik Mati
        Note over Core: Antrean ditunda aman sampai database aktif kembali
    end

    Note over Pengguna,KMeans: Alur 2 — Pengelompokan Profil Siswa / Prioritas Aset
    Pengguna->>Web: Klik Jalankan Pengelompokan
    Web->>Akad: Ambil nilai, kehadiran & siswa (ID disamarkan)
    Web->>Analitik: Simpan fitur ringkas ke fitur_klaster_siswa
    Web->>KMeans: Normalisasi Z-Score + cari jumlah kelompok optimal + K-Means + PCA 2D
    KMeans-->>Web: Centroid, skor pemisahan & koordinat grafik
    Web->>Analitik: Simpan hasil & tampilkan grafik ke pengguna
```

---

### 6. Activity Diagram (Alur Pengisian Data Asli & Penanganan Gangguan Database)

```mermaid
flowchart TD
    Start(("Mulai Menggunakan Sistem")) --> Step1["1. Admin isi Data Master Sekolah (Jurusan, TA, Semester, Kelas, Mapel)"]
    Step1 --> Step2["2. Waka Sarpras isi Ruang/Bengkel, Kategori & Aset"]
    Step2 --> Step3["3. Guru/Admin isi Guru, Rombel, Siswa, Jadwal, Nilai & Kehadiran"]
    Step3 --> CheckDB{"Semua Database Aktif?"}

    CheckDB -->|"Ya"| RunKMeans["4. Jalankan Pengelompokan K-Means & Beri Nama Kelompok"]
    RunKMeans --> Export["5. Unduh Laporan CSV / Cetak PDF"]
    Export --> Finish(["Selesai"])

    CheckDB -->|"Salah Satu Mati"| Isolate["Sistem tetap jalan di database yang aktif (Degradasi Terkendali)"]
    Isolate --> Queue["Perubahan lintas database ditahan di antrean Outbox hingga pulih"]
    Queue --> Finish
```
