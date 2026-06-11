<?php

use App\Enums\PositionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A role being hired for. Owns competencies → rubrics. The pasted job post
     * (Phase 3 RubricDraftPrompt input) is retained for content-validity tracing.
     */
    public function up(): void
    {
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('job_post')->nullable(); // pasted source, drives rubric drafting + validity trace
            $table->string('status', 32)->default(PositionStatus::Draft->value);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
        });

        DB::statement(
            'ALTER TABLE positions ADD CONSTRAINT chk_positions_status CHECK (status IN ('.PositionStatus::sqlList().'))'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('positions');
    }
};
