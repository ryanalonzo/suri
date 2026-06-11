<?php

use App\Enums\InterviewMode;
use App\Enums\InterviewStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An interview of a candidate for a position. Candidate PII is minimal by
     * design (name + optional email only). Soft delete = "hide from UI", NOT a
     * purge — the candidate-data chain (recordings/transcripts/evaluations) is
     * hard-deleted only by the retention engine or explicit admin purge.
     *
     * Rubric versions are pinned at evaluation time on the evaluation row; a
     * position's competencies/rubrics are resolved through position_id.
     */
    public function up(): void
    {
        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('position_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('candidate_name');
            $table->string('candidate_email')->nullable();
            $table->string('mode', 32)->default(InterviewMode::Uploaded->value);
            $table->string('status', 32)->default(InterviewStatus::Draft->value);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'position_id']);
            $table->index(['organization_id', 'created_at']);
        });

        DB::statement(
            'ALTER TABLE interviews ADD CONSTRAINT chk_interviews_mode CHECK (mode IN ('.InterviewMode::sqlList().'))'
        );
        DB::statement(
            'ALTER TABLE interviews ADD CONSTRAINT chk_interviews_status CHECK (status IN ('.InterviewStatus::sqlList().'))'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('interviews');
    }
};
