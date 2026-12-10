# Klaster Service (FastAPI + scikit-learn)

Layanan klasterisasi K-Means terpisah untuk Node 4 Analitik.

## Menjalankan Lokal
```bash
pip install -r requirements.txt
uvicorn app:app --host 0.0.0.0 --port 8001
```

Laravel akan memanggil layanan ini via `KLASTER_SERVICE_URL` (default `http://127.0.0.1:8001`). Jika layanan tidak aktif dan `KLASTER_ENGINE=auto`, Laravel otomatis menggunakan `PhpKMeansFallbackService`.
