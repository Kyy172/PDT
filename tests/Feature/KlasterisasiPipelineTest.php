<?php

namespace Tests\Feature;

use App\Domain\Akademik\Models\Nilai;
use App\Domain\Akademik\Models\Presensi;
use App\Domain\Akademik\Models\Siswa;
use App\Domain\Core\Services\MasterReferensiService;
use App\Domain\Klaster\Models\FiturKlasterSiswa;
use App\Domain\Klaster\Services\KlasterService;
use App\Domain\Sarpras\Models\Aset;
use App\Domain\Sarpras\Models\KategoriAset;
use App\Domain\Sarpras\Models\KondisiAset;
use App\Domain\Sarpras\Services\SarprasService;
use Tests\TestCase;

class KlasterisasiPipelineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resetAllTestNodes();
    }

    public function test_end_to_end_siswa_clustering_pseudonymizes_identities_and_produces_silhouette(): void
    {
        $master = app(MasterReferensiService::class);
        $ta = $master->createTahunAjaran(['kode' => '2026', 'nama' => 'TA 2026', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2027-06-30', 'is_aktif' => true]);
        $sem = $master->createSemester(['tahun_ajaran_ulid' => $ta->ulid, 'kode' => 'S1', 'nama' => 'Sem 1', 'tipe' => 'Ganjil', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-20', 'is_aktif' => true]);
        $mapel = $master->createMapelRef(['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'Umum', 'kkm' => 75, 'is_active' => true]);

        $scores = [92, 90, 88, 76, 75, 74, 58, 55, 52];
        foreach ($scores as $idx => $skor) {
            $siswa = Siswa::create([
                'nis' => '20260' . $idx,
                'nama' => 'Rahasia Anak ' . $idx,
                'jk' => $idx % 2 === 0 ? 'L' : 'P',
                'tgl_lahir' => '2009-01-01',
                'status' => 'aktif',
            ]);
            Nilai::create([
                'siswa_ulid' => $siswa->ulid,
                'mapel_ref_ulid' => $mapel->ulid,
                'semester_ulid' => $sem->ulid,
                'tahun_ajaran_ulid' => $ta->ulid,
                'jenis' => 'uh',
                'skor' => $skor,
                'kkm' => 75,
            ]);
            Presensi::create([
                'siswa_ulid' => $siswa->ulid,
                'semester_ulid' => $sem->ulid,
                'tahun_ajaran_ulid' => $ta->ulid,
                'tanggal' => '2026-11-01',
                'status' => $skor < 65 ? 'A' : 'H',
            ]);
        }

        /** @var KlasterService $klaster */
        $klaster = app(KlasterService::class);
        $run = $klaster->runSiswaClustering($sem->ulid, null, true, true);

        $this->assertEquals('completed', $run->status);
        $this->assertEquals(9, $run->sample_count);
        $this->assertGreaterThan(0.2, $run->silhouette);
        $this->assertNotEmpty($run->elbow_inertia_json);
        $this->assertTrue($run->small_sample_warning); // n < 30 per klaster

        // Verifikasi UU PDP: tidak ada nama asli siswa di tabel fitur_klaster_siswa Node 4
        $fitur = FiturKlasterSiswa::first();
        $this->assertEquals(64, strlen($fitur->pseudonim_id));
        $this->assertStringNotContainsString('Rahasia Anak', json_encode($fitur->toArray()));

        $label = $klaster->saveLabel($run->ulid, 0, 'Kelompok Pendampingan');
        $this->assertEquals('Kelompok Pendampingan', $label->label);
    }

    public function test_sarpras_clustering_computes_rule_based_comparator_and_small_sample_warning(): void
    {
        $sarpras = app(SarprasService::class);
        $ruang = $sarpras->createRuang(['kode' => 'R1', 'nama' => 'Bengkel 1', 'jenis' => 'bengkel', 'kapasitas' => 30, 'jam_tersedia_mingguan' => 40, 'jam_terpakai_mingguan' => 32, 'status_k3' => 'layak', 'status' => 'aktif']);
        $kat = KategoriAset::create(['kode' => 'MESIN', 'nama' => 'Mesin', 'umur_ekonomis_tahun' => 10]);

        foreach ([5, 5, 3, 3, 1, 1] as $idx => $skor) {
            $aset = Aset::create([
                'kode' => 'A-' . $idx,
                'nama' => 'Alat #' . $idx,
                'kategori_ulid' => $kat->ulid,
                'ruang_ulid' => $ruang->ulid,
                'is_alat_praktik' => true,
                'tahun_perolehan' => $skor === 1 ? 2014 : 2024,
                'nilai_perolehan' => 5000000,
                'status_k3' => $skor === 1 ? 'tidak_layak' : 'aman',
                'status' => $skor === 1 ? 'rusak' : 'tersedia',
            ]);
            KondisiAset::create([
                'aset_ulid' => $aset->ulid,
                'tanggal' => '2026-11-10',
                'skor_kondisi' => $skor,
            ]);
        }

        $run = app(KlasterService::class)->runSarprasClustering(3, false, true);
        $this->assertEquals('completed', $run->status);
        $this->assertTrue($run->small_sample_warning);
        $this->assertArrayHasKey('Prioritas Tinggi', $run->rule_based_summary_json);
    }
}
