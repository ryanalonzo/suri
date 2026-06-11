<?php

use App\Enums\InvitationStatus;
use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Invitations back the invite-only org model (Phase 1 disabled public
     * registration). The full accept-flow UI lands in Phase 8; the schema is
     * defined here with the rest of the domain model.
     */
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email');
            $table->string('role', 32)->default(UserRole::Recruiter->value);
            $table->string('status', 32)->default(InvitationStatus::Pending->value);
            // Single-use token, stored hashed at rest (the raw token is emailed once).
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->unique(['organization_id', 'email']);
        });

        DB::statement(
            'ALTER TABLE invitations ADD CONSTRAINT chk_invitations_role CHECK (role IN ('.UserRole::sqlList().'))'
        );
        DB::statement(
            'ALTER TABLE invitations ADD CONSTRAINT chk_invitations_status CHECK (status IN ('.InvitationStatus::sqlList().'))'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
