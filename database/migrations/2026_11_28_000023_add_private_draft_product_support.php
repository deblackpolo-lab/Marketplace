<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // NULL deliberately leaves every existing product outside the new editing lifecycle.
        Schema::table('seller_product', function (Blueprint $table): void {
            $table->unsignedInteger('draft_revision')->nullable();
        });
        Schema::create('draft_product_media', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->uuid('id')->primary();
            $table->integer('produit_id');
            $table->string('storage_key', 160)->unique();
            $table->string('mime', 32);
            $table->unsignedInteger('bytes');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->char('sha256', 64);
            // An explicit default avoids MariaDB's implicit first-TIMESTAMP ON UPDATE behavior.
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('deleted_at')->nullable();
            $table->index(['produit_id', 'deleted_at']);
            $table->foreign('produit_id')->references('produit_id')->on('seller_product')
                ->onUpdate('restrict')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        throw new LogicException('Forward-only draft migration: recovery requires a separately reviewed preservation plan.');
    }
};
