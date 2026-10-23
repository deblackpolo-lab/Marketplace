<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('nom')->nullable();
            $table->string('prenom')->nullable();
            $table->string('password')->nullable();
            $table->string('email')->nullable();
            $table->string('profil')->nullable();
            $table->string('code')->nullable();
            $table->string('adresse')->nullable();
            $table->string('raison_sociale')->nullable();
            // These are separate fields in the dump, not spelling corrections.
            $table->string('profile', 100)->nullable();
            $table->string('ville', 100)->nullable();
            $table->string('pays')->nullable();
            $table->string('etat', 100)->nullable();
            $table->string('tel', 100)->nullable();
            $table->integer('roles')->default(1);
            $table->string('photo')->nullable();

            // Lookup indexes do not introduce new uniqueness or role rules.
            $table->index('email');
            $table->index(['profil', 'nom']);
            $table->index('roles');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client');
    }
};
