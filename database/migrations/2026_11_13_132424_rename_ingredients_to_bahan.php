
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('ingredients', 'bahan');

        Schema::table('bahan', function (Blueprint $table) {
            $table->renameColumn('name', 'nama_bahan');
            $table->renameColumn('unit', 'satuan');
            $table->renameColumn('stock', 'stok');
            $table->renameColumn('minimum_stock', 'batas_minimum');
            $table->renameColumn('price_per_unit', 'harga_per_satuan');
            $table->renameColumn('price_updated_at', 'harga_diperbarui_pada');
        });
    }

    public function down(): void
    {
        Schema::table('bahan', function (Blueprint $table) {
            $table->renameColumn('nama_bahan', 'name');
            $table->renameColumn('satuan', 'unit');
            $table->renameColumn('stok', 'stock');
            $table->renameColumn('batas_minimum', 'minimum_stock');
            $table->renameColumn('harga_per_satuan', 'price_per_unit');
            $table->renameColumn('harga_diperbarui_pada', 'price_updated_at');
        });

        Schema::rename('bahan', 'ingredients');
    }
};
