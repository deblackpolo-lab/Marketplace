<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorie', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('libelle_fr')->nullable();
            $table->string('libelle_en')->nullable();
            $table->string('image_categorie')->nullable();

            // The storefront sorts categories in either supported language.
            $table->index('libelle_fr');
            $table->index('libelle_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorie');
    }
};
