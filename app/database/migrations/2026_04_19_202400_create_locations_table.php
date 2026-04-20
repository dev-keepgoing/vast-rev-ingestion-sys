<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('location_id', 50)->notNull();
            $table->string('location_name', 255)->notNull();
            $table->timestamps();

            $table->unique('location_id', 'uq_locations_location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
