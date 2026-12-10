# ADR-003: Strategi Fragmentasi Vertikal & Kesiapan Partisi Horizontal

## Status
Accepted (Desember 2026)

## Konteks
Satu SMK hanya memiliki ribuan siswa dan ratusan aset. Sharding antar-server menimbulkan kompleksitas tinggi tanpa manfaat, sedangkan pemisahan domain (Akademik vs Sarpras vs Core vs Analitik) memberi isolasi kegagalan dan pemisahan beban analitik.

## Keputusan
1. **Fragmentasi Vertikal Utama**: Pemisahan fisik tabel ke 4 node koneksi (`core`, `akademik`, `sarpras`, `analitik`).
2. **Kesiapan Partisi Horizontal (Fase 4)**: Tabel bervolume tumbuh (`nilai` dan `presensi` di Node 2) menyimpan kolom `tahun_ajaran_id` dan indeks komposit `(tahun_ajaran_id, semester_id, siswa_id)` serta tidak memakai foreign key fisik, sehingga siap dipartisi secara horizontal (`PARTITION BY KEY(tahun_ajaran_id)`) atau diarsip per tahun ajaran tanpa merusak relasi.

## Konsekuensi
- Integritas lintas entitas dan lintas node dijaga di lapisan Service/Repository Laravel memakai ULID + soft delete.
