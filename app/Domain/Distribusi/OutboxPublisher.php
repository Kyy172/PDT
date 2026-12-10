<?php

namespace App\Domain\Distribusi;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OutboxPublisher
{
    /**
     * Tulis event ke tabel outbox_event pada koneksi node sumber yang sama (Transactional Outbox).
     */
    public function publish(
        string $sourceNode,
        string $aggregateType,
        string $aggregateId,
        string $eventType,
        string $targetNode,
        array $payload
    ): string {
        $eventId = (string) Str::ulid();
        $now = now();

        DB::connection($sourceNode)->table('outbox_event')->insert([
            'event_id' => $eventId,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => $aggregateId,
            'type' => $eventType,
            'target_node' => $targetNode,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $eventId;
    }

    /**
     * Terbitkan ke banyak target node sekaligus.
     */
    public function publishToTargets(
        string $sourceNode,
        string $aggregateType,
        string $aggregateId,
        string $eventType,
        array $targetNodes,
        array $payload
    ): array {
        $eventIds = [];
        foreach ($targetNodes as $target) {
            $eventIds[] = $this->publish($sourceNode, $aggregateType, $aggregateId, $eventType, $target, $payload);
        }

        return $eventIds;
    }
}
