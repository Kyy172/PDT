<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'core';

    public function up(): void
    {
        Schema::connection('core')->create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('user_name', 120)->nullable();
            $table->string('role_slug', 50)->nullable()->index();
            $table->string('action', 60)->index();
            $table->string('node', 30)->index();
            $table->string('entity_type', 80)->index();
            $table->string('entity_id', 64)->nullable()->index();
            $table->string('summary', 255);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::connection('core')->create('pdp_consent_log', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('siswa_ulid')->index();
            $table->string('subjek_nama', 120);
            $table->string('tujuan_pemrosesan', 180);
            $table->enum('status_persetujuan', ['disetujui', 'ditolak', 'dicabut'])->default('disetujui');
            $table->date('tanggal_persetujuan');
            $table->string('wali_penandatangan', 120);
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->timestamps();
        });

        Schema::connection('core')->create('backup_uji_log', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('node', 30)->index();
            $table->enum('jenis_aksi', ['backup', 'uji_restore'])->index();
            $table->string('file_path', 255)->nullable();
            $table->unsignedBigInteger('ukuran_bytes')->default(0);
            $table->decimal('durasi_detik', 8, 2)->default(0);
            $table->enum('status', ['berhasil', 'gagal'])->default('berhasil');
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('dilakukan_oleh')->nullable();
            $table->timestamp('executed_at')->useCurrent()->index();
            $table->timestamps();
        });

        Schema::connection('core')->create('outbox_event', function (Blueprint $table) {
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
    }

    public function down(): void
    {
        Schema::connection('core')->dropIfExists('outbox_event');
        Schema::connection('core')->dropIfExists('backup_uji_log');
        Schema::connection('core')->dropIfExists('pdp_consent_log');
        Schema::connection('core')->dropIfExists('audit_log');
    }
};
