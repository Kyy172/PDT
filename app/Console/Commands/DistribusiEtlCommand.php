<?php

namespace App\Console\Commands;

use App\Domain\Core\Models\Semester;
use App\Domain\Klaster\Services\EtlService;
use Illuminate\Console\Command;

class DistribusiEtlCommand extends Command
{
    protected $signature = 'distribusi:etl {--domain=all : all, siswa, atau sarpras} {--semester= : ULID semester untuk ETL siswa}';

    protected $description = 'Jalankan ETL snapshot ber-pseudonim dari Node Akademik & Sarpras ke Node 4 Analitik';

    public function handle(EtlService $etl): int
    {
        $domain = $this->option('domain');

        if (in_array($domain, ['all', 'siswa'], true)) {
            $semesterUlid = $this->option('semester')
                ?: Semester::query()->where('is_aktif', true)->value('ulid');

            if ($semesterUlid) {
                $res = $etl->syncSiswaFeatures($semesterUlid);
                $this->info("ETL Siswa: {$res['records']} rekaman diproses dalam {$res['duration_ms']} ms (data_as_of: {$res['data_as_of']}).");
            } else {
                $this->warn('Tidak ada semester aktif untuk ETL siswa.');
            }
        }

        if (in_array($domain, ['all', 'sarpras'], true)) {
            $res = $etl->syncSarprasFeatures();
            $this->info("ETL Sarpras: {$res['records']} rekaman diproses dalam {$res['duration_ms']} ms (data_as_of: {$res['data_as_of']}).");
        }

        return self::SUCCESS;
    }
}
