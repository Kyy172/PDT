<?php

namespace App\Http\Controllers;

use App\Domain\Akademik\Models\Guru;
use App\Domain\Akademik\Models\Jadwal;
use App\Domain\Akademik\Models\Siswa;
use App\Domain\Core\Models\AuditLog;
use App\Domain\Core\Models\Semester;
use App\Domain\Distribusi\NodeHealth;
use App\Domain\Klaster\Models\EtlSyncLog;
use App\Domain\Klaster\Models\KlasterRun;
use App\Domain\Klaster\Services\KlasterService;
use App\Domain\Sarpras\Models\Aset;
use App\Domain\Sarpras\Models\Pemeliharaan;
use App\Domain\Sarpras\Models\Ruang;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly NodeHealth $nodeHealth,
        private readonly KlasterService $klasterService
    ) {}

    public function index(): View
    {
        $nodes = $this->nodeHealth->checkAll();

        $coreOnline = $nodes['core']['status'] === 'online';
        $akadOnline = $nodes['akademik']['status'] === 'online';
        $sarprasOnline = $nodes['sarpras']['status'] === 'online';
        $analitikOnline = $nodes['analitik']['status'] === 'online';

        $akademikStats = [
            'siswa_aktif' => null,
            'guru_aktif' => null,
            'jadwal_tinjauan' => null,
        ];
        if ($akadOnline) {
            $akademikStats = [
                'siswa_aktif' => Siswa::where('status', 'aktif')->count(),
                'guru_aktif' => Guru::where('status', 'aktif')->count(),
                'jadwal_tinjauan' => Jadwal::where('perlu_tinjauan', true)->count(),
            ];
        }

        $sarprasStats = [
            'ruang_aktif' => null,
            'total_aset' => null,
            'alat_praktik' => null,
            'aset_rusak_k3' => null,
            'biaya_pemeliharaan' => null,
        ];
        if ($sarprasOnline) {
            $sarprasStats = [
                'ruang_aktif' => Ruang::where('status', 'aktif')->count(),
                'total_aset' => Aset::where('status', '!=', 'dihapus')->count(),
                'alat_praktik' => Aset::where('is_alat_praktik', true)->count(),
                'aset_rusak_k3' => Aset::where(fn ($q) => $q->where('status', 'rusak')->orWhere('status_k3', 'tidak_layak'))->count(),
                'biaya_pemeliharaan' => (float) Pemeliharaan::sum('biaya'),
            ];
        }

        $latestSiswaRun = null;
        $latestSarprasRun = null;
        $lastEtlAt = null;
        $usingCachedKlaster = false;

        if ($analitikOnline) {
            $latestSiswaRun = KlasterRun::with(['centroids', 'labels'])->where('domain', 'siswa')->where('status', 'completed')->latest('finished_at')->first();
            $latestSarprasRun = KlasterRun::with(['centroids', 'labels'])->where('domain', 'sarpras')->where('status', 'completed')->latest('finished_at')->first();
            $lastEtlAt = EtlSyncLog::where('status', 'berhasil')->latest('data_as_of')->value('data_as_of');
        } else {
            $usingCachedKlaster = true;
            $latestSiswaRun = $this->klasterService->getCachedFallback('siswa');
            $latestSarprasRun = $this->klasterService->getCachedFallback('sarpras');
        }

        $activeSemester = $coreOnline ? Semester::where('is_aktif', true)->first() : null;
        $recentAudits = $coreOnline ? AuditLog::latest('created_at')->limit(6)->get() : collect();
        $pendingOutboxTotal = $coreOnline ? (int) DB::connection('core')->table('outbox_event')->where('status', 'pending')->count() : 0;

        return view('dashboard', compact(
            'nodes',
            'coreOnline',
            'akadOnline',
            'sarprasOnline',
            'analitikOnline',
            'akademikStats',
            'sarprasStats',
            'latestSiswaRun',
            'latestSarprasRun',
            'lastEtlAt',
            'usingCachedKlaster',
            'activeSemester',
            'recentAudits',
            'pendingOutboxTotal'
        ));
    }
}
