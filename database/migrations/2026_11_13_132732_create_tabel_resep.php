
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resep', function (Blueprint $table) {
            $table->id();

            $table->foreignId('menu_id')
                ->constrained('menu')
                ->restrictOnDelete();

            $table->foreignId('bahan_id')
                ->constrained('ingredients')
                ->restrictOnDelete();

            $table->decimal('takaran', 12, 3);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resep');
    }
};
