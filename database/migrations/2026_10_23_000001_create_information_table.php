<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('information', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            // Keep the dump's signed INT primary keys and nullable legacy fields.
            $table->integer('id', true);
            $table->string('adresse')->nullable();
            $table->string('telephone1')->nullable();
            $table->string('telephone2')->nullable();
            $table->string('email')->nullable();
            $table->text('slogan')->nullable();
            $table->string('nom_logo')->nullable();
            $table->string('logo')->nullable();
        });
    }

    public function down(): void
    {
        // Explicit rollback removes this table and its data only.
        Schema::dropIfExists('information');
    }
};
