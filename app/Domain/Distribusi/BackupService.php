<?php

namespace App\Domain\Distribusi;

use App\Domain\Core\Models\BackupUjiLog;
use App\Domain\Core\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Throwable;

class BackupService
{
    public function __construct(
        private readonly DataLocator $locator,
        private readonly AuditService $audit
    ) {}

    public function backupAllNodes(): array
    {
        $dir = storage_path('app/backups/' . now()->format('Ymd_His'));
        File::ensureDirectoryExists($dir);

        $results = [];
        foreach ($this->locator->allNodes() as $node) {
            $results[$node] = $this->backupNode($node, $dir);
        }

        return $results;
    }

    public function backupNode(string $node, ?string $directory = null): array
    {
        $directory ??= storage_path('app/backups/' . now()->format('Ymd_His'));
        File::ensureDirectoryExists($directory);

        $connConfig = config("database.connections.{$node}");
        $filePath = $directory . DIRECTORY_SEPARATOR . "{$node}.sql";
        $start = microtime(true);

        try {
            $mysqldump = $this->findMysqldumpBinary();
            $host = $connConfig['host'];
            $port = $connConfig['port'];
            $user = $connConfig['username'];
            $pass = (string) ($connConfig['password'] ?? '');
            $db = $connConfig['database'];

            $cmdParts = [
                escapeshellarg($mysqldump),
                '--single-transaction',
                '--routines',
                '--triggers',
                '--host=' . escapeshellarg((string) $host),
                '--port=' . escapeshellarg((string) $port),
                '--user=' . escapeshellarg((string) $user),
            ];
            if ($pass !== '') {
                $cmdParts[] = '--password=' . escapeshellarg($pass);
            }
            $cmdParts[] = escapeshellarg((string) $db);

            $command = implode(' ', $cmdParts) . ' > ' . escapeshellarg($filePath) . ' 2>&1';
            exec($command, $output, $exitCode);

            $duration = round(microtime(true) - $start, 2);
            $bytes = File::exists($filePath) ? File::size($filePath) : 0;

            if ($exitCode !== 0 || $bytes === 0) {
                $note = 'Gagal mysqldump: ' . implode("\n", $output);
                $this->logBackup($node, 'backup', $filePath, $bytes, $duration, 'gagal', $note);

                return ['node' => $node, 'status' => 'gagal', 'file' => $filePath, 'bytes' => $bytes, 'duration' => $duration, 'note' => $note];
            }

            $this->logBackup($node, 'backup', $filePath, $bytes, $duration, 'berhasil', "Backup node {$node} sukses.");
            $this->audit->record('backup', 'core', 'backup_uji_log', $node, "Backup SQL node {$node} ({$bytes} bytes)");

            return ['node' => $node, 'status' => 'berhasil', 'file' => $filePath, 'bytes' => $bytes, 'duration' => $duration, 'note' => 'OK'];
        } catch (Throwable $e) {
            $duration = round(microtime(true) - $start, 2);
            $this->logBackup($node, 'backup', $filePath, 0, $duration, 'gagal', $e->getMessage());

            return ['node' => $node, 'status' => 'gagal', 'file' => $filePath, 'bytes' => 0, 'duration' => $duration, 'note' => $e->getMessage()];
        }
    }

    public function verifyLatestBackup(string $node): array
    {
        $latest = BackupUjiLog::query()
            ->where('node', $node)
            ->where('jenis_aksi', 'backup')
            ->where('status', 'berhasil')
            ->latest('executed_at')
            ->first();

        $start = microtime(true);
        if (! $latest || ! $latest->file_path || ! File::exists($latest->file_path)) {
            $duration = round(microtime(true) - $start, 2);
            $this->logBackup($node, 'uji_restore', null, 0, $duration, 'gagal', 'File backup belum tersedia untuk diverifikasi.');

            return ['status' => 'gagal', 'note' => 'File backup tidak ditemukan.'];
        }

        $content = File::get($latest->file_path);
        $hasCreateTable = str_contains($content, 'CREATE TABLE');
        $hasDumpCompleted = str_contains($content, 'Dump completed');
        $bytes = File::size($latest->file_path);
        $duration = round(microtime(true) - $start, 2);

        $status = ($hasCreateTable && $hasDumpCompleted && $bytes > 0) ? 'berhasil' : 'gagal';
        $note = $status === 'berhasil'
            ? 'Uji integritas dump SQL lulus (header DDL + marker Dump completed terverifikasi).'
            : 'Dump SQL tidak lengkap atau korup.';

        $this->logBackup($node, 'uji_restore', $latest->file_path, $bytes, $duration, $status, $note);
        $this->audit->record('uji_restore', 'core', 'backup_uji_log', $node, "Uji restore node {$node}: {$status}");

        return ['status' => $status, 'note' => $note, 'bytes' => $bytes, 'duration' => $duration];
    }

    private function logBackup(string $node, string $jenis, ?string $path, int $bytes, float $duration, string $status, string $note): void
    {
        try {
            BackupUjiLog::create([
                'node' => $node,
                'jenis_aksi' => $jenis,
                'file_path' => $path,
                'ukuran_bytes' => $bytes,
                'durasi_detik' => $duration,
                'status' => $status,
                'catatan' => $note,
                'dilakukan_oleh' => Auth::id(),
                'executed_at' => now(),
            ]);
        } catch (Throwable) {
            // Abaikan jika core sedang offline
        }
    }

    private function findMysqldumpBinary(): string
    {
        $candidates = [
            'C:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\bin\\mysqldump.exe',
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            'mysqldump',
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === 'mysqldump' || file_exists($candidate)) {
                return $candidate;
            }
        }

        return 'mysqldump';
    }
}
