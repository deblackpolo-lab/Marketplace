<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_store_profile', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', true);
            // Ownership has one authoritative path: application.client_id.
            $table->integer('seller_application_id');
            $table->string('store_name', 150);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique('seller_application_id');
            $table->foreign('seller_application_id')->references('id')->on('seller_application')
                ->onUpdate('restrict')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        // Destructive recovery is separately authorized; never an automatic repair.
        Schema::dropIfExists('seller_store_profile');
    }
};
