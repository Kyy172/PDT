<?php

namespace App\Domain\Core\Services;

use App\Domain\Core\Models\KelasRef;
use App\Domain\Core\Models\KompetensiKeahlian;
use App\Domain\Core\Models\MapelRef;
use App\Domain\Core\Models\Semester;
use App\Domain\Core\Models\TahunAjaran;
use App\Domain\Distribusi\InboxConsumer;
use App\Domain\Distribusi\OutboxPublisher;
use Illuminate\Support\Facades\DB;

class MasterReferensiService
{
    public function __construct(
        private readonly OutboxPublisher $outbox,
        private readonly InboxConsumer $inbox,
        private readonly AuditService $audit
    ) {}

    public function createKompetensi(array $data): KompetensiKeahlian
    {
        $model = DB::connection('core')->transaction(function () use ($data) {
            $item = KompetensiKeahlian::create($data);
            $this->outbox->publishToTargets(
                'core',
                'kompetensi_keahlian',
                $item->ulid,
                'KompetensiUpserted',
                ['akademik', 'sarpras'],
                $item->toArray()
            );

            return $item;
        });

        $this->inbox->dispatchPending('core');
        $this->audit->record('create', 'core', 'kompetensi_keahlian', $model->ulid, "Tambah kompetensi keahlian {$model->kode} - {$model->nama}", null, $model->toArray());

        return $model;
    }

    public function createTahunAjaran(array $data): TahunAjaran
    {
        $model = DB::connection('core')->transaction(function () use ($data) {
            if (! empty($data['is_aktif'])) {
                TahunAjaran::query()->where('is_aktif', true)->update(['is_aktif' => false]);
            }
            $item = TahunAjaran::create($data);
            $this->outbox->publish(
                'core',
                'tahun_ajaran',
                $item->ulid,
                'TahunAjaranUpserted',
                'akademik',
                $this->formatTahunAjaranPayload($item)
            );

            return $item;
        });

        $this->inbox->dispatchPending('core');
        $this->audit->record('create', 'core', 'tahun_ajaran', $model->ulid, "Tambah tahun ajaran {$model->nama}", null, $model->toArray());

        return $model;
    }

    public function activateTahunAjaran(TahunAjaran $tahunAjaran): TahunAjaran
    {
        DB::connection('core')->transaction(function () use ($tahunAjaran) {
            $prevActive = TahunAjaran::query()->where('is_aktif', true)->get();
            foreach ($prevActive as $prev) {
                $prev->update(['is_aktif' => false]);
                $this->outbox->publish('core', 'tahun_ajaran', $prev->ulid, 'TahunAjaranUpserted', 'akademik', $this->formatTahunAjaranPayload($prev));
            }
            $tahunAjaran->update(['is_aktif' => true]);
            $this->outbox->publish('core', 'tahun_ajaran', $tahunAjaran->ulid, 'TahunAjaranUpserted', 'akademik', $this->formatTahunAjaranPayload($tahunAjaran->fresh()));
        });

        $this->inbox->dispatchPending('core');
        $this->audit->record('activate', 'core', 'tahun_ajaran', $tahunAjaran->ulid, "Aktifkan tahun ajaran {$tahunAjaran->nama}");

        return $tahunAjaran->fresh();
    }

    public function createSemester(array $data): Semester
    {
        $model = DB::connection('core')->transaction(function () use ($data) {
            if (! empty($data['is_aktif'])) {
                Semester::query()->where('is_aktif', true)->update(['is_aktif' => false]);
            }
            $item = Semester::create($data);
            $this->outbox->publish('core', 'semester', $item->ulid, 'SemesterUpserted', 'akademik', $this->formatSemesterPayload($item));

            return $item;
        });

        $this->inbox->dispatchPending('core');
        $this->audit->record('create', 'core', 'semester', $model->ulid, "Tambah semester {$model->nama}", null, $model->toArray());

        return $model;
    }

    public function activateSemester(Semester $semester): Semester
    {
        DB::connection('core')->transaction(function () use ($semester) {
            $prevActive = Semester::query()->where('is_aktif', true)->get();
            foreach ($prevActive as $prev) {
                $prev->update(['is_aktif' => false]);
                $this->outbox->publish('core', 'semester', $prev->ulid, 'SemesterUpserted', 'akademik', $this->formatSemesterPayload($prev));
            }
            $semester->update(['is_aktif' => true]);
            $this->outbox->publish('core', 'semester', $semester->ulid, 'SemesterUpserted', 'akademik', $this->formatSemesterPayload($semester->fresh()));
        });

        $this->inbox->dispatchPending('core');
        $this->audit->record('activate', 'core', 'semester', $semester->ulid, "Aktifkan semester {$semester->nama}");

        return $semester->fresh();
    }

    public function createKelasRef(array $data): KelasRef
    {
        $model = DB::connection('core')->transaction(function () use ($data) {
            $item = KelasRef::create($data);
            $this->outbox->publish('core', 'kelas_ref', $item->ulid, 'KelasRefUpserted', 'akademik', $item->toArray());

            return $item;
        });

        $this->inbox->dispatchPending('core');
        $this->audit->record('create', 'core', 'kelas_ref', $model->ulid, "Tambah kelas referensi {$model->nama}", null, $model->toArray());

        return $model;
    }

    public function createMapelRef(array $data): MapelRef
    {
        $model = DB::connection('core')->transaction(function () use ($data) {
            $item = MapelRef::create($data);
            $this->outbox->publish('core', 'mapel_ref', $item->ulid, 'MapelRefUpserted', 'akademik', $item->toArray());

            return $item;
        });

        $this->inbox->dispatchPending('core');
        $this->audit->record('create', 'core', 'mapel_ref', $model->ulid, "Tambah mapel referensi {$model->kode} - {$model->nama}", null, $model->toArray());

        return $model;
    }

    private function formatTahunAjaranPayload(TahunAjaran $item): array
    {
        return [
            'ulid' => $item->ulid,
            'kode' => $item->kode,
            'nama' => $item->nama,
            'tanggal_mulai' => $item->tanggal_mulai?->format('Y-m-d'),
            'tanggal_selesai' => $item->tanggal_selesai?->format('Y-m-d'),
            'is_aktif' => $item->is_aktif,
            'deleted_at' => $item->deleted_at?->toDateTimeString(),
            'created_at' => $item->created_at?->toDateTimeString(),
        ];
    }

    private function formatSemesterPayload(Semester $item): array
    {
        return [
            'ulid' => $item->ulid,
            'tahun_ajaran_ulid' => $item->tahun_ajaran_ulid,
            'kode' => $item->kode,
            'nama' => $item->nama,
            'tipe' => $item->tipe,
            'tanggal_mulai' => $item->tanggal_mulai?->format('Y-m-d'),
            'tanggal_selesai' => $item->tanggal_selesai?->format('Y-m-d'),
            'is_aktif' => $item->is_aktif,
            'deleted_at' => $item->deleted_at?->toDateTimeString(),
            'created_at' => $item->created_at?->toDateTimeString(),
        ];
    }
}
