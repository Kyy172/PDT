# SIM-KLASTER SMK

Sistem Informasi Akademik & Sarana Prasarana SMK berbasis **Laravel 12** dengan **4 database MySQL terpisah** (*Core*, *Akademik*, *Sarpras*, *Analitik*), **sinkronisasi antrean Outbox/Inbox**, **perlindungan data pribadi siswa (UU PDP)**, dan **analisis pengelompokan K-Means**.

## 3 Peran Pengguna Bawaan
Setelah migrasi dan seeder dijalankan, database dimulai **kosong dari data rekayasa** dan hanya menyediakan 3 akun login awal (kata sandi semua akun: `password123`):
- **Admin Sekolah**: `admin@smk.test`
- **Waka Sarpras**: `sarpras@smk.test`
- **Guru / Wali Kelas**: `guru@smk.test`

## Menjalankan Proyek di Lokal (Laragon)
1. Pastikan **Apache** dan **MySQL** di Laragon aktif.
2. Siapkan 4 database MySQL: `klaster_core`, `klaster_akademik`, `klaster_sarpras`, `klaster_analitik` (plus `*_test` untuk pengujian).
3. Migrasi & isi akun awal:
   ```powershell
   php artisan distribusi:migrate --fresh --seed
   ```
4. Jalankan server web:
   ```powershell
   php artisan serve
   ```
5. Buka `http://127.0.0.1:8000` di browser.

## Dokumentasi & Panduan Penting
- **Panduan Pengisian Data Asli (Urutan + File Template CSV)**: [docs/PANDUAN_PENGISIAN_DATA.md](docs/PANDUAN_PENGISIAN_DATA.md)
- **Panduan Presentasi 5 Tupoksi (UML, Basis Data, Front End, Back End 1, Back End 2)**: [docs/PANDUAN_PRESENTASI_5_TUPOKSI.md](docs/PANDUAN_PRESENTASI_5_TUPOKSI.md)
- **Diagram UML Inti (6 Diagram)**: [docs/uml/UML_SIM_KLASTER_SMK.md](docs/uml/UML_SIM_KLASTER_SMK.md)
- **Keputusan Arsitektur (ADR)**: [docs/adr/](docs/adr/)
