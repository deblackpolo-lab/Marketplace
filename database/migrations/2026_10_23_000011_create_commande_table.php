<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commande', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('reference')->nullable();
            $table->integer('client_id')->nullable();
            $table->string('etat', 100)->nullable();
            $table->string('etat1', 100)->nullable();
            $table->date('datecmde')->nullable();
            $table->decimal('montant', 18, 2)->nullable();

            $table->index(['client_id', 'etat']);
            $table->index('etat1');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commande');
    }
};
