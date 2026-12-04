
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_components', function (Blueprint $table): void {
            $table->id();

            $table->string('name', 120);
            $table->text('description')->nullable();

            // Bobot komponen dalam rentang 0 sampai 100.
            $table->decimal('weight', 5, 2);

            // Komponen yang dinonaktifkan tidak digunakan
            // untuk evaluasi baru.
            $table->boolean('is_active')->default(true);

            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(
                ['is_active', 'sort_order'],
                'evaluation_components_active_sort_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_components');
    }
};
