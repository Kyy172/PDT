<?php

namespace App\Console\Commands;

use App\Domain\Distribusi\BackupService;
use Illuminate\Console\Command;

class DistribusiBackupCommand extends Command
{
    protected $signature = 'distribusi:backup {--node= : Backup node tertentu saja} {--verify : Lakukan uji verifikasi integritas setelah backup}';

    protected $description = 'Backup mysqldump seluruh 4 node dan opsional lakukan uji restore/integritas';

    public function handle(BackupService $backupService): int
    {
        $onlyNode = $this->option('node');
        $results = $onlyNode
            ? [$onlyNode => $backupService->backupNode($onlyNode)]
            : $backupService->backupAllNodes();

        $rows = [];
        $hasFailure = false;
        foreach ($results as $node => $res) {
            if ($res['status'] !== 'berhasil') {
                $hasFailure = true;
            }
            $verifyStatus = '-';
            if ($this->option('verify') && $res['status'] === 'berhasil') {
                $verify = $backupService->verifyLatestBackup($node);
                $verifyStatus = $verify['status'];
            }
            $rows[] = [
                strtoupper($node),
                $res['status'],
                $res['bytes'],
                $res['duration'] . 's',
                $verifyStatus,
                $res['file'] ?? '-',
            ];
        }

        $this->table(['Node', 'Status', 'Bytes', 'Durasi', 'Uji Restore', 'File'], $rows);

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}
