<?php

namespace App\Http\Controllers;

use App\Domain\Akademik\Models\Siswa;
use App\Domain\Core\Models\AuditLog;
use App\Domain\Core\Models\BackupUjiLog;
use App\Domain\Core\Models\KelasRef;
use App\Domain\Core\Models\KompetensiKeahlian;
use App\Domain\Core\Models\MapelRef;
use App\Domain\Core\Models\PdpConsentLog;
use App\Domain\Core\Models\Role;
use App\Domain\Core\Models\Semester;
use App\Domain\Core\Models\TahunAjaran;
use App\Domain\Core\Models\User;
use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\MasterReferensiService;
use App\Domain\Distribusi\BackupService;
use App\Domain\Distribusi\InboxConsumer;
use App\Domain\Distribusi\NodeHealth;
use App\Domain\Klaster\Models\EtlSyncLog;
use App\Domain\Klaster\Models\KlasterCentroid;
use App\Domain\Klaster\Models\KlasterHasil;
use App\Domain\Klaster\Models\KlasterRun;
use App\Domain\Klaster\Services\EtlService;
use App\Domain\Sarpras\Models\Aset;
use App\Domain\Sarpras\Models\Ruang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DistribusiController extends Controller
{
    public function __construct(
        private readonly NodeHealth $nodeHealth,
        private readonly InboxConsumer $inbox,
        private readonly EtlService $etl,
        private readonly MasterReferensiService $masterService,
        private readonly BackupService $backupService,
        private readonly AuditService $audit
    ) {}

    public function peta(): View
    {
        $nodes = $this->nodeHealth->checkAll();
        $distributionMap = $this->nodeHealth->distributionMap();

        $outboxEvents = collect();
        foreach (['core', 'sarpras', 'akademik'] as $node) {
            if ($nodes[$node]['status'] === 'online') {
                $events = DB::connection($node)->table('outbox_event')
                    ->orderByDesc('id')
                    ->limit(15)
                    ->get()
                    ->map(fn ($e) => (object) array_merge((array) $e, ['source_node' => $node]));
                $outboxEvents = $outboxEvents->merge($events);
            }
        }
        $outboxEvents = $outboxEvents->sortByDesc('created_at')->take(20);

        $etlLogs = $nodes['analitik']['status'] === 'online'
            ? EtlSyncLog::latest('id')->limit(8)->get()
            : collect();

        $backupLogs = $nodes['core']['status'] === 'online'
            ? BackupUjiLog::latest('executed_at')->limit(8)->get()
            : collect();

        return view('distribusi.peta', compact('nodes', 'distributionMap', 'outboxEvents', 'etlLogs', 'backupLogs'));
    }

    public function triggerSync(): RedirectResponse
    {
        $res = $this->inbox->dispatchPending();

        return back()->with('success', "Sinkronisasi Outbox->Inbox selesai: {$res['processed']} diproses, {$res['skipped_duplicate']} duplikat dilewati, {$res['deferred_offline']} ditunda (node offline).");
    }

    public function triggerEtl(): RedirectResponse
    {
        try {
            $semUlid = Semester::where('is_aktif', true)->value('ulid');
            $msgs = [];
            if ($semUlid) {
                $s = $this->etl->syncSiswaFeatures($semUlid);
                $msgs[] = "Siswa: {$s['records']} rekaman ({$s['duration_ms']} ms)";
            }
            $r = $this->etl->syncSarprasFeatures();
            $msgs[] = "Sarpras: {$r['records']} rekaman ({$r['duration_ms']} ms)";

            return back()->with('success', 'ETL ke Node 4 selesai — ' . implode(' | ', $msgs));
        } catch (Throwable $e) {
            return back()->withErrors(['etl' => $e->getMessage()]);
        }
    }

    public function toggleSimulateNode(Request $request, string $node): RedirectResponse
    {
        $down = $request->boolean('down');
        $this->nodeHealth->setSimulatedDown($node, $down);
        $state = $down ? 'OFFLINE (simulasi)' : 'ONLINE';
        $this->audit->record('simulate_node', 'core', 'node_health', $node, "Simulasi status node {$node} -> {$state}");

        return back()->with('success', "Node [{$node}] disetel ke status {$state}.");
    }

    public function masterIndex(): View
    {
        $kompetensis = KompetensiKeahlian::orderBy('kode')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('kode')->get();
        $semesters = Semester::orderByDesc('kode')->get();
        $kelasRefs = KelasRef::orderBy('tingkat')->orderBy('kode')->get();
        $mapelRefs = MapelRef::orderBy('kode')->get();

        return view('core.master', compact('kompetensis', 'tahunAjarans', 'semesters', 'kelasRefs', 'mapelRefs'));
    }

    public function kompetensiStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:120'],
            'bidang_keahlian' => ['nullable', 'string', 'max:120'],
        ]);
        $data['is_active'] = true;
        $this->masterService->createKompetensi($data);

        return back()->with('success', 'Kompetensi Keahlian ditambahkan & dikirim ke Node Akademik dan Sarpras via Outbox.');
    }

    public function tahunAjaranStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:60'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);
        $data['is_aktif'] = $request->boolean('is_aktif');
        $this->masterService->createTahunAjaran($data);

        return back()->with('success', 'Tahun Ajaran ditambahkan & direplikasi ke Node Akademik.');
    }

    public function tahunAjaranActivate(string $ulid): RedirectResponse
    {
        $ta = TahunAjaran::where('ulid', $ulid)->firstOrFail();
        $this->masterService->activateTahunAjaran($ta);

        return back()->with('success', "Tahun Ajaran {$ta->nama} diaktifkan & disinkronkan ke Node Akademik.");
    }

    public function semesterStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun_ajaran_ulid' => ['required', 'string'],
            'kode' => ['required', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:80'],
            'tipe' => ['required', 'in:Ganjil,Genap'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);
        $data['is_aktif'] = $request->boolean('is_aktif');
        $this->masterService->createSemester($data);

        return back()->with('success', 'Semester ditambahkan & direplikasi ke Node Akademik.');
    }

    public function semesterActivate(string $ulid): RedirectResponse
    {
        $sem = Semester::where('ulid', $ulid)->firstOrFail();
        $this->masterService->activateSemester($sem);

        return back()->with('success', "Semester {$sem->nama} diaktifkan & disinkronkan.");
    }

    public function kelasRefStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20'],
            'tingkat' => ['required', 'integer', 'min:10', 'max:12'],
            'nama' => ['required', 'string', 'max:60'],
        ]);
        $data['is_active'] = true;
        $this->masterService->createKelasRef($data);

        return back()->with('success', 'Kelas referensi ditambahkan & direplikasi.');
    }

    public function mapelRefStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:120'],
            'kelompok' => ['required', 'in:Umum,Kejuruan,Muatan Lokal'],
            'kkm' => ['required', 'integer', 'min:50', 'max:100'],
            'kompetensi_keahlian_ulid' => ['nullable', 'string'],
        ]);
        $data['is_active'] = true;
        $this->masterService->createMapelRef($data);

        return back()->with('success', 'Mapel referensi ditambahkan & direplikasi.');
    }

    public function usersIndex(): View
    {
        $users = User::orderBy('role_slug')->orderBy('name')->paginate(20);
        $roles = Role::with('permissions')->orderBy('id')->get();
        $kompetensis = KompetensiKeahlian::orderBy('kode')->get();

        return view('core.users', compact('users', 'roles', 'kompetensis'));
    }

    public function userStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:core.users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_slug' => ['required', 'string'],
            'kompetensi_keahlian_ulid' => ['nullable', 'string'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_slug' => $data['role_slug'],
            'kompetensi_keahlian_ulid' => $data['kompetensi_keahlian_ulid'] ?? null,
            'is_active' => true,
        ]);

        if ($role = Role::where('slug', $data['role_slug'])->first()) {
            $user->roles()->sync([$role->id]);
        }

        $this->audit->record('create', 'core', 'users', (string) $user->id, "Buat akun pengguna {$user->email} ({$user->role_slug})");

        return back()->with('success', 'Pengguna berhasil dibuat.');
    }

    public function userToggle(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $user->update(['is_active' => ! $user->is_active]);
        $this->audit->record('toggle_active', 'core', 'users', (string) $user->id, "Status akun {$user->email} -> " . ($user->is_active ? 'aktif' : 'nonaktif'));

        return back()->with('success', 'Status pengguna diperbarui.');
    }

    public function auditIndex(): View
    {
        $audits = AuditLog::latest('created_at')->paginate(25);

        return view('core.audit-pdp', compact('audits'));
    }

    public function pdpStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'siswa_ulid' => ['required', 'string'],
            'subjek_nama' => ['required', 'string', 'max:120'],
            'tujuan_pemrosesan' => ['required', 'string', 'max:180'],
            'status_persetujuan' => ['required', 'in:disetujui,ditolak,dicabut'],
            'tanggal_persetujuan' => ['required', 'date'],
            'wali_penandatangan' => ['required', 'string', 'max:120'],
            'keterangan' => ['nullable', 'string'],
        ]);
        $data['dicatat_oleh'] = auth()->id();

        $log = PdpConsentLog::create($data);
        $this->audit->record('create', 'core', 'pdp_consent_log', $log->ulid, "Catat persetujuan UU PDP untuk {$log->subjek_nama} ({$log->status_persetujuan})");

        return back()->with('success', 'Log persetujuan pemrosesan data anak (UU PDP) berhasil dicatat.');
    }

    public function backupIndex(): View
    {
        $logs = BackupUjiLog::latest('executed_at')->paginate(20);

        return view('core.backup', compact('logs'));
    }

    public function backupRun(): RedirectResponse
    {
        $results = $this->backupService->backupAllNodes();
        $ok = collect($results)->where('status', 'berhasil')->count();

        return back()->with('success', "Backup selesai: {$ok}/4 node berhasil di-dump ke storage/app/backups.");
    }

    public function backupVerify(string $node): RedirectResponse
    {
        $res = $this->backupService->verifyLatestBackup($node);

        return $res['status'] === 'berhasil'
            ? back()->with('success', "Uji restore node [{$node}] BERHASIL: {$res['note']}")
            : back()->withErrors(['backup' => "Uji restore node [{$node}] GAGAL: {$res['note']}"]);
    }

    public function laporanIndex(): View
    {
        $runs = $this->nodeHealth->isAvailable('analitik')
            ? KlasterRun::where('status', 'completed')->latest('finished_at')->limit(20)->get()
            : collect();

        return view('laporan.index', compact('runs'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $jenis = $request->input('jenis', 'klaster_siswa');
        $filename = "laporan_{$jenis}_" . now()->format('Ymd_His') . '.csv';
        $this->audit->record('export_csv', 'core', 'laporan', $jenis, "Ekspor CSV laporan {$jenis}");

        return response()->streamDownload(function () use ($jenis, $request) {
            $out = fopen('php://output', 'w');
            if ($jenis === 'aset_sarpras') {
                fputcsv($out, ['Kode Aset', 'Nama Aset', 'Alat Praktik', 'Tahun Perolehan', 'Nilai Perolehan', 'Status K3', 'Status']);
                Aset::orderBy('kode')->chunk(200, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        fputcsv($out, [$r->kode, $r->nama, $r->is_alat_praktik ? 'Ya' : 'Tidak', $r->tahun_perolehan, $r->nilai_perolehan, $r->status_k3, $r->status]);
                    }
                });
            } else {
                $runUlid = $request->input('run_ulid') ?: KlasterRun::where('status', 'completed')->latest('finished_at')->value('ulid');
                fputcsv($out, ['Run ULID', 'Entitas ID (Pseudonim/Aset)', 'Klaster No', 'Jarak ke Centroid', 'PCA X', 'PCA Y', 'Rule-Based Prioritas']);
                if ($runUlid) {
                    KlasterHasil::where('run_ulid', $runUlid)->orderBy('klaster_no')->chunk(200, function ($rows) use ($out) {
                        foreach ($rows as $r) {
                            fputcsv($out, [$r->run_ulid, $r->entitas_id, $r->klaster_no, $r->jarak_ke_centroid, $r->pca_x, $r->pca_y, $r->rule_based_prioritas ?? '-']);
                        }
                    });
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function laporanPrint(Request $request): View
    {
        $run = KlasterRun::with(['centroids', 'labels'])
            ->when($request->filled('run_ulid'), fn ($q) => $q->where('ulid', $request->string('run_ulid')))
            ->where('status', 'completed')
            ->latest('finished_at')
            ->first();

        $centroids = $run ? KlasterCentroid::where('run_ulid', $run->ulid)->orderBy('klaster_no')->get() : collect();
        $this->audit->record('print_report', 'analitik', 'laporan', $run?->ulid, 'Buka tampilan cetak laporan PDF');

        return view('laporan.print', compact('run', 'centroids'));
    }
}
