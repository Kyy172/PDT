# ADR-004: Kepatuhan UU PDP (UU No. 27 Tahun 2022) dan Etika Klasterisasi

## Status
Accepted (Desember 2026)

## Konteks
Sistem menyimpan data pribadi peserta didik SMK. PRD v2.0 mewajibkan perlindungan data anak, enkripsi, audit log, dan larangan membawa identitas asli ke Node Analitik maupun menstigma siswa.

## Keputusan
1. **Enkripsi At-Rest**: Atribut sensitif siswa (`alamat_encrypted`, `kontak_ortu_encrypted`, `nik_encrypted`) dienkripsi memakai Laravel `encrypted` cast (`AES-256-CBC` dengan `APP_KEY`).
2. **Data Masking & Audit**: Tampilan daftar menampilkan versi tersamar (masked); pembukaan/perubahan/ekspor dicatat ke `audit_log` di Node Core.
3. **Pseudonimisasi ke Node 4**: `fitur_klaster_siswa` dan `klaster_hasil` hanya menyimpan `pseudonim_id = HMAC-SHA256(siswa.ulid, salt)`. Pemetaan kembali hanya terjadi di memori aplikasi untuk peran berwenang (`admin`, `kepala_sekolah`, `waka_kurikulum`, `kaprog`, `guru`).
4. **Human-in-the-Loop**: Label klaster tidak dihasilkan otomatis sebagai vonis, melainkan ditetapkan secara manual oleh pendidik setelah meninjau centroid.

## Konsekuensi
- Node 4 aman dianalisis/dibagikan untuk riset tanpa kebocoran identitas siswa.
