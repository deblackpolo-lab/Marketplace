<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Separate onboarding identity from the existing seller sales counters.
        Schema::create('seller_application', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', true);
            $table->integer('client_id');
            $table->string('status', 20)->default('pending');
            $table->integer('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->integer('suspended_by')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->text('suspension_reason')->nullable();
            $table->timestamps();

            // One current application per authenticated client; no legacy backfill.
            $table->unique('client_id');
            $table->index(['status', 'id']);
            $table->index('reviewed_by');
            $table->index('suspended_by');

            // Explicit signed INT references preserve the existing client/user keys.
            $table->foreign('client_id')->references('id')->on('client')
                ->onUpdate('restrict')->onDelete('restrict');
            $table->foreign('reviewed_by')->references('id')->on('user')
                ->onUpdate('restrict')->onDelete('restrict');
            $table->foreign('suspended_by')->references('id')->on('user')
                ->onUpdate('restrict')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        // Destructive recovery is separately authorized; never an automatic repair.
        // The dependent seller_store_profile migration must be removed first.
        Schema::dropIfExists('seller_application');
    }
};
