<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_id', 32)->unique();
            $table->string('title');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('generated_by_name', 120);
            $table->unsignedInteger('total_feedback')->default(0);
            $table->unsignedInteger('resolved_feedback')->default(0);
            $table->unsignedInteger('pending_feedback')->default(0);
            $table->unsignedInteger('in_progress_feedback')->default(0);
            $table->unsignedInteger('business_feedback_count')->default(0);
            $table->unsignedInteger('resident_complaint_count')->default(0);
            $table->unsignedTinyInteger('resolution_rate')->default(0);
            $table->json('snapshot_data');
            $table->text('notes')->nullable();
            $table->timestamp('generated_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_reports');
    }
};
