<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'core';

    public function up(): void
    {
        Schema::connection('core')->create('kompetensi_keahlian', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 20)->unique();
            $table->string('nama', 120);
            $table->string('bidang_keahlian', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('core')->create('tahun_ajaran', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 20)->unique();
            $table->string('nama', 60);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('core')->create('semester', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->ulid('tahun_ajaran_ulid')->index();
            $table->string('kode', 30)->unique();
            $table->string('nama', 80);
            $table->enum('tipe', ['Ganjil', 'Genap']);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('core')->create('kelas_ref', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 20)->unique();
            $table->unsignedTinyInteger('tingkat');
            $table->string('nama', 60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('core')->create('mapel_ref', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kode', 20)->unique();
            $table->string('nama', 120);
            $table->enum('kelompok', ['Umum', 'Kejuruan', 'Muatan Lokal'])->default('Umum');
            $table->unsignedTinyInteger('kkm')->default(75);
            $table->ulid('kompetensi_keahlian_ulid')->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::connection('core')->dropIfExists('mapel_ref');
        Schema::connection('core')->dropIfExists('kelas_ref');
        Schema::connection('core')->dropIfExists('semester');
        Schema::connection('core')->dropIfExists('tahun_ajaran');
        Schema::connection('core')->dropIfExists('kompetensi_keahlian');
    }
};
