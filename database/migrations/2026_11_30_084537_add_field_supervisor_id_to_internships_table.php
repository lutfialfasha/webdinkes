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
        Schema::table('internships', function (Blueprint $table): void {
            $table->foreignId('field_supervisor_id')
                ->nullable()
                ->after('primary_supervisor_id')
                ->constrained(table: 'users')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('internships', function (Blueprint $table): void {
            $table->dropForeign(['field_supervisor_id']);
            $table->dropColumn('field_supervisor_id');
        });
    }
};
