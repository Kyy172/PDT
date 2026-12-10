<?php

namespace App\Domain\Distribusi;

use App\Domain\Core\Services\AuditService;
use App\Domain\Sarpras\Models\PeminjamanRuang;
use App\Domain\Sarpras\Models\Ruang;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PeminjamanRuangSaga
{
    public function __construct(
        private readonly NodeHealth $nodeHealth,
        private readonly AuditService $audit
    ) {}

    /**
     * Pola Saga lintas Node 3 (Sarpras) & Node 2 (Akademik) untuk peminjaman ruang dengan kompensasi bila bentrok jadwal.
     */
    public function ajukanDanValidasi(array $data): PeminjamanRuang
    {
        $ruang = Ruang::where('ulid', $data['ruang_ulid'])->firstOrFail();

        if ($ruang->status !== 'aktif') {
            throw new InvalidArgumentException("Ruang {$ruang->nama} sedang berstatus '{$ruang->status}' sehingga tidak dapat dipinjam.");
        }

        // Cek bentrok sesama peminjaman di Node 3 Sarpras
        $bentrokPeminjaman = PeminjamanRuang::query()
            ->where('ruang_ulid', $ruang->ulid)
            ->where('tanggal', $data['tanggal'])
            ->whereIn('status', ['diajukan', 'disetujui'])
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai'])
            ->exists();

        if ($bentrokPeminjaman) {
            throw new InvalidArgumentException('Ruang sudah dipinjam pada tanggal dan rentang jam tersebut.');
        }

        // Langkah 1 Saga: Simpan reservasi awal di Node 3 Sarpras
        $peminjaman = PeminjamanRuang::create([
            'ruang_ulid' => $ruang->ulid,
            'semester_ulid' => $data['semester_ulid'] ?? null,
            'peminjam_nama' => $data['peminjam_nama'],
            'peminjam_user_id' => $data['peminjam_user_id'] ?? null,
            'keperluan' => $data['keperluan'],
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'],
            'jam_selesai' => $data['jam_selesai'],
            'status' => 'diajukan',
            'bentrok_jadwal_checked' => false,
            'catatan_saga' => 'Menunggu verifikasi bentrok jadwal ke Node Akademik.',
        ]);

        // Langkah 2 Saga: Verifikasi bentrok jadwal di Node 2 Akademik
        if (! $this->nodeHealth->isAvailable('akademik')) {
            $peminjaman->update([
                'status' => 'diajukan',
                'bentrok_jadwal_checked' => false,
                'catatan_saga' => 'Degradasi: Node Akademik sedang offline, verifikasi jadwal KBM perlu dicek manual.',
            ]);
            $this->audit->record('saga_degraded', 'sarpras', 'peminjaman_ruang', $peminjaman->ulid, 'Peminjaman diajukan saat Node Akademik offline');

            return $peminjaman->fresh();
        }

        $hariIndonesia = $this->mapDayToIndonesian(Carbon::parse($data['tanggal']));
        $jadwalBentrok = DB::connection('akademik')
            ->table('jadwal')
            ->whereNull('deleted_at')
            ->where('ruang_ref_ulid', $ruang->ulid)
            ->where('hari', $hariIndonesia)
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai']);

        if (! empty($data['semester_ulid'])) {
            $jadwalBentrok->where('semester_ulid', $data['semester_ulid']);
        }

        $konflik = $jadwalBentrok->first();

        if ($konflik) {
            // Kompensasi Saga: batalkan/tolak otomatis karena bentrok dengan jadwal pelajaran
            $peminjaman->update([
                'status' => 'ditolak',
                'bentrok_jadwal_checked' => true,
                'catatan_saga' => "Kompensasi Saga: Bentrok dengan jadwal KBM hari {$hariIndonesia} ({$konflik->jam_mulai} - {$konflik->jam_selesai}).",
            ]);
            $this->audit->record('saga_compensated', 'sarpras', 'peminjaman_ruang', $peminjaman->ulid, 'Peminjaman ditolak karena bentrok jadwal KBM');

            return $peminjaman->fresh();
        }

        $peminjaman->update([
            'status' => 'disetujui',
            'bentrok_jadwal_checked' => true,
            'catatan_saga' => "Terverifikasi bebas bentrok jadwal KBM hari {$hariIndonesia}.",
        ]);
        $this->audit->record('saga_approved', 'sarpras', 'peminjaman_ruang', $peminjaman->ulid, 'Peminjaman ruang disetujui bebas bentrok jadwal');

        return $peminjaman->fresh();
    }

    private function mapDayToIndonesian(Carbon $date): string
    {
        return match ($date->dayOfWeekIso) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        };
    }
}
