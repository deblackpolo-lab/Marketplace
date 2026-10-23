<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produit', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('designation_en')->nullable();
            $table->string('image_produit')->nullable();
            $table->string('nom_image_produit')->nullable();
            $table->integer('categorie_id')->nullable();
            $table->string('designation_fr')->nullable();
            // Existing forms accept descriptions longer than the dump's VARCHAR.
            $table->text('description_fr')->nullable();
            $table->text('description_en')->nullable();
            // Query Builder and existing display arithmetic accept DECIMAL values.
            // This changes storage precision, not the application's currency rules.
            $table->decimal('prix', 18, 2)->nullable();
            $table->string('etat_dispo', 100)->nullable();
            $table->string('etat_pub', 100)->nullable();
            $table->integer('fou_id')->nullable();
            // Keep this distinct: its ownership semantics still need reconciliation.
            $table->integer('client_id')->nullable();
            $table->string('dispo', 100)->nullable();
            $table->date('dateent')->nullable();
            $table->string('statent', 100)->nullable();

            $table->index('categorie_id');
            $table->index('fou_id');
            $table->index('client_id');
            $table->index(['etat_pub', 'dispo', 'id']);
            // Defer foreign keys until the full legacy schema and deletion rules
            // are reconciled; indexed references preserve existing behavior.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produit');
    }
};
