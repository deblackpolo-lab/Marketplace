<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ligne_commande', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('commande_id')->nullable();
            $table->integer('produit_id')->nullable();
            $table->integer('client_id')->nullable();
            $table->integer('qte')->nullable();
            $table->string('etat', 100)->nullable();
            $table->decimal('somligne', 18, 2)->nullable();
            // The new-cart insert currently omits this fulfillment state.
            $table->string('etat1', 100)->nullable();

            $table->index(['commande_id', 'client_id', 'produit_id']);
            $table->index(['client_id', 'etat']);
            $table->index('produit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ligne_commande');
    }
};
