<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revenue_records', function (Blueprint $table) {
            $table->id();
            $table->string('location_id', 50)->notNull();
            $table->string('machine_id', 50)->notNull();
            $table->date('report_date')->notNull();
            $table->decimal('cash_in', 10, 2)->notNull();
            $table->decimal('voucher_in', 10, 2)->notNull();
            $table->decimal('voucher_out', 10, 2)->notNull();
            $table->decimal('net_revenue', 10, 2)->notNull();
            $table->string('import_hash', 64)->notNull();
            $table->unsignedBigInteger('import_batch_id')->nullable();
            $table->timestamps();

            $table->unique(['location_id', 'machine_id', 'report_date'], 'uq_machine_date');
            $table->index(['location_id', 'report_date'], 'idx_location_date');
            $table->index('import_batch_id', 'idx_revenue_batch');

            $table->foreign('location_id', 'fk_revenue_location')
                ->references('location_id')
                ->on('locations')
                ->restrictOnDelete();

            $table->foreign('import_batch_id', 'fk_revenue_batch')
                ->references('id')
                ->on('import_batches')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revenue_records');
    }
};
