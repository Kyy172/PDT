<?php

namespace App\Console\Commands;

use App\Domain\Distribusi\InboxConsumer;
use Illuminate\Console\Command;

class DistribusiSyncCommand extends Command
{
    protected $signature = 'distribusi:sync {--node= : Hanya sinkronkan outbox dari node tertentu}';

    protected $description = 'Proses antrean Outbox -> Inbox secara idempoten antar node';

    public function handle(InboxConsumer $consumer): int
    {
        $onlyNode = $this->option('node') ?: null;
        $result = $consumer->dispatchPending($onlyNode);

        $this->info("Diproses: {$result['processed']} | Duplikat dilewati: {$result['skipped_duplicate']} | Ditunda (node offline): {$result['deferred_offline']} | Gagal: {$result['failed']}");

        foreach ($result['errors'] as $err) {
            $this->warn($err);
        }

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
