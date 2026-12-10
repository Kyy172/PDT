<?php

namespace App\Domain\Sarpras\Services;

use App\Domain\Core\Services\AuditService;
use App\Domain\Distribusi\InboxConsumer;
use App\Domain\Distribusi\OutboxPublisher;
use App\Domain\Sarpras\Models\Aset;
use App\Domain\Sarpras\Models\KategoriAset;
use App\Domain\Sarpras\Models\KondisiAset;
use App\Domain\Sarpras\Models\Pemeliharaan;
use App\Domain\Sarpras\Models\Ruang;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SarprasService
{
    public function __construct(
        private readonly OutboxPublisher $outbox,
        private readonly InboxConsumer $inbox,
        private readonly AuditService $audit
    ) {}

    public function getKompetensiReplicas(): Collection
    {
        return DB::connection('sarpras')
            ->table('kompetensi_replika')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->orderBy('kode')
            ->get();
    }

    public function createRuang(array $data): Ruang
    {
        $ruang = DB::connection('sarpras')->transaction(function () use ($data) {
            $item = Ruang::create($data);
            $this->outbox->publish('sarpras', 'ruang', $item->ulid, 'RuangUpserted', 'akademik', $this->ruangPayload($item));

            return $item;
        });

        $this->inbox->dispatchPending('sarpras');
        $this->audit->record('create', 'sarpras', 'ruang', $ruang->ulid, "Tambah ruang {$ruang->kode} - {$ruang->nama}");

        return $ruang;
    }

    public function updateRuang(Ruang $ruang, array $data): Ruang
    {
        $oldStatus = $ruang->status;

        $updated = DB::connection('sarpras')->transaction(function () use ($ruang, $data) {
            $ruang->update($data);
            $fresh = $ruang->fresh();
            $eventType = $fresh->status !== 'aktif' ? 'RuangDeactivated' : 'RuangUpserted';
            $this->outbox->publish('sarpras', 'ruang', $fresh->ulid, $eventType, 'akademik', $this->ruangPayload($fresh));

            return $fresh;
        });

        $this->inbox->dispatchPending('sarpras');
        $this->audit->record('update', 'sarpras', 'ruang', $updated->ulid, "Ubah ruang {$updated->kode} (status: {$oldStatus} -> {$updated->status})");

        return $updated;
    }

    public function createKategori(array $data): KategoriAset
    {
        $kat = KategoriAset::create($data);
        $this->audit->record('create', 'sarpras', 'kategori_aset', $kat->ulid, "Tambah kategori aset {$kat->nama}");

        return $kat;
    }

    public function createAset(array $data): Aset
    {
        $aset = Aset::create($data);
        $this->audit->record('create', 'sarpras', 'aset', $aset->ulid, "Tambah aset {$aset->kode} - {$aset->nama}");

        return $aset;
    }

    public function recordKondisi(array $data): KondisiAset
    {
        $kondisi = DB::connection('sarpras')->transaction(function () use ($data) {
            $item = KondisiAset::create($data);

            $aset = Aset::where('ulid', $data['aset_ulid'])->first();
            if ($aset) {
                $statusAset = $aset->status;
                $statusK3 = $aset->status_k3;
                if ((int) $data['skor_kondisi'] <= 2) {
                    $statusAset = 'rusak';
                    $statusK3 = 'tidak_layak';
                } elseif ((int) $data['skor_kondisi'] === 3) {
                    $statusK3 = 'waspada';
                } else {
                    if ($statusAset === 'rusak') {
                        $statusAset = 'tersedia';
                    }
                    $statusK3 = 'aman';
                }
                $aset->update(['status' => $statusAset, 'status_k3' => $statusK3]);
            }

            return $item;
        });

        $this->audit->record('create', 'sarpras', 'kondisi_aset', $kondisi->ulid, "Catat kondisi aset skor {$kondisi->skor_kondisi}/5");

        return $kondisi;
    }

    public function recordPemeliharaan(array $data): Pemeliharaan
    {
        $pemeliharaan = DB::connection('sarpras')->transaction(function () use ($data) {
            $item = Pemeliharaan::create($data);

            $aset = Aset::where('ulid', $data['aset_ulid'])->first();
            if ($aset) {
                $updates = [];
                if ($data['jenis'] === 'kalibrasi' && $data['status'] === 'selesai') {
                    $updates['tanggal_kalibrasi_terakhir'] = $data['tanggal'];
                }
                if ($data['status'] === 'proses') {
                    $updates['status'] = 'perbaikan';
                } elseif ($data['status'] === 'selesai' && $aset->status === 'perbaikan') {
                    $updates['status'] = 'tersedia';
                    $updates['status_k3'] = 'aman';
                }
                if (! empty($updates)) {
                    $aset->update($updates);
                }
            }

            return $item;
        });

        $this->audit->record('create', 'sarpras', 'pemeliharaan', $pemeliharaan->ulid, "Catat pemeliharaan {$pemeliharaan->jenis} (Rp " . number_format($pemeliharaan->biaya, 0, ',', '.') . ')');

        return $pemeliharaan;
    }

    private function ruangPayload(Ruang $item): array
    {
        return [
            'ulid' => $item->ulid,
            'kode' => $item->kode,
            'nama' => $item->nama,
            'jenis' => $item->jenis,
            'kapasitas' => $item->kapasitas,
            'kompetensi_keahlian_ulid' => $item->kompetensi_keahlian_ulid,
            'status' => $item->status,
            'deleted_at' => $item->deleted_at?->toDateTimeString(),
            'created_at' => $item->created_at?->toDateTimeString(),
        ];
    }
}
