<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_appeal_attachments', function (Blueprint $table): void {
            $table->id();

            // Relasi dengan pengajuan sanggahan.
            $table->foreignId('attendance_appeal_id')
                ->constrained('attendance_appeals')
                ->restrictOnDelete();

            // Lokasi file pada penyimpanan privat.
            $table->string('storage_path', 1024);

            $table->string('original_filename', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size_bytes');

            $table->dateTime('uploaded_at');

            $table->timestamps();

            $table->index(
                'attendance_appeal_id',
                'attendance_appeal_attachments_appeal_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_appeal_attachments');
    }
};