<?php

use App\Http\Controllers\AkademikController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistribusiController;
use App\Http\Controllers\KlasterController;
use App\Http\Controllers\SarprasController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Modul Akademik (Node 2) — Admin & Guru/Wali Kelas (Waka Sarpras read-only bila diperlukan)
    Route::prefix('akademik')->name('akademik.')->group(function () {
        Route::get('/siswa', [AkademikController::class, 'siswaIndex'])->name('siswa.index');
        Route::post('/siswa', [AkademikController::class, 'siswaStore'])
            ->middleware('role:admin,guru')
            ->name('siswa.store');
        Route::post('/siswa/{ulid}/reveal', [AkademikController::class, 'siswaRevealPdp'])
            ->middleware('role:admin,guru')
            ->name('siswa.reveal');
        Route::delete('/siswa/{ulid}', [AkademikController::class, 'siswaDestroy'])
            ->middleware('role:admin')
            ->name('siswa.destroy');

        Route::get('/jadwal', [AkademikController::class, 'jadwalIndex'])->name('jadwal.index');
        Route::post('/guru', [AkademikController::class, 'guruStore'])
            ->middleware('role:admin,guru')
            ->name('guru.store');
        Route::post('/rombel', [AkademikController::class, 'rombelStore'])
            ->middleware('role:admin,guru')
            ->name('rombel.store');
        Route::post('/jadwal', [AkademikController::class, 'jadwalStore'])
            ->middleware('role:admin,guru')
            ->name('jadwal.store');
        Route::post('/jadwal/{ulid}/resolve', [AkademikController::class, 'jadwalResolveReview'])
            ->middleware('role:admin,guru')
            ->name('jadwal.resolve');

        Route::get('/nilai-presensi', [AkademikController::class, 'nilaiPresensiIndex'])->name('nilai_presensi.index');
        Route::post('/nilai', [AkademikController::class, 'nilaiStore'])
            ->middleware('role:admin,guru')
            ->name('nilai.store');
        Route::post('/presensi', [AkademikController::class, 'presensiStore'])
            ->middleware('role:admin,guru')
            ->name('presensi.store');
    });

    // Modul Sarpras (Node 3) — Admin & Waka Sarpras
    Route::prefix('sarpras')->name('sarpras.')->group(function () {
        Route::get('/ruang', [SarprasController::class, 'ruangIndex'])->name('ruang.index');
        Route::post('/ruang', [SarprasController::class, 'ruangStore'])
            ->middleware('role:admin,waka_sarpras')
            ->name('ruang.store');
        Route::post('/ruang/{ulid}/status', [SarprasController::class, 'ruangUpdateStatus'])
            ->middleware('role:admin,waka_sarpras')
            ->name('ruang.status');

        Route::get('/aset', [SarprasController::class, 'asetIndex'])->name('aset.index');
        Route::post('/kategori', [SarprasController::class, 'kategoriStore'])
            ->middleware('role:admin,waka_sarpras')
            ->name('kategori.store');
        Route::post('/aset', [SarprasController::class, 'asetStore'])
            ->middleware('role:admin,waka_sarpras')
            ->name('aset.store');
        Route::post('/kondisi', [SarprasController::class, 'kondisiStore'])
            ->middleware('role:admin,waka_sarpras')
            ->name('kondisi.store');
        Route::post('/pemeliharaan', [SarprasController::class, 'pemeliharaanStore'])
            ->middleware('role:admin,waka_sarpras')
            ->name('pemeliharaan.store');

        Route::get('/peminjaman', [SarprasController::class, 'peminjamanIndex'])->name('peminjaman.index');
        Route::post('/peminjaman', [SarprasController::class, 'peminjamanStore'])
            ->middleware('role:admin,waka_sarpras,guru')
            ->name('peminjaman.store');
    });

    // Modul Klasterisasi (Node 4 Analitik)
    Route::prefix('klaster')->name('klaster.')->group(function () {
        Route::get('/', [KlasterController::class, 'index'])->name('index');
        Route::post('/run-siswa', [KlasterController::class, 'runSiswa'])
            ->middleware('role:admin,guru')
            ->name('run.siswa');
        Route::post('/run-sarpras', [KlasterController::class, 'runSarpras'])
            ->middleware('role:admin,waka_sarpras')
            ->name('run.sarpras');
        Route::post('/label', [KlasterController::class, 'storeLabel'])
            ->middleware('role:admin,waka_sarpras,guru')
            ->name('label.store');
    });

    // Ekspor Laporan CSV / Cetak PDF
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/csv', [DistribusiController::class, 'exportCsv'])->name('csv');
        Route::get('/print', [DistribusiController::class, 'laporanPrint'])->name('print');
    });

    // Modul Distribusi & Administrasi (Khusus Admin)
    Route::prefix('distribusi')->name('distribusi.')->middleware('role:admin')->group(function () {
        Route::get('/peta', [DistribusiController::class, 'peta'])->name('peta');
        Route::post('/sync', [DistribusiController::class, 'triggerSync'])->name('sync');
        Route::post('/etl', [DistribusiController::class, 'triggerEtl'])->name('etl');
        Route::post('/simulate/{node}', [DistribusiController::class, 'toggleSimulateNode'])->name('simulate');
    });

    Route::prefix('core')->name('core.')->middleware('role:admin')->group(function () {
        Route::get('/master', [DistribusiController::class, 'masterIndex'])->name('master.index');
        Route::post('/kompetensi', [DistribusiController::class, 'kompetensiStore'])->name('kompetensi.store');
        Route::post('/tahun-ajaran', [DistribusiController::class, 'tahunAjaranStore'])->name('tahun_ajaran.store');
        Route::post('/tahun-ajaran/{ulid}/activate', [DistribusiController::class, 'tahunAjaranActivate'])->name('tahun_ajaran.activate');
        Route::post('/semester', [DistribusiController::class, 'semesterStore'])->name('semester.store');
        Route::post('/semester/{ulid}/activate', [DistribusiController::class, 'semesterActivate'])->name('semester.activate');
        Route::post('/kelas-ref', [DistribusiController::class, 'kelasRefStore'])->name('kelas_ref.store');
        Route::post('/mapel-ref', [DistribusiController::class, 'mapelRefStore'])->name('mapel_ref.store');

        Route::get('/users', [DistribusiController::class, 'usersIndex'])->name('users.index');
        Route::post('/users', [DistribusiController::class, 'userStore'])->name('users.store');
        Route::post('/users/{id}/toggle', [DistribusiController::class, 'userToggle'])->name('users.toggle');

        Route::get('/audit', [DistribusiController::class, 'auditIndex'])->name('audit.index');

        Route::post('/backup/run', [DistribusiController::class, 'backupRun'])->name('backup.run');
        Route::post('/backup/verify/{node}', [DistribusiController::class, 'backupVerify'])->name('backup.verify');
    });
});
