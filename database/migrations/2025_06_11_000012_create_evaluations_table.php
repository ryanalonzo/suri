<?php

use App\Enums\EvaluationStatus;
use App\Enums\TranscriptPass;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One scoring run per interview. Stores the full audit trail required to
     * "survive a hiring dispute": prompt/model versions, the exact pinned rubric
     * versions scored against (rubric_set_snapshot), and the raw model response.
     * Re-evaluations create a NEW row and mark the prior `superseded` — never
     * overwrite. idempotency_key makes the queued job safe to retry. Hard-deleted
     * with the interview. Scores only the `final` (Pass 2) transcript.
     */
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $table->string('status', 32)->default(EvaluationStatus::Queued->value);
            $table->string('transcript_pass', 16)->default(TranscriptPass::Final->value);
            $table->jsonb('rubric_set_snapshot')->nullable(); // {competency_id: rubric_version}
            $table->string('prompt_version', 64)->nullable();
            $table->string('bluff_prompt_version', 64)->nullable();
            $table->string('model', 80)->nullable();
            $table->string('provider', 40)->nullable();
            $table->jsonb('raw_response')->nullable(); // schema-validated before persist
            $table->boolean('schema_valid')->default(false);
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedInteger('audio_seconds')->nullable();
            $table->unsignedBigInteger('cost_centavos')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->string('idempotency_key')->unique();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'interview_id']);
            $table->index(['interview_id', 'status']);
        });

        DB::statement(
            'ALTER TABLE evaluations ADD CONSTRAINT chk_evaluations_status CHECK (status IN ('.EvaluationStatus::sqlList().'))'
        );
        DB::statement(
            'ALTER TABLE evaluations ADD CONSTRAINT chk_evaluations_pass CHECK (transcript_pass IN ('.TranscriptPass::sqlList().'))'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};
