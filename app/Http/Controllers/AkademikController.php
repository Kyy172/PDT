<?php

namespace App\Http\Controllers;

use App\Domain\Akademik\Models\Guru;
use App\Domain\Akademik\Models\Jadwal;
use App\Domain\Akademik\Models\Nilai;
use App\Domain\Akademik\Models\Presensi;
use App\Domain\Akademik\Models\Rombel;
use App\Domain\Akademik\Models\Siswa;
use App\Domain\Akademik\Services\AkademikService;
use App\Domain\Core\Services\AuditService;
use App\Domain\Distribusi\NodeHealth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class AkademikController extends Controller
{
    public function __construct(
        private readonly AkademikService $akademik,
        private readonly NodeHealth $nodeHealth,
        private readonly AuditService $audit
    ) {}

    private function checkAkademikAvailable(): ?View
    {
        if (! $this->nodeHealth->isAvailable('akademik')) {
            return view('errors.node-degraded', [
                'nodeName' => 'Node 2 — Akademik',
                'message' => 'Node 2 (Akademik) saat ini sedang offline atau terputus. Modul Sarpras tetap beroperasi secara mandiri.',
            ]);
        }

        return null;
    }

    public function siswaIndex(Request $request): View
    {
        if ($degraded = $this->checkAkademikAvailable()) {
            return $degraded;
        }

        $replicas = $this->akademik->getLocalReplicas();
        $kompetensiMap = $replicas['kompetensi']->keyBy('ulid');

        $query = Siswa::query()->orderBy('nis');

        if ($request->filled('kompetensi')) {
            $query->where('kompetensi_keahlian_ulid', $request->string('kompetensi'));
        }

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(fn ($sub) => $sub->where('nama', 'like', "%{$q}%")->orWhere('nis', 'like', "%{$q}%"));
        }

        $siswas = $query->paginate(15)->withQueryString();
        $siswas->getCollection()->transform(function (Siswa $s) use ($kompetensiMap) {
            $masked = $this->akademik->maskSiswaAttributes($s);
            $s->setAttribute('nik_masked', $masked['nik_masked']);
            $s->setAttribute('kontak_masked', $masked['kontak_masked']);
            $s->setAttribute('alamat_masked', $masked['alamat_masked']);
            $s->setAttribute('kompetensi_nama', $kompetensiMap->get($s->kompetensi_keahlian_ulid)?->kode ?? '-');

            return $s;
        });

        $revealedId = session('revealed_siswa_ulid');

        return view('akademik.siswa', compact('siswas', 'replicas', 'revealedId'));
    }

    public function siswaStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nis' => ['required', 'string', 'max:30'],
            'nisn' => ['nullable', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:120'],
            'jk' => ['required', 'in:L,P'],
            'tgl_lahir' => ['required', 'date'],
            'kompetensi_keahlian_ulid' => ['nullable', 'string'],
            'alamat_encrypted' => ['nullable', 'string'],
            'kontak_ortu_encrypted' => ['nullable', 'string'],
            'nik_encrypted' => ['nullable', 'string'],
            'status' => ['required', 'in:aktif,lulus,pindah,nonaktif'],
        ]);

        $this->akademik->createSiswa($data);

        return back()->with('success', 'Data siswa berhasil disimpan ke Node 2 Akademik (data sensitif terenkripsi UU PDP).');
    }

    public function siswaRevealPdp(string $ulid): RedirectResponse
    {
        $siswa = Siswa::where('ulid', $ulid)->firstOrFail();
        $this->audit->record('reveal_pdp', 'akademik', 'siswa', $siswa->ulid, "Buka data pribadi terenkripsi siswa {$siswa->nis} (UU PDP)");

        return back()->with('revealed_siswa_ulid', $siswa->ulid)->with('success', "Data terenkripsi untuk {$siswa->nama} dibuka sementara (tercatat di Audit Log).");
    }

    public function siswaDestroy(string $ulid): RedirectResponse
    {
        $siswa = Siswa::where('ulid', $ulid)->firstOrFail();
        $this->akademik->deleteSiswa($siswa);

        return back()->with('success', "Siswa {$siswa->nama} dinonaktifkan (soft-delete sesuai aturan referensi lintas node & UU PDP).");
    }

    public function jadwalIndex(): View
    {
        if ($degraded = $this->checkAkademikAvailable()) {
            return $degraded;
        }

        $replicas = $this->akademik->getLocalReplicas();
        $rombels = Rombel::orderBy('nama')->get()->keyBy('ulid');
        $gurus = Guru::orderBy('nama')->get()->keyBy('ulid');
        $mapelMap = $replicas['mapel_ref']->keyBy('ulid');
        $ruangMap = $replicas['ruang_ref']->keyBy('ulid');

        $jadwals = Jadwal::orderByRaw("FIELD(hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')")->orderBy('jam_mulai')->paginate(20);

        return view('akademik.jadwal', compact('jadwals', 'replicas', 'rombels', 'gurus', 'mapelMap', 'ruangMap'));
    }

    public function guruStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nip' => ['required', 'string', 'max:35'],
            'nama' => ['required', 'string', 'max:120'],
            'jenis_ptk' => ['required', 'in:Guru Mapel,Guru Produktif,Guru BK,Kepala Bengkel'],
            'kompetensi_keahlian_ulid' => ['nullable', 'string'],
        ]);
        $data['status'] = 'aktif';

        $this->akademik->createGuru($data);

        return back()->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function rombelStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun_ajaran_ulid' => ['required', 'string'],
            'kelas_ref_ulid' => ['required', 'string'],
            'kompetensi_keahlian_ulid' => ['nullable', 'string'],
            'wali_guru_ulid' => ['nullable', 'string'],
            'nama' => ['required', 'string', 'max:80'],
            'tingkat' => ['required', 'integer', 'min:10', 'max:12'],
        ]);

        $this->akademik->createRombel($data);

        return back()->with('success', 'Data kelas / rombel berhasil dibuat.');
    }

    public function jadwalStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rombel_ulid' => ['required', 'string'],
            'semester_ulid' => ['required', 'string'],
            'mapel_ref_ulid' => ['required', 'string'],
            'guru_ulid' => ['required', 'string'],
            'ruang_ref_ulid' => ['required', 'string'],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'jam_mulai' => ['required'],
            'jam_selesai' => ['required', 'after:jam_mulai'],
        ]);

        try {
            $this->akademik->createJadwal($data);

            return back()->with('success', 'Jadwal berhasil disimpan (divalidasi terhadap ruang_ref lokal tanpa query lintas node).');
        } catch (Throwable $e) {
            return back()->withErrors(['jadwal' => $e->getMessage()])->withInput();
        }
    }

    public function jadwalResolveReview(Request $request, string $ulid): RedirectResponse
    {
        $jadwal = Jadwal::where('ulid', $ulid)->firstOrFail();
        $this->akademik->resolveJadwalReview($jadwal, $request->input('ruang_ref_ulid'));

        return back()->with('success', 'Status tinjauan jadwal telah diselesaikan.');
    }

    public function nilaiPresensiIndex(Request $request): View
    {
        if ($degraded = $this->checkAkademikAvailable()) {
            return $degraded;
        }

        $replicas = $this->akademik->getLocalReplicas();
        $activeSemester = $replicas['semester']->firstWhere('is_aktif', true) ?? $replicas['semester']->first();
        $semesterUlid = $request->input('semester_ulid', $activeSemester?->ulid ?? '');

        $rekapMapel = $semesterUlid ? $this->akademik->rekapNilaiPerMapel($semesterUlid) : collect();
        $nilaiTerbaru = Nilai::when($semesterUlid, fn ($q) => $q->where('semester_ulid', $semesterUlid))
            ->latest('id')
            ->paginate(12, ['*'], 'nilai_page')
            ->withQueryString();

        $rekapPresensi = DB::connection('akademik')->table('presensi')
            ->when($semesterUlid, fn ($q) => $q->where('semester_ulid', $semesterUlid))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $presensis = Presensi::when($semesterUlid, fn ($q) => $q->where('semester_ulid', $semesterUlid))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(12, ['*'], 'presensi_page')
            ->withQueryString();

        $siswas = Siswa::where('status', 'aktif')->orderBy('nis')->get();
        $siswaMap = $siswas->keyBy('ulid');
        $mapelMap = $replicas['mapel_ref']->keyBy('ulid');

        return view('akademik.nilai-presensi', compact(
            'replicas',
            'semesterUlid',
            'rekapMapel',
            'nilaiTerbaru',
            'rekapPresensi',
            'presensis',
            'siswaMap',
            'mapelMap',
            'siswas'
        ));
    }

    public function nilaiStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'siswa_ulid' => ['required', 'string'],
            'mapel_ref_ulid' => ['required', 'string'],
            'semester_ulid' => ['required', 'string'],
            'tahun_ajaran_ulid' => ['required', 'string'],
            'jenis' => ['required', 'in:tugas,uh,uts,uas,praktik'],
            'skor' => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->akademik->recordNilai($data);

        return back()->with('success', 'Nilai siswa berhasil dicatat.');
    }

    public function presensiStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'siswa_ulid' => ['required', 'string'],
            'semester_ulid' => ['required', 'string'],
            'tahun_ajaran_ulid' => ['required', 'string'],
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'in:H,I,S,A'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->akademik->recordPresensi($data);

        return back()->with('success', 'Presensi siswa berhasil dicatat.');
    }
}
