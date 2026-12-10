<?php

namespace App\Domain\Distribusi;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class InboxConsumer
{
    public function __construct(
        private readonly NodeHealth $nodeHealth
    ) {}

    /**
     * Proses seluruh event pending dari outbox node sumber ke inbox node tujuan secara idempoten.
     */
    public function dispatchPending(?string $onlySourceNode = null): array
    {
        $sources = $onlySourceNode ? [$onlySourceNode] : ['core', 'sarpras', 'akademik'];
        $summary = [
            'processed' => 0,
            'skipped_duplicate' => 0,
            'deferred_offline' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        $batchSize = (int) config('distribution.outbox.batch_size', 100);
        $maxAttempts = (int) config('distribution.outbox.max_attempts', 10);

        foreach ($sources as $sourceNode) {
            if (! $this->nodeHealth->isAvailable($sourceNode)) {
                continue;
            }

            if (! Schema::connection($sourceNode)->hasTable('outbox_event')) {
                continue;
            }

            $events = DB::connection($sourceNode)
                ->table('outbox_event')
                ->where('status', 'pending')
                ->where('attempts', '<', $maxAttempts)
                ->orderBy('id')
                ->limit($batchSize)
                ->get();

            foreach ($events as $event) {
                $targetNode = $event->target_node;

                if (! $this->nodeHealth->isAvailable($targetNode)) {
                    $summary['deferred_offline']++;
                    continue;
                }

                try {
                    $wasDuplicate = $this->consumeEvent($sourceNode, $targetNode, $event);

                    DB::connection($sourceNode)
                        ->table('outbox_event')
                        ->where('id', $event->id)
                        ->update([
                            'status' => 'processed',
                            'attempts' => $event->attempts + 1,
                            'published_at' => now(),
                            'last_error' => null,
                            'updated_at' => now(),
                        ]);

                    if ($wasDuplicate) {
                        $summary['skipped_duplicate']++;
                    } else {
                        $summary['processed']++;
                    }
                } catch (Throwable $e) {
                    $attempts = $event->attempts + 1;
                    $status = $attempts >= $maxAttempts ? 'failed' : 'pending';

                    DB::connection($sourceNode)
                        ->table('outbox_event')
                        ->where('id', $event->id)
                        ->update([
                            'status' => $status,
                            'attempts' => $attempts,
                            'last_error' => mb_substr($e->getMessage(), 0, 1000),
                            'updated_at' => now(),
                        ]);

                    $summary['failed']++;
                    $summary['errors'][] = "{$sourceNode}->{$targetNode} [{$event->event_id}]: {$e->getMessage()}";
                }
            }
        }

        return $summary;
    }

    /**
     * Terapkan satu event ke inbox target secara idempoten. Mengembalikan true bila duplikat (sudah pernah diproses).
     */
    public function consumeEvent(string $sourceNode, string $targetNode, object $event): bool
    {
        $payload = is_string($event->payload)
            ? json_decode($event->payload, true, 512, JSON_THROW_ON_ERROR)
            : (array) $event->payload;

        return DB::connection($targetNode)->transaction(function () use ($sourceNode, $targetNode, $event, $payload): bool {
            $alreadyExists = DB::connection($targetNode)
                ->table('inbox_event')
                ->where('event_id', $event->event_id)
                ->exists();

            if ($alreadyExists) {
                return true;
            }

            DB::connection($targetNode)->table('inbox_event')->insert([
                'event_id' => $event->event_id,
                'source_node' => $sourceNode,
                'type' => $event->type,
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
                'processed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->applyProjection($targetNode, $event->type, $payload);

            return false;
        });
    }

    private function applyProjection(string $targetNode, string $type, array $payload): void
    {
        $now = now();
        $conn = DB::connection($targetNode);
        $deletedAt = ! empty($payload['deleted_at']) ? Carbon::parse($payload['deleted_at']) : null;

        match ($type) {
            'KompetensiUpserted' => $conn->table('kompetensi_replika')->updateOrInsert(
                ['ulid' => $payload['ulid']],
                [
                    'kode' => $payload['kode'],
                    'nama' => $payload['nama'],
                    'bidang_keahlian' => $payload['bidang_keahlian'] ?? null,
                    'is_active' => (bool) ($payload['is_active'] ?? true),
                    'deleted_at' => $deletedAt,
                    'synced_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            ),
            'TahunAjaranUpserted' => $conn->table('tahun_ajaran_replika')->updateOrInsert(
                ['ulid' => $payload['ulid']],
                [
                    'kode' => $payload['kode'],
                    'nama' => $payload['nama'],
                    'tanggal_mulai' => $payload['tanggal_mulai'],
                    'tanggal_selesai' => $payload['tanggal_selesai'],
                    'is_aktif' => (bool) ($payload['is_aktif'] ?? false),
                    'deleted_at' => $deletedAt,
                    'synced_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            ),
            'SemesterUpserted' => $conn->table('semester_replika')->updateOrInsert(
                ['ulid' => $payload['ulid']],
                [
                    'tahun_ajaran_ulid' => $payload['tahun_ajaran_ulid'],
                    'kode' => $payload['kode'],
                    'nama' => $payload['nama'],
                    'tipe' => $payload['tipe'],
                    'tanggal_mulai' => $payload['tanggal_mulai'],
                    'tanggal_selesai' => $payload['tanggal_selesai'],
                    'is_aktif' => (bool) ($payload['is_aktif'] ?? false),
                    'deleted_at' => $deletedAt,
                    'synced_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            ),
            'KelasRefUpserted' => $conn->table('kelas_ref_replika')->updateOrInsert(
                ['ulid' => $payload['ulid']],
                [
                    'kode' => $payload['kode'],
                    'tingkat' => (int) $payload['tingkat'],
                    'nama' => $payload['nama'],
                    'is_active' => (bool) ($payload['is_active'] ?? true),
                    'deleted_at' => $deletedAt,
                    'synced_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            ),
            'MapelRefUpserted' => $conn->table('mapel_ref_replika')->updateOrInsert(
                ['ulid' => $payload['ulid']],
                [
                    'kode' => $payload['kode'],
                    'nama' => $payload['nama'],
                    'kelompok' => $payload['kelompok'],
                    'kkm' => (int) $payload['kkm'],
                    'kompetensi_keahlian_ulid' => $payload['kompetensi_keahlian_ulid'] ?? null,
                    'is_active' => (bool) ($payload['is_active'] ?? true),
                    'deleted_at' => $deletedAt,
                    'synced_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            ),
            'RuangUpserted', 'RuangDeactivated' => $this->applyRuangSync($conn, $payload, $now, $deletedAt),
            default => null,
        };
    }

    private function applyRuangSync($conn, array $payload, $now, $deletedAt): void
    {
        $conn->table('ruang_ref')->updateOrInsert(
            ['ulid' => $payload['ulid']],
            [
                'kode' => $payload['kode'],
                'nama' => $payload['nama'],
                'jenis' => $payload['jenis'],
                'kapasitas' => (int) $payload['kapasitas'],
                'kompetensi_keahlian_ulid' => $payload['kompetensi_keahlian_ulid'] ?? null,
                'status' => $payload['status'],
                'deleted_at' => $deletedAt,
                'synced_at' => $now,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        // Alur 2 PRD: jika ruang dinonaktifkan atau dihapus di Node 3, tandai jadwal terdampak di Node 2
        if (($payload['status'] ?? 'aktif') !== 'aktif' || ! empty($payload['deleted_at'])) {
            $conn->table('jadwal')
                ->where('ruang_ref_ulid', $payload['ulid'])
                ->update([
                    'perlu_tinjauan' => true,
                    'catatan_tinjauan' => 'Ruang berubah status menjadi ' . ($payload['status'] ?? 'nonaktif') . ' di Node Sarpras.',
                    'updated_at' => $now,
                ]);
        }
    }
}
