<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('report_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_version_id')->constrained(table: 'report_versions')->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained(table: 'users')->restrictOnDelete();
            $table->string('decision', 32);
            $table->text('note')->nullable();
            $table->dateTime('reviewed_at');
            $table->timestamps();
            $table->index(['report_version_id', 'reviewed_at'], 'report_reviews_version_reviewed_at_index');
            $table->index(['reviewer_id', 'reviewed_at'], 'report_reviews_reviewer_reviewed_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_reviews');
    }
};
