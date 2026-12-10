<?php

namespace App\Http\Controllers;

use App\Domain\Core\Models\Semester;
use App\Domain\Core\Services\AuditService;
use App\Domain\Distribusi\NodeHealth;
use App\Domain\Klaster\Models\KlasterHasil;
use App\Domain\Klaster\Models\KlasterRun;
use App\Domain\Klaster\Services\KlasterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class KlasterController extends Controller
{
    public function __construct(
        private readonly KlasterService $klasterService,
        private readonly NodeHealth $nodeHealth,
        private readonly AuditService $audit
    ) {}

    public function index(Request $request): View
    {
        $domain = $request->input('domain', 'siswa');
        if (! in_array($domain, ['siswa', 'sarpras'], true)) {
            $domain = 'siswa';
        }

        $analitikOnline = $this->nodeHealth->isAvailable('analitik');
        $semesters = $this->nodeHealth->isAvailable('core')
            ? Semester::orderByDesc('is_aktif')->orderByDesc('kode')->get()
            : collect();

        if (! $analitikOnline) {
            $cached = $this->klasterService->getCachedFallback($domain);

            return view('klaster.index', [
                'domain' => $domain,
                'analitikOnline' => false,
                'cached' => $cached,
                'runs' => collect(),
                'activeRun' => null,
                'compareRun' => null,
                'members' => collect(),
                'scatterPoints' => [],
                'identityMap' => [],
                'semesters' => $semesters,
            ]);
        }

        $runs = KlasterRun::where('domain', $domain)
            ->where('status', 'completed')
            ->latest('finished_at')
            ->limit(15)
            ->get();

        $activeRunUlid = $request->input('run') ?: $runs->first()?->ulid;
        $activeRun = $activeRunUlid
            ? KlasterRun::with(['centroids', 'labels'])->where('ulid', $activeRunUlid)->first()
            : null;

        $compareRunUlid = $request->input('compare');
        $compareRun = $compareRunUlid
            ? KlasterRun::with(['centroids', 'labels'])->where('ulid', $compareRunUlid)->first()
            : null;

        $members = collect();
        $scatterPoints = [];
        $identityMap = [];

        if ($activeRun) {
            $members = KlasterHasil::where('run_ulid', $activeRun->ulid)
                ->orderBy('klaster_no')
                ->orderBy('jarak_ke_centroid')
                ->paginate(25)
                ->withQueryString();

            $scatterPoints = KlasterHasil::where('run_ulid', $activeRun->ulid)
                ->limit(400)
                ->get(['entitas_id', 'klaster_no', 'pca_x', 'pca_y', 'rule_based_prioritas', 'fitur_snapshot_json'])
                ->toArray();

            if ($domain === 'siswa' && in_array(Auth::user()->role_slug, ['admin', 'guru'], true)) {
                $identityMap = $this->klasterService->resolveSiswaIdentityMap();
            }
        }

        return view('klaster.index', [
            'domain' => $domain,
            'analitikOnline' => true,
            'cached' => null,
            'runs' => $runs,
            'activeRun' => $activeRun,
            'compareRun' => $compareRun,
            'members' => $members,
            'scatterPoints' => $scatterPoints,
            'identityMap' => $identityMap,
            'semesters' => $semesters,
        ]);
    }

    public function runSiswa(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'semester_ulid' => ['required', 'string'],
            'auto_k' => ['nullable', 'boolean'],
            'k' => ['nullable', 'integer', 'min:2', 'max:6'],
        ]);

        try {
            $autoK = $request->boolean('auto_k', true);
            $run = $this->klasterService->runSiswaClustering(
                $data['semester_ulid'],
                $autoK ? null : (int) ($data['k'] ?? 3),
                $autoK,
                true
            );

            return redirect()
                ->route('klaster.index', ['domain' => 'siswa', 'run' => $run->ulid])
                ->with('success', "Klasterisasi siswa selesai (k={$run->k}, Silhouette={$run->silhouette}, Engine={$run->engine}).");
        } catch (Throwable $e) {
            return back()->withErrors(['klaster' => $e->getMessage()]);
        }
    }

    public function runSarpras(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'auto_k' => ['nullable', 'boolean'],
            'k' => ['nullable', 'integer', 'min:2', 'max:6'],
        ]);

        try {
            $autoK = $request->boolean('auto_k', true);
            $run = $this->klasterService->runSarprasClustering(
                $autoK ? null : (int) ($data['k'] ?? 3),
                $autoK,
                true
            );

            return redirect()
                ->route('klaster.index', ['domain' => 'sarpras', 'run' => $run->ulid])
                ->with('success', "Klasterisasi sarpras selesai (k={$run->k}, Silhouette={$run->silhouette}, Engine={$run->engine}).");
        } catch (Throwable $e) {
            return back()->withErrors(['klaster' => $e->getMessage()]);
        }
    }

    public function storeLabel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'run_ulid' => ['required', 'string'],
            'klaster_no' => ['required', 'integer', 'min:0'],
            'label' => ['required', 'string', 'max:80'],
            'deskripsi' => ['nullable', 'string'],
            'rekomendasi_tindakan' => ['nullable', 'string'],
        ]);

        $this->klasterService->saveLabel(
            $data['run_ulid'],
            (int) $data['klaster_no'],
            $data['label'],
            $data['deskripsi'] ?? null,
            $data['rekomendasi_tindakan'] ?? null
        );

        return back()->with('success', "Label klaster #{$data['klaster_no']} berhasil disimpan oleh pendidik/operator.");
    }
}
