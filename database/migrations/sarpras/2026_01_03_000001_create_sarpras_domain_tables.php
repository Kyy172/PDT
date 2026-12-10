<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sarpras';

    public function up(): void
    {
        Schema::connection('sarpras')->create('ruang', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 30)->unique();
            $table->string('nama', 120);
            $table->enum('jenis', ['kelas', 'lab', 'bengkel', 'gudang', 'kantor'])->default('kelas')->index();
            $table->ulid('kompetensi_keahlian_ulid')->nullable()->index();
            $table->unsignedInteger('kapasitas')->default(32);
            $table->decimal('jam_tersedia_mingguan', 6, 2)->default(40);
            $table->decimal('jam_terpakai_mingguan', 6, 2)->default(0);
            $table->enum('status_k3', ['layak', 'perlu_perbaikan', 'berbahaya'])->default('layak')->index();
            $table->enum('status', ['aktif', 'perbaikan', 'nonaktif'])->default('aktif')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('sarpras')->create('kategori_aset', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 25)->unique();
            $table->string('nama', 100);
            $table->unsignedTinyInteger('umur_ekonomis_tahun')->default(5);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('sarpras')->create('aset', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 35)->unique();
            $table->string('nama', 140);
            $table->ulid('kategori_ulid')->index();
            $table->ulid('ruang_ulid')->index();
            $table->ulid('kompetensi_keahlian_ulid')->nullable()->index();
            $table->boolean('is_alat_praktik')->default(false)->index();
            $table->unsignedSmallInteger('tahun_perolehan');
            $table->decimal('nilai_perolehan', 14, 2)->default(0);
            $table->enum('status_k3', ['aman', 'waspada', 'tidak_layak'])->default('aman')->index();
            $table->date('tanggal_kalibrasi_terakhir')->nullable();
            $table->enum('status', ['tersedia', 'dipinjam', 'rusak', 'perbaikan', 'dihapus'])->default('tersedia')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('sarpras')->create('kondisi_aset', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('aset_ulid')->index();
            $table->date('tanggal')->index();
            $table->unsignedTinyInteger('skor_kondisi');
            $table->text('catatan')->nullable();
            $table->string('dicatat_oleh', 120)->nullable();
            $table->timestamps();
        });

        Schema::connection('sarpras')->create('pemeliharaan', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('aset_ulid')->index();
            $table->date('tanggal')->index();
            $table->enum('jenis', ['preventif', 'korektif', 'kalibrasi', 'k3'])->default('preventif');
            $table->string('deskripsi', 255);
            $table->decimal('biaya', 14, 2)->default(0);
            $table->string('teknisi', 120)->nullable();
            $table->enum('status', ['dijadwalkan', 'proses', 'selesai'])->default('selesai');
            $table->timestamps();
        });

        Schema::connection('sarpras')->create('peminjaman_ruang', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('ruang_ulid')->index();
            $table->ulid('semester_ulid')->nullable()->index();
            $table->string('peminjam_nama', 120);
            $table->unsignedBigInteger('peminjam_user_id')->nullable();
            $table->string('keperluan', 200);
            $table->date('tanggal')->index();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak', 'selesai', 'dibatalkan'])->default('diajukan')->index();
            $table->boolean('bentrok_jadwal_checked')->default(false);
            $table->string('catatan_saga')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('sarpras')->dropIfExists('peminjaman_ruang');
        Schema::connection('sarpras')->dropIfExists('pemeliharaan');
        Schema::connection('sarpras')->dropIfExists('kondisi_aset');
        Schema::connection('sarpras')->dropIfExists('aset');
        Schema::connection('sarpras')->dropIfExists('kategori_aset');
        Schema::connection('sarpras')->dropIfExists('ruang');
    }
};
