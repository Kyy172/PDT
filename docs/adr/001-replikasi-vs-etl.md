# ADR-001: Replikasi Data Referensi & Analitik (Transactional Outbox + ETL vs Multi-Source Replication)

## Status
Accepted (Desember 2026)

## Konteks
Sistem terdistribusi atas 4 node MySQL (`core`, `akademik`, `sarpras`, `analitik`). Data referensi (`tahun_ajaran`, `semester`, `kelas_ref`, `mapel_ref`, `kompetensi_keahlian`, `ruang`) perlu dibaca secara lokal tanpa join lintas instance dan tanpa 2PC/XA.

## Keputusan
1. **Data Referensi (`core` -> `akademik`/`sarpras`, `sarpras` -> `akademik`)**: Menggunakan pola **Transactional Outbox + Idempotent Inbox Consumer** berbasis ULID `event_id`.
2. **Data Analitik (`akademik` + `sarpras` -> `analitik`)**: Menggunakan **ETL Terjadwal & On-Demand** berbasis `updated_at` / snapshot dengan pseudonimisasi ID siswa sebelum masuk ke Node 4.

## Konsekuensi
- **Kelebihan**: Dapat berjalan baik pada 4 database terpisah maupun 4 container Docker MySQL terpisah tanpa konfigurasi GTID/binlog multi-source yang rapuh; mendukung degradasi terkendali saat satu node mati (outbox menunggu dan retry).
- **Kekurangan**: Eventual consistency (lag beberapa detik antara perubahan master dan replika). Dashboard menampilkan `data_as_of` untuk transparansi.
