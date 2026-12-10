<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'akademik';

    public function up(): void
    {
        Schema::connection('akademik')->create('kompetensi_replika', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 20)->index();
            $table->string('nama', 120);
            $table->string('bidang_keahlian', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::connection('akademik')->create('tahun_ajaran_replika', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 20)->index();
            $table->string('nama', 60);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(false)->index();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::connection('akademik')->create('semester_replika', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('tahun_ajaran_ulid')->index();
            $table->string('kode', 30)->index();
            $table->string('nama', 80);
            $table->string('tipe', 20);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(false)->index();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::connection('akademik')->create('kelas_ref_replika', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 20)->index();
            $table->unsignedTinyInteger('tingkat');
            $table->string('nama', 60);
            $table->boolean('is_active')->default(true);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::connection('akademik')->create('mapel_ref_replika', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 20)->index();
            $table->string('nama', 120);
            $table->string('kelompok', 30);
            $table->unsignedTinyInteger('kkm')->default(75);
            $table->ulid('kompetensi_keahlian_ulid')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::connection('akademik')->create('ruang_ref', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 30)->index();
            $table->string('nama', 120);
            $table->string('jenis', 30);
            $table->unsignedInteger('kapasitas')->default(30);
            $table->ulid('kompetensi_keahlian_ulid')->nullable();
            $table->string('status', 30)->default('aktif')->index();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::connection('akademik')->create('outbox_event', function (Blueprint $table) {
            $table->id();
            $table->ulid('event_id')->unique();
            $table->string('aggregate_type', 80)->index();
            $table->string('aggregate_id', 64)->index();
            $table->string('type', 80)->index();
            $table->string('target_node', 30)->index();
            $table->json('payload');
            $table->enum('status', ['pending', 'processed', 'failed'])->default('pending')->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->useCurrent();
            $table->timestamp('published_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::connection('akademik')->create('inbox_event', function (Blueprint $table) {
            $table->id();
            $table->ulid('event_id')->unique();
            $table->string('source_node', 30)->index();
            $table->string('type', 80)->index();
            $table->json('payload');
            $table->timestamp('processed_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('akademik')->dropIfExists('inbox_event');
        Schema::connection('akademik')->dropIfExists('outbox_event');
        Schema::connection('akademik')->dropIfExists('ruang_ref');
        Schema::connection('akademik')->dropIfExists('mapel_ref_replika');
        Schema::connection('akademik')->dropIfExists('kelas_ref_replika');
        Schema::connection('akademik')->dropIfExists('semester_replika');
        Schema::connection('akademik')->dropIfExists('tahun_ajaran_replika');
        Schema::connection('akademik')->dropIfExists('kompetensi_replika');
    }
};
