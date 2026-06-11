<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Interviewer coaching feedback (not candidate scoring). Coverage stats,
     * talk-time ratio, drill depth, and flagged_questions — including the
     * anti-discrimination guard: protected-attribute questions (age, sex, marital
     * status, religion, pregnancy, disability, region) are flagged HERE, against
     * the interviewer, and must never enter the candidate scoring path.
     */
    public function up(): void
    {
        Schema::create('process_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evaluation_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('must_verify_covered')->default(0);
            $table->unsignedSmallInteger('must_verify_total')->default(0);
            $table->decimal('avg_drill_depth', 2, 1)->nullable();
            $table->jsonb('talk_time')->nullable(); // {interviewer_ms, candidate_ms, ratio}
            $table->jsonb('flagged_questions')->nullable(); // [{turn_id, type, attribute?, suggestion}]
            $table->text('coaching_notes')->nullable();
            $table->string('prompt_version', 64)->nullable();
            $table->string('model', 80)->nullable();
            $table->timestamps();

            $table->index('organization_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_audits');
    }
};
