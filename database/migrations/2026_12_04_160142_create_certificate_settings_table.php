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
        Schema::create('certificate_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('institution_name', 255)->default('Dinas Kesehatan Kota Banjarmasin');
            $table->string('institution_address', 500)->nullable();
            $table->string('number_prefix', 64)->default('SERTIFIKAT/MAGANG/DINKES-BJM');
            $table->string('signer_name', 255)->nullable();
            $table->string('signer_title', 255)->nullable();
            $table->string('signer_nip', 64)->nullable();
            $table->string('logo_path', 1024)->nullable();
            $table->string('signature_image_path', 1024)->nullable();
            $table->boolean('require_submitted_evaluation')->default(true);
            $table->boolean('show_final_score')->default(true);
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificate_settings');
    }
};
