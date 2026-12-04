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
        Schema::create('report_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_version_id')->constrained(table: 'report_versions')->restrictOnDelete();
            $table->string('storage_path', 1024);
            $table->string('original_filename', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size_bytes');
            $table->dateTime('uploaded_at');
            $table->timestamps();
            $table->index('report_version_id', 'report_attachments_report_version_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_attachments');
    }
};
