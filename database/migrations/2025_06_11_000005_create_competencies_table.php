<?php

use App\Enums\CompetencyCriticality;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A skill to verify for a position. Criticality drives the criticality-weighted
     * overall score; integer weight breaks ties within a tier. job_post_reference is
     * the content-validity trace (defensible "this skill is job-relevant").
     */
    public function up(): void
    {
        Schema::create('competencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('position_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('slug', 160); // stable key for fixtures/seeding
            $table->text('description')->nullable();
            $table->string('criticality', 32)->default(CompetencyCriticality::ShouldVerify->value);
            $table->unsignedSmallInteger('weight')->default(1); // relative weight within criticality tier (1-100)
            $table->text('job_post_reference')->nullable(); // content-validity trace
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['position_id', 'slug']);
            $table->index(['organization_id', 'position_id']);
        });

        DB::statement(
            'ALTER TABLE competencies ADD CONSTRAINT chk_competencies_criticality CHECK (criticality IN ('.CompetencyCriticality::sqlList().'))'
        );
        DB::statement(
            'ALTER TABLE competencies ADD CONSTRAINT chk_competencies_weight CHECK (weight BETWEEN 1 AND 100)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('competencies');
    }
};
