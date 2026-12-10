<?php

namespace App\Domain\Distribusi;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class NodeHealth
{
    private const SIMULATED_DOWN_KEY = 'distribusi:simulated_down_nodes';

    public function __construct(
        private readonly DataLocator $locator
    ) {}

    public function setSimulatedDown(string $node, bool $isDown): void
    {
        $down = $this->getSimulatedDownNodes();
        if ($isDown) {
            $down[$node] = true;
        } else {
            unset($down[$node]);
        }
        Cache::forever(self::SIMULATED_DOWN_KEY, $down);
    }

    public function getSimulatedDownNodes(): array
    {
        return Cache::get(self::SIMULATED_DOWN_KEY, []);
    }

    public function isSimulatedDown(string $node): bool
    {
        return (bool) ($this->getSimulatedDownNodes()[$node] ?? false);
    }

    public function checkNode(string $node): array
    {
        $meta = $this->locator->nodeMeta($node);
        $connection = $meta['connection'];
        $start = microtime(true);

        if ($this->isSimulatedDown($node)) {
            return [
                'node' => $node,
                'name' => $meta['name'],
                'role' => $meta['role'],
                'critical' => $meta['critical'],
                'status' => 'offline',
                'simulated' => true,
                'latency_ms' => null,
                'database' => config("database.connections.{$connection}.database"),
                'host' => config("database.connections.{$connection}.host"),
                'port' => config("database.connections.{$connection}.port"),
                'outbox_pending' => null,
                'outbox_failed' => null,
                'error' => 'Simulasi gangguan node aktif (degradation test).',
            ];
        }

        try {
            $conn = DB::connection($connection);
            $conn->getPdo();
            $conn->select('SELECT 1');
            $latencyMs = round((microtime(true) - $start) * 1000, 2);

            $outboxPending = null;
            $outboxFailed = null;
            if (in_array($node, ['core', 'akademik', 'sarpras'], true)
                && Schema::connection($connection)->hasTable('outbox_event')) {
                $outboxPending = $conn->table('outbox_event')->where('status', 'pending')->count();
                $outboxFailed = $conn->table('outbox_event')->where('status', 'failed')->count();
            }

            return [
                'node' => $node,
                'name' => $meta['name'],
                'role' => $meta['role'],
                'critical' => $meta['critical'],
                'status' => 'online',
                'simulated' => false,
                'latency_ms' => $latencyMs,
                'database' => config("database.connections.{$connection}.database"),
                'host' => config("database.connections.{$connection}.host"),
                'port' => config("database.connections.{$connection}.port"),
                'outbox_pending' => $outboxPending,
                'outbox_failed' => $outboxFailed,
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'node' => $node,
                'name' => $meta['name'],
                'role' => $meta['role'],
                'critical' => $meta['critical'],
                'status' => 'offline',
                'simulated' => false,
                'latency_ms' => null,
                'database' => config("database.connections.{$connection}.database"),
                'host' => config("database.connections.{$connection}.host"),
                'port' => config("database.connections.{$connection}.port"),
                'outbox_pending' => null,
                'outbox_failed' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function checkAll(): array
    {
        $results = [];
        foreach ($this->locator->allNodes() as $node) {
            $results[$node] = $this->checkNode($node);
        }

        return $results;
    }

    public function isAvailable(string $node): bool
    {
        return $this->checkNode($node)['status'] === 'online';
    }

    public function distributionMap(): array
    {
        $allHealth = $this->checkAll();
        $rows = [];

        foreach (config('distribution.entities', []) as $entity => $node) {
            $nodeOnline = ($allHealth[$node]['status'] ?? 'offline') === 'online';
            $count = null;

            if ($nodeOnline) {
                try {
                    if (Schema::connection($node)->hasTable($entity)) {
                        $count = DB::connection($node)->table($entity)->count();
                    }
                } catch (Throwable) {
                    $count = null;
                }
            }

            $rows[] = [
                'entity' => $entity,
                'node' => $node,
                'node_name' => $allHealth[$node]['name'] ?? $node,
                'status' => $nodeOnline ? 'online' : 'offline',
                'row_count' => $count,
                'latency_ms' => $allHealth[$node]['latency_ms'] ?? null,
            ];
        }

        return $rows;
    }
}
