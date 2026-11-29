
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->string('kode_menu')->nullable()->unique();
            $table->foreignId('kategori_menu_id')
                ->nullable()
                ->constrained('kategori_menu')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kategori_menu_id');
            $table->dropUnique(['kode_menu']);
            $table->dropColumn('kode_menu');
        });
    }
};
