<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'analitik';

    public function up(): void
    {
        Schema::connection('analitik')->create('etl_sync_log', function (Blueprint $table) {
            $table->id();
            $table->string('domain', 40)->index();
            $table->unsignedInteger('records_processed')->default(0);
            $table->timestamp('data_as_of')->index();
            $table->decimal('duration_ms', 10, 2)->default(0);
            $table->enum('status', ['berhasil', 'gagal'])->default('berhasil');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::connection('analitik')->create('fitur_klaster_siswa', function (Blueprint $table) {
            $table->id();
            $table->string('pseudonim_id', 64)->index();
            $table->ulid('semester_ulid')->index();
            $table->string('kompetensi_kode', 30)->nullable()->index();
            $table->decimal('rata_nilai', 6, 2)->default(0);
            $table->decimal('std_dev_nilai', 6, 2)->default(0);
            $table->decimal('tren_nilai', 6, 2)->default(0);
            $table->decimal('persen_hadir', 6, 2)->default(0);
            $table->unsignedInteger('jumlah_alpa')->default(0);
            $table->unsignedInteger('mapel_bawah_kkm')->default(0);
            $table->decimal('nilai_praktik_rata', 6, 2)->default(0);
            $table->timestamp('data_as_of')->nullable();
            $table->timestamps();
            $table->unique(['pseudonim_id', 'semester_ulid']);
        });

        Schema::connection('analitik')->create('fitur_klaster_sarpras', function (Blueprint $table) {
            $table->id();
            $table->ulid('aset_ulid')->unique();
            $table->string('kode_aset', 35)->index();
            $table->string('nama_aset', 140);
            $table->string('ruang_nama', 120)->nullable();
            $table->decimal('umur_aset', 6, 2)->default(0);
            $table->decimal('skor_kondisi_terakhir', 4, 2)->default(3);
            $table->unsignedInteger('jumlah_rusak_12bln')->default(0);
            $table->decimal('total_biaya_pemeliharaan', 14, 2)->default(0);
            $table->decimal('tingkat_utilisasi', 6, 4)->default(0);
            $table->unsignedInteger('kategori_encoded')->default(1);
            $table->boolean('is_alat_praktik')->default(false);
            $table->timestamp('data_as_of')->nullable();
            $table->timestamps();
        });

        Schema::connection('analitik')->create('klaster_run', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->enum('domain', ['siswa', 'sarpras'])->index();
            $table->ulid('semester_ulid')->nullable()->index();
            $table->string('algoritma', 40)->default('kmeans');
            $table->string('engine', 30)->default('php_fallback');
            $table->unsignedTinyInteger('k')->default(3);
            $table->boolean('auto_k')->default(true);
            $table->json('elbow_inertia_json')->nullable();
            $table->decimal('silhouette', 6, 4)->nullable();
            $table->decimal('inertia', 14, 4)->nullable();
            $table->unsignedInteger('sample_count')->default(0);
            $table->boolean('small_sample_warning')->default(false);
            $table->json('rule_based_summary_json')->nullable();
            $table->json('parameter_json')->nullable();
            $table->enum('status', ['queued', 'running', 'completed', 'failed'])->default('queued')->index();
            $table->text('error_message')->nullable();
            $table->timestamp('data_as_of')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::connection('analitik')->create('klaster_centroid', function (Blueprint $table) {
            $table->id();
            $table->ulid('run_ulid')->index();
            $table->unsignedTinyInteger('klaster_no');
            $table->unsignedInteger('member_count')->default(0);
            $table->boolean('small_cluster_warning')->default(false);
            $table->json('centroid_json');
            $table->timestamps();
            $table->unique(['run_ulid', 'klaster_no']);
        });

        Schema::connection('analitik')->create('klaster_hasil', function (Blueprint $table) {
            $table->id();
            $table->ulid('run_ulid')->index();
            $table->string('entitas_id', 64)->index();
            $table->unsignedTinyInteger('klaster_no');
            $table->decimal('jarak_ke_centroid', 10, 4)->default(0);
            $table->decimal('pca_x', 10, 4)->default(0);
            $table->decimal('pca_y', 10, 4)->default(0);
            $table->string('rule_based_prioritas', 30)->nullable();
            $table->json('fitur_snapshot_json')->nullable();
            $table->timestamps();
            $table->index(['run_ulid', 'klaster_no']);
        });

        Schema::connection('analitik')->create('klaster_label', function (Blueprint $table) {
            $table->id();
            $table->ulid('run_ulid')->index();
            $table->unsignedTinyInteger('klaster_no');
            $table->string('label', 80);
            $table->text('deskripsi')->nullable();
            $table->text('rekomendasi_tindakan')->nullable();
            $table->string('ditetapkan_oleh', 120);
            $table->timestamp('ditetapkan_at')->useCurrent();
            $table->timestamps();
            $table->unique(['run_ulid', 'klaster_no']);
        });
    }

    public function down(): void
    {
        Schema::connection('analitik')->dropIfExists('klaster_label');
        Schema::connection('analitik')->dropIfExists('klaster_hasil');
        Schema::connection('analitik')->dropIfExists('klaster_centroid');
        Schema::connection('analitik')->dropIfExists('klaster_run');
        Schema::connection('analitik')->dropIfExists('fitur_klaster_sarpras');
        Schema::connection('analitik')->dropIfExists('fitur_klaster_siswa');
        Schema::connection('analitik')->dropIfExists('etl_sync_log');
    }
};
