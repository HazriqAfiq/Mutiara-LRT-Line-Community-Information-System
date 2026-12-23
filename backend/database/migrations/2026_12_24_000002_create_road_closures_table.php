<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('road_closures', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('road_name');
            $table->string('location');
            // Closures without coordinates are listed but not shown on the map.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('description');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('alternative_route')->nullable();
            $table->text('pedestrian_access')->nullable();
            $table->enum('status', ['active', 'scheduled', 'completed'])->default('scheduled');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('road_closures');
    }
};
