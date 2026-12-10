<?php

namespace App\Console\Commands;

use App\Domain\Distribusi\NodeHealth;
use Illuminate\Console\Command;

class DistribusiHealthCommand extends Command
{
    protected $signature = 'distribusi:health {--json : Output dalam format JSON}';

    protected $description = 'Periksa kesehatan koneksi dan status outbox pada seluruh 4 node MySQL terdistribusi';

    public function handle(NodeHealth $nodeHealth): int
    {
        $statuses = $nodeHealth->checkAll();

        if ($this->option('json')) {
            $this->line(json_encode($statuses, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return collect($statuses)->every(fn ($s) => $s['status'] === 'online') ? self::SUCCESS : self::FAILURE;
        }

        $rows = [];
        $allOnline = true;

        foreach ($statuses as $node => $info) {
            if ($info['status'] !== 'online') {
                $allOnline = false;
            }

            $rows[] = [
                strtoupper($node),
                $info['name'],
                $info['database'] . ' (' . $info['host'] . ':' . $info['port'] . ')',
                $info['status'] === 'online' ? 'ONLINE' : 'OFFLINE',
                $info['latency_ms'] !== null ? $info['latency_ms'] . ' ms' : '-',
                $info['outbox_pending'] ?? '-',
                $info['outbox_failed'] ?? '-',
                $info['error'] ?? '-',
            ];
        }

        $this->table(
            ['Node', 'Nama', 'Target DB', 'Status', 'Latency', 'Outbox Pending', 'Outbox Failed', 'Keterangan'],
            $rows
        );

        return $allOnline ? self::SUCCESS : self::FAILURE;
    }
}
