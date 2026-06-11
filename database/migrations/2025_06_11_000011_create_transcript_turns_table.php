<?php

use App\Enums\Speaker;
use App\Enums\TranscriptPass;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Speaker-attributed transcript turns — the highest-volume table (1-2k turns
     * per 2h interview, plus live pass). Timing is integer milliseconds from the
     * start of the recording (exact sort/range scans, maps to the audio scrubber).
     * Hard-deleted with the interview (real deletion, RA 10173). Partitioning, when
     * needed, is HASH by interview_id — not done in V1 (see PHASE_02_NOTES).
     * Never log `text` (candidate PII).
     */
    public function up(): void
    {
        Schema::create('transcript_turns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recording_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('pass', 16); // live | final
            $table->string('speaker', 16); // interviewer | candidate
            $table->unsignedInteger('turn_index'); // ordinal within interview+pass
            $table->unsignedInteger('started_ms');
            $table->unsignedInteger('ended_ms');
            $table->text('text');
            $table->float('confidence')->nullable(); // 0..1
            $table->timestamp('created_at')->nullable();

            $table->index(['interview_id', 'pass', 'turn_index']);
            $table->index(['interview_id', 'started_ms']);
            $table->index('organization_id');
        });

        DB::statement(
            'ALTER TABLE transcript_turns ADD CONSTRAINT chk_transcript_turns_pass CHECK (pass IN ('.TranscriptPass::sqlList().'))'
        );
        DB::statement(
            'ALTER TABLE transcript_turns ADD CONSTRAINT chk_transcript_turns_speaker CHECK (speaker IN ('.Speaker::sqlList().'))'
        );
        DB::statement(
            'ALTER TABLE transcript_turns ADD CONSTRAINT chk_transcript_turns_timing CHECK (ended_ms >= started_ms)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('transcript_turns');
    }
};
