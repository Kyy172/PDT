# ADR-002: Mesin Klasterisasi K-Means (FastAPI + scikit-learn dengan Fallback PHP Native)

## Status
Accepted (Desember 2026)

## Konteks
PRD mengharuskan algoritma K-Means dengan normalisasi z-score, penentuan `k` otomatis lewat Elbow + Silhouette (rentang `k = 2..6`), proyeksi PCA 2D untuk scatter plot, dan pembanding rule-based untuk sampel kecil Sarpras (`n < 30`). Di sisi lain, lingkungan lokal Windows tidak selalu menjalankan Docker/Python FastAPI setiap saat.

## Keputusan
Menggunakan **arsitektur hybrid (`auto`)**:
1. **Primary Engine**: Layanan terpisah Python (`klaster-service/` dengan FastAPI + scikit-learn + numpy) dipanggil via HTTP internal.
2. **Automatic Fallback Engine**: Implementasi K-Means + Z-Score + Silhouette + Elbow + 2D PCA native di Laravel (`PhpKMeansFallbackService`) yang otomatis aktif jika `klaster-service` tidak terjangkau atau `KLASTER_ENGINE=php`.

## Konsekuensi
- Sistem tetap 100% fungsional secara end-to-end baik dengan Docker/Python aktif maupun pada Laragon/PHP-only.
- Setiap `klaster_run` mencatat kolom `engine` (`python` atau `php_fallback`) untuk auditabilitas ilmiah.
