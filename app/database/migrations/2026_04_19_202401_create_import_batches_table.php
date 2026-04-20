<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('source_file_hash', 64)->notNull();
            $table->enum('status', ['pending', 'processing', 'completed', 'partially_failed', 'failed'])->default('pending');
            $table->unsignedInteger('total_rows')->notNull();
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('error_count')->default(0);
            $table->timestamps();

            $table->index('source_file_hash', 'idx_source_file_hash');
            $table->index(['status', 'created_at'], 'idx_batch_status_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batches');
    }
};
