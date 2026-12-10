<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DistribusiMigrateCommand extends Command
{
    protected $signature = 'distribusi:migrate {--fresh : Drop seluruh tabel per node dan migrasi ulang} {--seed : Jalankan seeder setelah migrasi}';

    protected $description = 'Jalankan migrasi basis data per koneksi untuk 4 node (core, akademik, sarpras, analitik)';

    public function handle(): int
    {
        $nodes = ['core', 'akademik', 'sarpras', 'analitik'];
        $fresh = (bool) $this->option('fresh');

        foreach ($nodes as $node) {
            $this->info("Menjalankan migrasi node [{$node}]...");

            $command = $fresh ? 'migrate:fresh' : 'migrate';
            $exit = $this->call($command, [
                '--database' => $node,
                '--path' => "database/migrations/{$node}",
                '--force' => true,
            ]);

            if ($exit !== self::SUCCESS) {
                $this->error("Migrasi gagal pada node [{$node}].");

                return self::FAILURE;
            }
        }

        if ($this->option('seed')) {
            $this->info('Menjalankan seeder sistem...');
            $this->call('db:seed', ['--force' => true]);
        }

        $this->info('Seluruh migrasi 4 node selesai.');

        return self::SUCCESS;
    }
}
