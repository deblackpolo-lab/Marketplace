<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve legacy etat/profil/profile/roles; new accounts start unactivated.
        // Future execution requires identity/collation preflight, never a backfill.
        Schema::table('client', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable();
            $table->string('auth_status', 20)->default('pending');
            $table->unique('email', 'client_email_unique');
        });
    }

    public function down(): void
    {
        // Destructive recovery is separately authorized; never an automatic repair.
        Schema::table('client', function (Blueprint $table) {
            $table->dropUnique('client_email_unique');
            $table->dropColumn(['email_verified_at', 'auth_status']);
        });
    }
};
