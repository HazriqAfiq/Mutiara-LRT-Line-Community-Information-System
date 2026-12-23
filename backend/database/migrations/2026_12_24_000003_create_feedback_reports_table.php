<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The counts are saved as they were on the day the report was generated.
        Schema::create('feedback_reports', function (Blueprint $table) {
            $table->id();
            // Reports are kept when the admin's account is deleted.
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('notes');
            $table->unsignedInteger('total_feedback');
            $table->unsignedInteger('pending_feedback');
            $table->unsignedInteger('in_progress_feedback');
            $table->unsignedInteger('resolved_feedback');
            $table->unsignedInteger('business_feedback');
            $table->unsignedInteger('resident_complaints');
            $table->json('category_counts');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_reports');
    }
};
