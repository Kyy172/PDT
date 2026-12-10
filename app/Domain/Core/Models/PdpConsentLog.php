<?php

namespace App\Domain\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PdpConsentLog extends Model
{
    use HasUlids;

    protected $connection = 'core';

    protected $table = 'pdp_consent_log';

    protected $fillable = [
        'ulid',
        'siswa_ulid',
        'subjek_nama',
        'tujuan_pemrosesan',
        'status_persetujuan',
        'tanggal_persetujuan',
        'wali_penandatangan',
        'keterangan',
        'dicatat_oleh',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'tanggal_persetujuan' => 'date',
        ];
    }
}
