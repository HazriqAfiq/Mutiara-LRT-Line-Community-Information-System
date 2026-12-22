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
            // Filled from the id straight after insert, see Feedback::booted().
            $table->string('reference_number', 20)->nullable()->unique();
            // Feedback is kept when its author's account is deleted.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('feedback_type', ['complaint', 'business']);
            $table->string('title', 150);
            $table->string('category', 50);
            $table->string('complaint_category', 100)->nullable();
            $table->string('business_name', 150)->nullable();
            $table->string('disruption_type', 100)->nullable();
            $table->string('location');
            $table->text('description');
            $table->string('attachment_path')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'resolved'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
