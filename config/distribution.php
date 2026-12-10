<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi 4-Node Basis Data Terdistribusi
    |--------------------------------------------------------------------------
    */
    'nodes' => [
        'core' => [
            'name' => 'Node 1 — Core',
            'connection' => 'core',
            'role' => 'Autentikasi, RBAC, Master Referensi, Audit Log, UU PDP, Outbox',
            'critical' => true,
            'replication_role' => 'source',
        ],
        'akademik' => [
            'name' => 'Node 2 — Akademik',
            'connection' => 'akademik',
            'role' => 'Siswa, Guru, Rombel, Nilai, Presensi, Jadwal, PKL, Uji Kompetensi',
            'critical' => false,
            'replication_role' => 'source_and_replica',
        ],
        'sarpras' => [
            'name' => 'Node 3 — Sarpras',
            'connection' => 'sarpras',
            'role' => 'Ruang/Bengkel, Aset & Alat Praktik, Kondisi, Pemeliharaan, K3, Peminjaman',
            'critical' => false,
            'replication_role' => 'source_and_replica',
        ],
        'analitik' => [
            'name' => 'Node 4 — Analitik',
            'connection' => 'analitik',
            'role' => 'Snapshot ETL Teranonimisasi, Fitur Klaster, Hasil K-Means & Pelabelan',
            'critical' => false,
            'replication_role' => 'sink',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Peta Alokasi Entitas -> Koneksi Node (DataLocator)
    |--------------------------------------------------------------------------
    */
    'entities' => [
        // Node 1 Core
        'users' => 'core',
        'roles' => 'core',
        'permissions' => 'core',
        'kompetensi_keahlian' => 'core',
        'tahun_ajaran' => 'core',
        'semester' => 'core',
        'kelas_ref' => 'core',
        'mapel_ref' => 'core',
        'audit_log' => 'core',
        'pdp_consent_log' => 'core',
        'backup_uji_log' => 'core',

        // Node 2 Akademik
        'siswa' => 'akademik',
        'guru' => 'akademik',
        'rombel' => 'akademik',
        'keanggotaan_rombel' => 'akademik',
        'nilai' => 'akademik',
        'presensi' => 'akademik',
        'jadwal' => 'akademik',
        'pkl_penempatan' => 'akademik',
        'uji_kompetensi' => 'akademik',
        'tahun_ajaran_replika' => 'akademik',
        'semester_replika' => 'akademik',
        'kelas_ref_replika' => 'akademik',
        'mapel_ref_replika' => 'akademik',
        'kompetensi_replika' => 'akademik',
        'ruang_ref' => 'akademik',

        // Node 3 Sarpras
        'ruang' => 'sarpras',
        'kategori_aset' => 'sarpras',
        'aset' => 'sarpras',
        'kondisi_aset' => 'sarpras',
        'pemeliharaan' => 'sarpras',
        'peminjaman_ruang' => 'sarpras',

        // Node 4 Analitik
        'etl_sync_log' => 'analitik',
        'fitur_klaster_siswa' => 'analitik',
        'fitur_klaster_sarpras' => 'analitik',
        'klaster_run' => 'analitik',
        'klaster_hasil' => 'analitik',
        'klaster_centroid' => 'analitik',
        'klaster_label' => 'analitik',
    ],

    /*
    |--------------------------------------------------------------------------
    | Aturan Replikasi Data Referensi (Transactional Outbox -> Inbox)
    |--------------------------------------------------------------------------
    */
    'replication' => [
        'kompetensi_keahlian' => ['source' => 'core', 'targets' => ['akademik', 'sarpras']],
        'tahun_ajaran' => ['source' => 'core', 'targets' => ['akademik']],
        'semester' => ['source' => 'core', 'targets' => ['akademik']],
        'kelas_ref' => ['source' => 'core', 'targets' => ['akademik']],
        'mapel_ref' => ['source' => 'core', 'targets' => ['akademik']],
        'ruang' => ['source' => 'sarpras', 'targets' => ['akademik']],
    ],

    'outbox' => [
        'max_attempts' => 10,
        'batch_size' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Layanan Klasterisasi & Privasi (UU PDP)
    |--------------------------------------------------------------------------
    */
    'klaster' => [
        'engine' => env('KLASTER_ENGINE', 'auto'), // auto | python | php
        'service_url' => env('KLASTER_SERVICE_URL', 'http://127.0.0.1:8001'),
        'timeout' => (int) env('KLASTER_SERVICE_TIMEOUT', 30),
        'min_cluster_sample_warning' => 30,
        'pseudonym_salt' => env('APP_KEY', 'sim-klaster-smk-salt'),
    ],
];
