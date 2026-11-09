<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_product', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            // Existing business identities are signed INTs; no inferred legacy owner.
            $table->integer('produit_id')->primary();
            $table->integer('seller_store_profile_id');
            // Storage representation only: stock units/authority remain owner-gated.
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->timestamps();

            $table->index(['seller_store_profile_id', 'produit_id']);
            $table->foreign('produit_id')->references('id')->on('produit')
                ->onUpdate('restrict')->onDelete('restrict');
            $table->foreign('seller_store_profile_id')->references('id')->on('seller_store_profile')
                ->onUpdate('restrict')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        // Destructive execution needs separate authorization; movement must precede this table.
        Schema::dropIfExists('seller_product');
    }
};
