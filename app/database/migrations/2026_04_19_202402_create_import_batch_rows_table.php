<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batch_rows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('batch_id')->notNull();
            $table->unsignedInteger('row_number')->notNull();
            $table->json('raw_payload')->notNull();
            $table->string('row_hash', 64)->notNull();
            $table->enum('status', ['processed', 'failed'])->notNull();
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['batch_id', 'row_number'], 'uq_batch_row_number');
            $table->index('batch_id', 'idx_batch_rows_batch');

            $table->foreign('batch_id', 'fk_batch_rows_batch')
                ->references('id')
                ->on('import_batches')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batch_rows');
    }
};
