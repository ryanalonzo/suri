<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The Phase 2 consent_records immutability trigger forbids ALL updates — but
     * retention purge force-deletes the interview, whose FK does ON DELETE SET
     * NULL on consent_records.interview_id, which is itself an UPDATE. That is the
     * ONE legitimate system mutation: severing the live interview link when the
     * candidate data is purged. The legal record (payload + hash) is unchanged and
     * still verifies, because the hash covers the stored payload, not this column.
     *
     * This swaps consent_records onto a dedicated trigger function that allows
     * exactly that sever (interview_id -> NULL, nothing else changes) and blocks
     * everything else. audit_logs keeps the strict suri_forbid_mutation().
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION suri_consent_immutable() RETURNS trigger AS $$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'consent_records is append-only and immutable (DELETE forbidden)';
                END IF;

                -- Allow only: severing interview_id to NULL on interview purge, with no other change.
                IF NEW.interview_id IS NULL
                   AND (to_jsonb(NEW) - 'interview_id') = (to_jsonb(OLD) - 'interview_id') THEN
                    RETURN NEW;
                END IF;

                RAISE EXCEPTION 'consent_records is append-only and immutable (UPDATE forbidden)';
            END;
            $$ LANGUAGE plpgsql;

            DROP TRIGGER IF EXISTS trg_consent_records_immutable ON consent_records;
            CREATE TRIGGER trg_consent_records_immutable
                BEFORE UPDATE OR DELETE ON consent_records
                FOR EACH ROW EXECUTE FUNCTION suri_consent_immutable();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_consent_records_immutable ON consent_records;
            CREATE TRIGGER trg_consent_records_immutable
                BEFORE UPDATE OR DELETE ON consent_records
                FOR EACH ROW EXECUTE FUNCTION suri_forbid_mutation();
            DROP FUNCTION IF EXISTS suri_consent_immutable();
        SQL);
    }
};
