<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('commande_id')->nullable();
            $table->integer('client_id')->nullable();
            $table->decimal('montant', 18, 2)->nullable();
            $table->date('datecmde')->nullable();
            $table->string('stripe_id')->nullable();
            $table->string('email')->nullable();
            $table->string('status', 50)->nullable();
            $table->string('nom')->nullable();
            $table->date('datepaie')->nullable();
            $table->time('heurepaie')->nullable();
            $table->string('payment')->nullable();
            // The current PayPal flow stores a payer ID, not a unique event ID.
            $table->string('paypal_id')->nullable();
            $table->text('fichier_preuve')->nullable();
            $table->string('zelle_id')->nullable();
            $table->string('tel', 100)->nullable();
            $table->string('tx_reference')->nullable();
            $table->text('message')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('commande_id');
            $table->index(['client_id', 'status', 'id']);
            $table->index('status');
            // Compatibility lookup only; this does not provide replay safety.
            $table->index('tx_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction');
    }
};
