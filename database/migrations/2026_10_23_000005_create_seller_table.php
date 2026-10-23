<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Despite its name, seller stores sales counters, not vendor accounts.
        Schema::create('seller', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('produit_id')->nullable();
            $table->integer('qte_vendu')->nullable();
            $table->integer('commande_id')->nullable();

            $table->index('produit_id');
            $table->index('qte_vendu');
            $table->index('commande_id');
            // commande is outside this stage. Do not impose an unverified unique
            // product counter rule or add foreign keys to an incomplete schema.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller');
    }
};
