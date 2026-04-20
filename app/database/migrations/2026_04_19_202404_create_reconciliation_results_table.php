<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_results', function (Blueprint $table) {
            $table->id();
            $table->string('location_id', 50)->notNull();
            $table->date('report_date')->notNull();
            $table->decimal('expected_net_revenue', 10, 2)->notNull();
            $table->decimal('actual_net_revenue', 10, 2)->notNull();
            $table->decimal('variance', 10, 2)->notNull();
            $table->enum('status', ['matched', 'discrepancy'])->notNull();
            $table->timestamp('reconciled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_results');
    }
};
