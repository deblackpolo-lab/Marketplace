<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_stock_movement', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            // Independent history identity; referenced business keys stay signed INTs.
            $table->bigIncrements('id');
            $table->integer('produit_id');
            $table->integer('actor_client_id');
            $table->unsignedInteger('quantity_before');
            $table->integer('delta');
            $table->unsignedInteger('quantity_after');
            $table->string('reason', 500);
            $table->char('idempotency_key', 36)->charset('ascii')->collation('ascii_bin');
            $table->timestamp('created_at');

            $table->unique(['produit_id', 'idempotency_key']);
            $table->index(['produit_id', 'id']);
            $table->index('actor_client_id');
            $table->foreign('produit_id')->references('produit_id')->on('seller_product')
                ->onUpdate('restrict')->onDelete('restrict');
            $table->foreign('actor_client_id')->references('id')->on('client')
                ->onUpdate('restrict')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        // Destructive history removal needs separate owner approval; never automatic repair.
        Schema::dropIfExists('product_stock_movement');
    }
};
