<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An unguessable token backing the shareable candidate consent link
     * (/consent/{token}). Distinct from the bigint PK so the public link never
     * exposes an enumerable id. Nullable + expiry so it can be rotated/revoked.
     */
    public function up(): void
    {
        Schema::table('interviews', function (Blueprint $table) {
            $table->string('consent_token', 64)->nullable()->unique()->after('status');
            $table->timestamp('consent_token_expires_at')->nullable()->after('consent_token');
        });
    }

    public function down(): void
    {
        Schema::table('interviews', function (Blueprint $table) {
            $table->dropColumn(['consent_token', 'consent_token_expires_at']);
        });
    }
};
