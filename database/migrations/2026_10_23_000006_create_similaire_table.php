<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('similaire', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('produit_id')->nullable();
            $table->string('img')->nullable();
            // Existing upload forms write Photo or Video; keep this extensible.
            $table->string('typefichier', 100)->nullable();
            $table->index('produit_id');
        });
    }

    public function down(): void
    {
        // Explicit rollback removes this table and its media references only.
        Schema::dropIfExists('similaire');
    }
};
