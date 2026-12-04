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
        Schema::create('internship_certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_id')->constrained('internships')->restrictOnDelete();
            $table->unsignedBigInteger('active_internship_id')->nullable()->unique('internship_certificates_active_internship_unique');
            $table->unsignedSmallInteger('certificate_year');
            $table->unsignedInteger('sequence_number');
            $table->string('certificate_number', 120)->unique('internship_certificates_number_unique');
            $table->string('status', 20)->default('issued');
            $table->string('student_name', 255);
            $table->string('institution_name', 255);
            $table->string('unit_name', 255);
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('final_score', 5, 2)->nullable();
            $table->boolean('show_final_score')->default(true);
            $table->string('signer_name', 255);
            $table->string('signer_title', 255);
            $table->string('signer_nip', 64)->nullable();
            $table->string('header_institution_name', 255);
            $table->string('header_institution_address', 500)->nullable();
            $table->string('storage_path', 1024);
            $table->string('file_hash_sha256', 64);
            $table->foreignId('issued_by_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('issued_at');
            $table->foreignId('revoked_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('revoked_at')->nullable();
            $table->text('revoke_reason')->nullable();
            $table->timestamps();

            $table->unique(['certificate_year', 'sequence_number'], 'internship_certificates_year_seq_unique');
            $table->index(['internship_id', 'status'], 'internship_certificates_internship_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internship_certificates');
    }
};
