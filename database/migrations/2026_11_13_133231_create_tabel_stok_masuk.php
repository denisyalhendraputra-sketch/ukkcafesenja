<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_masuk', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bahan_id')
                ->constrained('ingredients')
                ->restrictOnDelete();

            $table->decimal('jumlah', 12, 3);
            $table->decimal('harga_per_satuan', 15, 2);
            $table->string('nama_pemasok')->nullable();
            $table->date('tanggal_masuk');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_masuk');
    }
};