<?php

namespace App\Http\Controllers;

use App\Domain\Distribusi\NodeHealth;
use App\Domain\Distribusi\PeminjamanRuangSaga;
use App\Domain\Sarpras\Models\Aset;
use App\Domain\Sarpras\Models\KategoriAset;
use App\Domain\Sarpras\Models\KondisiAset;
use App\Domain\Sarpras\Models\Pemeliharaan;
use App\Domain\Sarpras\Models\PeminjamanRuang;
use App\Domain\Sarpras\Models\Ruang;
use App\Domain\Sarpras\Services\SarprasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class SarprasController extends Controller
{
    public function __construct(
        private readonly SarprasService $sarpras,
        private readonly PeminjamanRuangSaga $saga,
        private readonly NodeHealth $nodeHealth
    ) {}

    private function checkSarprasAvailable(): ?View
    {
        if (! $this->nodeHealth->isAvailable('sarpras')) {
            return view('errors.node-degraded', [
                'nodeName' => 'Node 3 — Sarpras',
                'message' => 'Node 3 (Sarpras) saat ini sedang offline atau terputus. Modul Akademik tetap berjalan normal; perubahan referensi ruang menunggu sinkronisasi Outbox.',
            ]);
        }

        return null;
    }

    public function ruangIndex(): View
    {
        if ($degraded = $this->checkSarprasAvailable()) {
            return $degraded;
        }

        $kompetensiList = $this->sarpras->getKompetensiReplicas();
        $kompetensiMap = $kompetensiList->keyBy('ulid');
        $ruangs = Ruang::orderBy('kode')->paginate(20);

        return view('sarpras.ruang', compact('ruangs', 'kompetensiList', 'kompetensiMap'));
    }

    public function ruangStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:120'],
            'jenis' => ['required', 'in:kelas,lab,bengkel,gudang,kantor'],
            'kompetensi_keahlian_ulid' => ['nullable', 'string'],
            'kapasitas' => ['required', 'integer', 'min:1'],
            'jam_tersedia_mingguan' => ['required', 'numeric', 'min:1'],
            'jam_terpakai_mingguan' => ['nullable', 'numeric', 'min:0'],
            'status_k3' => ['required', 'in:layak,perlu_perbaikan,berbahaya'],
            'status' => ['required', 'in:aktif,perbaikan,nonaktif'],
        ]);
        $data['jam_terpakai_mingguan'] ??= 0;

        $this->sarpras->createRuang($data);

        return back()->with('success', 'Ruang/Bengkel berhasil disimpan & disinkronkan ke ruang_ref Node Akademik.');
    }

    public function ruangUpdateStatus(Request $request, string $ulid): RedirectResponse
    {
        $ruang = Ruang::where('ulid', $ulid)->firstOrFail();
        $data = $request->validate([
            'status' => ['required', 'in:aktif,perbaikan,nonaktif'],
            'status_k3' => ['required', 'in:layak,perlu_perbaikan,berbahaya'],
        ]);

        $this->sarpras->updateRuang($ruang, $data);

        return back()->with('success', "Status ruang {$ruang->kode} diperbarui dan event Outbox dikirim ke Node Akademik.");
    }

    public function asetIndex(Request $request): View
    {
        if ($degraded = $this->checkSarprasAvailable()) {
            return $degraded;
        }

        $kompetensiList = $this->sarpras->getKompetensiReplicas();
        $kompetensiMap = $kompetensiList->keyBy('ulid');
        $kategoris = KategoriAset::orderBy('kode')->get();
        $ruangs = Ruang::orderBy('kode')->get();

        $query = Aset::with(['kategori', 'ruang'])->orderBy('kode');

        if ($request->boolean('alat_praktik')) {
            $query->where('is_alat_praktik', true);
        }

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(fn ($sub) => $sub->where('nama', 'like', "%{$q}%")->orWhere('kode', 'like', "%{$q}%"));
        }

        $asets = $query->paginate(20)->withQueryString();
        $allAsetForSelect = Aset::orderBy('kode')->limit(200)->get();
        $kondisiTerbaru = KondisiAset::latest('tanggal')->latest('id')->limit(15)->get()->keyBy('aset_ulid');
        $pemeliharaanTerbaru = Pemeliharaan::latest('tanggal')->latest('id')->limit(15)->get();
        $asetMap = Aset::whereIn('ulid', $pemeliharaanTerbaru->pluck('aset_ulid'))->get()->keyBy('ulid');

        return view('sarpras.aset', compact(
            'asets',
            'kategoris',
            'ruangs',
            'kompetensiList',
            'kompetensiMap',
            'allAsetForSelect',
            'kondisiTerbaru',
            'pemeliharaanTerbaru',
            'asetMap'
        ));
    }

    public function kategoriStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:25'],
            'nama' => ['required', 'string', 'max:100'],
            'umur_ekonomis_tahun' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $this->sarpras->createKategori($data);

        return back()->with('success', 'Kategori aset berhasil ditambahkan.');
    }

    public function asetStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:35'],
            'nama' => ['required', 'string', 'max:140'],
            'kategori_ulid' => ['required', 'string'],
            'ruang_ulid' => ['required', 'string'],
            'kompetensi_keahlian_ulid' => ['nullable', 'string'],
            'is_alat_praktik' => ['nullable', 'boolean'],
            'tahun_perolehan' => ['required', 'integer', 'min:1990', 'max:2035'],
            'nilai_perolehan' => ['required', 'numeric', 'min:0'],
            'status_k3' => ['required', 'in:aman,waspada,tidak_layak'],
            'tanggal_kalibrasi_terakhir' => ['nullable', 'date'],
            'status' => ['required', 'in:tersedia,dipinjam,rusak,perbaikan'],
        ]);
        $data['is_alat_praktik'] = $request->boolean('is_alat_praktik');

        $this->sarpras->createAset($data);

        return back()->with('success', 'Aset / Alat Praktik berhasil ditambahkan ke Node 3 Sarpras.');
    }

    public function kondisiStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'aset_ulid' => ['required', 'string'],
            'tanggal' => ['required', 'date'],
            'skor_kondisi' => ['required', 'integer', 'min:1', 'max:5'],
            'catatan' => ['nullable', 'string'],
        ]);
        $data['dicatat_oleh'] = Auth::user()?->name ?? 'Toolman';

        $this->sarpras->recordKondisi($data);

        return back()->with('success', 'Skor kondisi aset dicatat & status K3 diperbarui.');
    }

    public function pemeliharaanStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'aset_ulid' => ['required', 'string'],
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:preventif,korektif,kalibrasi,k3'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'biaya' => ['required', 'numeric', 'min:0'],
            'teknisi' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:dijadwalkan,proses,selesai'],
        ]);

        $this->sarpras->recordPemeliharaan($data);

        return back()->with('success', 'Log pemeliharaan / kalibrasi / K3 berhasil dicatat.');
    }

    public function peminjamanIndex(): View
    {
        if ($degraded = $this->checkSarprasAvailable()) {
            return $degraded;
        }

        $ruangs = Ruang::where('status', 'aktif')->orderBy('kode')->get();
        $ruangMap = Ruang::all()->keyBy('ulid');
        $peminjamans = PeminjamanRuang::latest('tanggal')->latest('id')->paginate(20);
        $semesters = $this->nodeHealth->isAvailable('core')
            ? DB::connection('core')->table('semester')->whereNull('deleted_at')->orderByDesc('is_aktif')->get()
            : collect();

        return view('sarpras.peminjaman', compact('ruangs', 'ruangMap', 'peminjamans', 'semesters'));
    }

    public function peminjamanStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ruang_ulid' => ['required', 'string'],
            'semester_ulid' => ['nullable', 'string'],
            'peminjam_nama' => ['required', 'string', 'max:120'],
            'keperluan' => ['required', 'string', 'max:200'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required'],
            'jam_selesai' => ['required', 'after:jam_mulai'],
        ]);
        $data['peminjam_user_id'] = Auth::id();

        try {
            $res = $this->saga->ajukanDanValidasi($data);
            $msg = "Status peminjaman: {$res->status}. {$res->catatan_saga}";

            return $res->status === 'ditolak'
                ? back()->withErrors(['peminjaman' => $msg])
                : back()->with('success', $msg);
        } catch (Throwable $e) {
            return back()->withErrors(['peminjaman' => $e->getMessage()])->withInput();
        }
    }
}
