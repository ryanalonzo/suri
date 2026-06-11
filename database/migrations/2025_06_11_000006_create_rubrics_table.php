<?php

use App\Enums\RubricSource;
use App\Enums\RubricStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Versioned rubric per competency (the moat). Editing a `live` rubric never
     * mutates the row — it forks a new version (status=draft). At most ONE live
     * version per competency, enforced by a partial unique index. BARS anchors
     * live in scoring_guide; an AI draft cannot reach expert_reviewed without a
     * named reviewer.
     */
    public function up(): void
    {
        Schema::create('rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('competency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_rubric_id')->nullable()->constrained('rubrics')->nullOnDelete();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 32)->default(RubricStatus::Draft->value);
            $table->string('source', 32)->default(RubricSource::HumanAuthored->value);
            $table->jsonb('scoring_guide')->nullable(); // BARS anchors {scale_min,scale_max,anchors[]}
            $table->jsonb('model_answers')->nullable();  // reference answers keyed by depth level
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->text('changelog')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['competency_id', 'version']);
            $table->index(['organization_id', 'competency_id', 'version']);
        });

        DB::statement(
            'ALTER TABLE rubrics ADD CONSTRAINT chk_rubrics_status CHECK (status IN ('.RubricStatus::sqlList().'))'
        );
        DB::statement(
            'ALTER TABLE rubrics ADD CONSTRAINT chk_rubrics_source CHECK (source IN ('.RubricSource::sqlList().'))'
        );

        // At most one live version per competency (high-value invariant, DB-enforced).
        DB::statement(
            "CREATE UNIQUE INDEX uq_rubrics_one_live_per_competency ON rubrics (competency_id) WHERE status = 'live' AND deleted_at IS NULL"
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS uq_rubrics_one_live_per_competency');
        Schema::dropIfExists('rubrics');
    }
};
