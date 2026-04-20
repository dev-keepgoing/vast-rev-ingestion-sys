<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expected_totals', function (Blueprint $table) {
            $table->id();
            $table->string('location_id', 50)->notNull();
            $table->date('report_date')->notNull();
            $table->decimal('expected_net_revenue', 10, 2)->notNull();
            $table->timestamps();

            $table->unique(['location_id', 'report_date'], 'uq_expected_location_date');
            $table->index(['location_id', 'report_date'], 'idx_expected_location_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expected_totals');
    }
};
