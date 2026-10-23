<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ligne_permission', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('permission_id')->nullable();
            $table->integer('vue_id')->nullable();
            $table->integer('role_id')->nullable();
            $table->integer('typepermission_id')->nullable();

            $table->index('permission_id');
            $table->index(['role_id', 'vue_id', 'typepermission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ligne_permission');
    }
};
