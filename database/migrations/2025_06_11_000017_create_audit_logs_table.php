<?php

use App\Enums\AuditAction;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only audit trail: who read/exported/purged which candidate data, when.
     * Append-only enforced at the DB (shares suri_forbid_mutation() with
     * consent_records). NEVER write transcript content or candidate PII into
     * `context` — log the subject reference and metadata only. Survives interview
     * purge (records the purge itself) and actor deletion (user_id nullOnDelete).
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 64);
            $table->string('subject_type')->nullable(); // polymorphic reference
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->jsonb('context')->nullable(); // metadata only — no PII / transcript text
            $table->timestamp('created_at')->nullable();

            $table->index(['organization_id', 'created_at']);
            $table->index(['organization_id', 'subject_type', 'subject_id']);
            $table->index(['organization_id', 'action', 'created_at']);
        });

        DB::statement(
            'ALTER TABLE audit_logs ADD CONSTRAINT chk_audit_logs_action CHECK (action IN ('.AuditAction::sqlList().'))'
        );

        // Append-only: block UPDATE and DELETE (function defined with consent_records).
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_audit_logs_immutable
                BEFORE UPDATE OR DELETE ON audit_logs
                FOR EACH ROW EXECUTE FUNCTION suri_forbid_mutation();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_logs_immutable ON audit_logs');
        Schema::dropIfExists('audit_logs');
        // The shared suri_forbid_mutation() function is dropped in the consent_records
        // migration's down() — it rolls back last (earlier timestamp), by which point no
        // trigger still depends on the function.
    }
};
