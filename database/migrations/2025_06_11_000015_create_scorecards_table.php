<?php

use App\Enums\Recommendation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The deliverable. overall_score is the criticality-weighted aggregate over
     * TESTED competencies only (NULL if nothing was testable). overall_basis stores
     * the full computation so the math is reproducible/disputable. recommendation is
     * evidence-framed (never hire/no-hire); strong_evidence is capped when must-verify
     * coverage is incomplete. Coverage counts make "honest coverage" auditable.
     */
    public function up(): void
    {
        Schema::create('scorecards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evaluation_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('overall_score', 4, 1)->nullable(); // 0.0-10.0; NULL if nothing tested
            $table->jsonb('overall_basis')->nullable(); // computation breakdown
            $table->string('recommendation', 32);
            $table->text('recommendation_rationale')->nullable();
            $table->boolean('coverage_complete')->default(false);
            $table->unsignedSmallInteger('must_verify_tested')->default(0);
            $table->unsignedSmallInteger('must_verify_total')->default(0);
            $table->text('narrative')->nullable();
            $table->timestamps();

            $table->index('organization_id');
        });

        DB::statement(
            'ALTER TABLE scorecards ADD CONSTRAINT chk_scorecards_recommendation CHECK (recommendation IN ('.Recommendation::sqlList().'))'
        );
        DB::statement(
            'ALTER TABLE scorecards ADD CONSTRAINT chk_scorecards_overall_range CHECK (overall_score IS NULL OR (overall_score >= 0 AND overall_score <= 10))'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('scorecards');
    }
};
