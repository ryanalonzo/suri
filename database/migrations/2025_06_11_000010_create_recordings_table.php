<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Candidate audio on Cloudflare R2. Stores the storage KEY only — never a URL
     * (signed on demand with short TTL). consent_record_id is NOT NULL with
     * restrictOnDelete: a recording cannot exist without consent (DB-enforced, the
     * Phase 4 gate). Hard-deleted by the retention purge (no soft delete) so
     * deletion is real deletion (RA 10173). channels/channel_map are present now
     * so Phase 10 live capture needs no migration.
     */
    public function up(): void
    {
        Schema::create('recordings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consent_record_id')->constrained()->restrictOnDelete();
            $table->string('storage_disk', 32)->default('r2');
            $table->string('storage_key');     // R2 object key, never a URL
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 128)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->char('checksum_sha256', 64)->nullable();
            $table->unsignedInteger('duration_ms')->nullable(); // null until audio probe
            $table->unsignedSmallInteger('channels')->default(1); // 1 room-mic, 2 split (Phase 10)
            $table->jsonb('channel_map')->nullable();
            $table->unsignedInteger('sample_rate')->nullable();
            $table->timestamp('pass1_completed_at')->nullable();
            $table->timestamp('pass2_completed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'interview_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recordings');
    }
};
