<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 32)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('category', 100)->index();
            $table->string('feedback_type', 32)->default('complaint')->index();
            $table->string('complaint_category', 120)->nullable();
            $table->string('business_name', 150)->nullable();
            $table->string('disruption_type', 150)->nullable();
            $table->string('location');
            $table->text('description');
            $table->string('status', 32)->default('pending')->index();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
