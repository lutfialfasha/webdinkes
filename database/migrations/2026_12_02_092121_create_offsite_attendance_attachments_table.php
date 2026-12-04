<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offsite_attendance_attachments', function (Blueprint $table): void {
            $table->id();

            // Relasi ke kegiatan tugas luar.
            $table->unsignedBigInteger('offsite_attendance_id');

            $table->foreign(
                'offsite_attendance_id',
                'offsite_attachment_event_fk'
            )
                ->references('id')
                ->on('offsite_attendances')
                ->restrictOnDelete();

            // Metadata dokumentasi.
            $table->string('storage_path', 1024);
            $table->string('original_filename', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size_bytes');
            $table->dateTime('uploaded_at');

            $table->timestamps();

            $table->index(
                'offsite_attendance_id',
                'offsite_attachment_event_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offsite_attendance_attachments');
    }
};