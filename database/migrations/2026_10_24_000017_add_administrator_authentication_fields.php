<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // No existing administrator is enabled by a schema upgrade.
        Schema::table('user', function (Blueprint $table) {
            $table->boolean('auth_enabled')->default(false);
            $table->unique('login', 'user_login_unique');
        });
    }

    public function down(): void
    {
        // Destructive recovery is separately authorized; never an automatic repair.
        Schema::table('user', function (Blueprint $table) {
            $table->dropUnique('user_login_unique');
            $table->dropColumn('auth_enabled');
        });
    }
};
