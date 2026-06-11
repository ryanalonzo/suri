<?php

use App\Enums\SignalType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Evidence or it didn't happen" (Product Principle 2). Each row anchors a
     * skill score to an exact transcript turn + verbatim quote + why it matters.
     * signal_type stores both supporting evidence and red flags, so a low/bluff
     * score shows its damaging quotes (defensible in a dispute). Append-only — a
     * disagreeing re-eval is a new evaluation with new evidence, not a mutation.
     */
    public function up(): void
    {
        Schema::create('evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_score_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transcript_turn_id')->constrained()->restrictOnDelete();
            $table->text('quote'); // exact substring of the turn (verified on persist)
            $table->unsignedInteger('start_ms')->nullable();
            $table->unsignedInteger('end_ms')->nullable();
            $table->text('why_it_matters');
            $table->string('signal_type', 32)->default(SignalType::ExpectedSignal->value);
            $table->unsignedSmallInteger('depth_level')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('skill_score_id');
            $table->index('transcript_turn_id');
            $table->index('organization_id');
        });

        DB::statement(
            'ALTER TABLE evidence ADD CONSTRAINT chk_evidence_signal_type CHECK (signal_type IN ('.SignalType::sqlList().'))'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('evidence');
    }
};
