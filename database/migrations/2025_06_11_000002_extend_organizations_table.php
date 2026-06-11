<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 2 extends the minimal Phase 1 organizations table with retention
     * settings (the per-org knob the Phase 4 retention engine enforces) and
     * tenant status.
     */
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('status', 32)->default('active')->after('slug');
            $table->unsignedSmallInteger('retention_days')->nullable()->after('status');
            $table->jsonb('settings')->nullable()->after('retention_days');
        });

        DB::statement(
            "ALTER TABLE organizations ADD CONSTRAINT chk_organizations_status CHECK (status IN ('active', 'suspended'))"
        );
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE organizations DROP CONSTRAINT IF EXISTS chk_organizations_status');

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['status', 'retention_days', 'settings']);
        });
    }
};
