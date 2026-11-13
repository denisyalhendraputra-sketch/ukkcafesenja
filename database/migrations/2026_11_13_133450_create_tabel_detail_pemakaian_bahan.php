<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pemakaian_bahan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('detail_pesanan_id')
                ->constrained('detail_pesanan')
                ->cascadeOnDelete();

            $table->foreignId('bahan_id')
                ->constrained('ingredients')
                ->restrictOnDelete();

            $table->decimal('jumlah_terpakai', 12, 3);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pemakaian_bahan');
    }
};