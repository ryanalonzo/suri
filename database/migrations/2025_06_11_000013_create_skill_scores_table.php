<?php

use App\Enums\SkillStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-competency depth score for an evaluation. The heart of fairness:
     *   - score is NULL if and only if status = 'untested' (DB CHECK).
     *     "untested" is excluded from the overall aggregate — never a 0.
     *   - weight_applied is frozen here so the criticality-weighted overall is
     *     reproducible even after the rubric's weights change later.
     *   - verified/weak rows MUST cite >=1 evidence row (enforced in app + tests).
     * No language/accent/fluency dimension exists — by design.
     */
    public function up(): void
    {
        Schema::create('skill_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('competency_id')->constrained()->restrictOnDelete();
            $table->decimal('score', 4, 2)->nullable(); // 0.00-10.00; NULL iff untested
            $table->string('status', 16);
            $table->unsignedSmallInteger('depth_level_reached')->nullable(); // 1/2/3
            $table->string('confidence', 8)->nullable(); // model evidentiary confidence (NOT a scoring input)
            $table->unsignedSmallInteger('weight_applied')->nullable(); // frozen effective weight
            $table->text('rationale')->nullable();
            $table->timestamps();

            $table->unique(['evaluation_id', 'competency_id']);
            $table->index('organization_id');
        });

        DB::statement(
            'ALTER TABLE skill_scores ADD CONSTRAINT chk_skill_scores_status CHECK (status IN ('.SkillStatus::sqlList().'))'
        );
        DB::statement(
            'ALTER TABLE skill_scores ADD CONSTRAINT chk_skill_scores_score_range CHECK (score IS NULL OR (score >= 0 AND score <= 10))'
        );
        // untested <=> score IS NULL. Makes "untested != failed" structurally impossible to fudge.
        DB::statement(
            "ALTER TABLE skill_scores ADD CONSTRAINT chk_skill_scores_untested_null CHECK ((status = 'untested') = (score IS NULL))"
        );
        DB::statement(
            'ALTER TABLE skill_scores ADD CONSTRAINT chk_skill_scores_depth CHECK (depth_level_reached IS NULL OR depth_level_reached BETWEEN 1 AND 3)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_scores');
    }
};
