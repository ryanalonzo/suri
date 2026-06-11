<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Question bank + drill-down tree for a rubric version. Self-referential
     * (parent_question_id) builds the Level 1→3 drill tree. expected_signals /
     * red_flags carry Taglish/code-switched concept anchors so substance is
     * rewarded regardless of language. Questions are frozen with their rubric
     * version (no soft delete — editing forks a new rubric version).
     */
    public function up(): void
    {
        Schema::create('rubric_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rubric_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_question_id')->nullable()->constrained('rubric_questions')->cascadeOnDelete();
            $table->unsignedSmallInteger('depth_level')->default(1); // 1 claim / 2 method / 3 judgment
            $table->text('question_text');
            $table->text('read_aloud_text')->nullable(); // non-specialist phrasing
            $table->text('intent')->nullable();
            $table->jsonb('expected_signals')->nullable();
            $table->jsonb('red_flags')->nullable();
            $table->jsonb('model_answer')->nullable();
            $table->string('trigger_condition')->nullable(); // when to ask this follow-up
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamps();

            $table->index(['rubric_id', 'parent_question_id']);
        });

        DB::statement(
            'ALTER TABLE rubric_questions ADD CONSTRAINT chk_rubric_questions_depth CHECK (depth_level BETWEEN 1 AND 3)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('rubric_questions');
    }
};
