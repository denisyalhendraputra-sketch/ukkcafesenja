<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pelanggan_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('kasir_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('nomor_meja');

            $table->string('metode_pembayaran', 20);
            $table->string('status', 20)->default('Baru');

            $table->decimal('subtotal', 15, 2);
            $table->decimal('biaya_layanan', 15, 2);
            $table->decimal('pajak', 15, 2);
            $table->decimal('total', 15, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};