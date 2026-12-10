<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'akademik';

    public function up(): void
    {
        Schema::connection('akademik')->create('siswa', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('nis', 30)->unique();
            $table->string('nisn', 30)->nullable()->index();
            $table->string('nama', 120);
            $table->enum('jk', ['L', 'P']);
            $table->date('tgl_lahir');
            $table->ulid('kompetensi_keahlian_ulid')->nullable()->index();
            $table->text('alamat_encrypted')->nullable();
            $table->text('kontak_ortu_encrypted')->nullable();
            $table->text('nik_encrypted')->nullable();
            $table->enum('status', ['aktif', 'lulus', 'pindah', 'nonaktif'])->default('aktif')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('akademik')->create('guru', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('nip', 35)->unique();
            $table->string('nama', 120);
            $table->enum('jenis_ptk', ['Guru Mapel', 'Guru Produktif', 'Guru BK', 'Kepala Bengkel'])->default('Guru Mapel');
            $table->ulid('kompetensi_keahlian_ulid')->nullable()->index();
            $table->enum('status', ['aktif', 'cuti', 'nonaktif'])->default('aktif')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('akademik')->create('rombel', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('tahun_ajaran_ulid')->index();
            $table->ulid('kelas_ref_ulid')->index();
            $table->ulid('kompetensi_keahlian_ulid')->nullable()->index();
            $table->ulid('wali_guru_ulid')->nullable()->index();
            $table->string('nama', 80);
            $table->unsignedTinyInteger('tingkat');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('akademik')->create('keanggotaan_rombel', function (Blueprint $table) {
            $table->id();
            $table->ulid('rombel_ulid')->index();
            $table->ulid('siswa_ulid')->index();
            $table->ulid('tahun_ajaran_ulid')->index();
            $table->enum('status', ['aktif', 'mutasi'])->default('aktif');
            $table->timestamps();
            $table->unique(['rombel_ulid', 'siswa_ulid']);
        });

        Schema::connection('akademik')->create('nilai', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('siswa_ulid')->index();
            $table->ulid('mapel_ref_ulid')->index();
            $table->ulid('semester_ulid')->index();
            $table->ulid('tahun_ajaran_ulid')->index();
            $table->enum('jenis', ['tugas', 'uh', 'uts', 'uas', 'praktik'])->default('uh');
            $table->decimal('skor', 5, 2);
            $table->unsignedTinyInteger('kkm')->default(75);
            $table->string('catatan')->nullable();
            $table->timestamps();
            $table->index(['tahun_ajaran_ulid', 'semester_ulid', 'siswa_ulid'], 'nilai_partisi_idx');
        });

        Schema::connection('akademik')->create('presensi', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('siswa_ulid')->index();
            $table->ulid('semester_ulid')->index();
            $table->ulid('tahun_ajaran_ulid')->index();
            $table->date('tanggal')->index();
            $table->enum('status', ['H', 'I', 'S', 'A'])->default('H');
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['siswa_ulid', 'tanggal']);
            $table->index(['tahun_ajaran_ulid', 'semester_ulid'], 'presensi_partisi_idx');
        });

        Schema::connection('akademik')->create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('rombel_ulid')->index();
            $table->ulid('semester_ulid')->index();
            $table->ulid('mapel_ref_ulid')->index();
            $table->ulid('guru_ulid')->index();
            $table->ulid('ruang_ref_ulid')->index();
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'])->index();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->boolean('perlu_tinjauan')->default(false)->index();
            $table->string('catatan_tinjauan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('akademik')->create('pkl_penempatan', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('siswa_ulid')->index();
            $table->ulid('semester_ulid')->index();
            $table->ulid('kompetensi_keahlian_ulid')->nullable()->index();
            $table->string('nama_dudi', 140);
            $table->string('lokasi_dudi', 140);
            $table->ulid('pembimbing_guru_ulid')->nullable()->index();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->decimal('nilai_industri', 5, 2)->nullable();
            $table->enum('status', ['terjadwal', 'berjalan', 'selesai', 'dibatalkan'])->default('berjalan');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('akademik')->create('uji_kompetensi', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('siswa_ulid')->index();
            $table->ulid('semester_ulid')->index();
            $table->ulid('kompetensi_keahlian_ulid')->nullable()->index();
            $table->string('skema_sertifikasi', 140);
            $table->string('asesor', 120);
            $table->date('tanggal_uji');
            $table->decimal('skor', 5, 2);
            $table->enum('predikat', ['Kompeten', 'Belum Kompeten']);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::connection('akademik')->dropIfExists('uji_kompetensi');
        Schema::connection('akademik')->dropIfExists('pkl_penempatan');
        Schema::connection('akademik')->dropIfExists('jadwal');
        Schema::connection('akademik')->dropIfExists('presensi');
        Schema::connection('akademik')->dropIfExists('nilai');
        Schema::connection('akademik')->dropIfExists('keanggotaan_rombel');
        Schema::connection('akademik')->dropIfExists('rombel');
        Schema::connection('akademik')->dropIfExists('guru');
        Schema::connection('akademik')->dropIfExists('siswa');
    }
};
