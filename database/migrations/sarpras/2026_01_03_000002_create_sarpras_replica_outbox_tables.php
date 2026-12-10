<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sarpras';

    public function up(): void
    {
        Schema::connection('sarpras')->create('kompetensi_replika', function (Blueprint $table) {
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

        Schema::connection('sarpras')->create('outbox_event', function (Blueprint $table) {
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

        Schema::connection('sarpras')->create('inbox_event', function (Blueprint $table) {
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
        Schema::connection('sarpras')->dropIfExists('inbox_event');
        Schema::connection('sarpras')->dropIfExists('outbox_event');
        Schema::connection('sarpras')->dropIfExists('kompetensi_replika');
    }
};
