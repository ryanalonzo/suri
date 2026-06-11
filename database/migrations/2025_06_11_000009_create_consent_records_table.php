<?php

use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The legal spine of the product (RA 10173). Immutable, hash-chained per
     * organization: each record's hash = sha256(prev_hash || canonical_payload),
     * forming a tamper-evident chain. Immutability is enforced at the DATABASE
     * level via triggers — raw SQL / tinker / a careless job cannot mutate or
     * delete a consent record. Survives interview purge (interview_id nullable).
     */
    public function up(): void
    {
        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('interview_id')->nullable()->constrained()->nullOnDelete();
            // Append-only event: a grant, or a withdrawal that supersedes a prior grant.
            $table->string('type', 16)->default(ConsentType::Granted->value);
            $table->foreignId('supersedes_consent_record_id')->nullable()->constrained('consent_records')->nullOnDelete();
            $table->string('method', 32);
            $table->string('candidate_name');   // snapshot — survives interview edit/purge
            $table->string('candidate_email')->nullable();
            $table->string('consent_text_version'); // which legal copy was shown
            $table->string('locale', 8)->default('en'); // language consented in (tl|en)
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->string('affirmation_ref')->nullable(); // R2 key of recorded verbal affirmation
            $table->jsonb('payload'); // canonical snapshot that was hashed
            $table->char('prev_hash', 64)->nullable(); // null only for an org's first record
            $table->char('hash', 64)->unique();
            $table->unsignedBigInteger('sequence'); // per-org monotonic counter
            $table->timestamp('consented_at');
            $table->timestamp('created_at')->nullable();

            $table->unique(['organization_id', 'sequence']);
            $table->index('organization_id');
        });

        DB::statement(
            'ALTER TABLE consent_records ADD CONSTRAINT chk_consent_records_method CHECK (method IN ('.ConsentMethod::sqlList().'))'
        );
        DB::statement(
            'ALTER TABLE consent_records ADD CONSTRAINT chk_consent_records_type CHECK (type IN ('.ConsentType::sqlList().'))'
        );

        // DB-level immutability: block UPDATE and DELETE outright.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION suri_forbid_mutation() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Table % is append-only and immutable (TG_OP=%)', TG_TABLE_NAME, TG_OP;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER trg_consent_records_immutable
                BEFORE UPDATE OR DELETE ON consent_records
                FOR EACH ROW EXECUTE FUNCTION suri_forbid_mutation();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_consent_records_immutable ON consent_records');
        Schema::dropIfExists('consent_records');
        // Drop the shared trigger function last — this migration rolls back after
        // audit_logs (later timestamp), so no trigger depends on it anymore.
        DB::unprepared('DROP FUNCTION IF EXISTS suri_forbid_mutation()');
    }
};
