<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve the singular legacy administrator table separately from users.
        Schema::create('user', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('login')->nullable();
            $table->string('password')->nullable();
            $table->string('role')->nullable();
            $table->string('nom_user')->nullable();
            $table->string('prenom')->nullable();
            $table->string('sexe')->nullable();
            $table->string('adresse')->nullable();
            $table->string('photo')->nullable();
            $table->string('tel')->nullable();

            $table->index('login');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user');
    }
};
