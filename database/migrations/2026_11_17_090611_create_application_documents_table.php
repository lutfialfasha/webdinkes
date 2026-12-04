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
        Schema::create('application_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('intern_application_id')->constrained(table: 'intern_applications')->restrictOnDelete();
            $table->string('document_type', 64);
            $table->string('storage_path', 1024);
            $table->string('original_filename', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size_bytes');
            $table->dateTime('uploaded_at');
            $table->index(['intern_application_id', 'document_type'], 'application_documents_application_type_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_documents');
    }
};
