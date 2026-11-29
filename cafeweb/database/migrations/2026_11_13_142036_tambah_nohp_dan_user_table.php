<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique();
            $table->enum('role', ['manager', 'cashier', 'customer'])
                ->default('customer');
            $table->boolean('must_change_password')->default(false);

            $table->dropUnique(['email']);
            $table->dropColumn([
                'email',
                'email_verified_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();

            $table->dropUnique(['phone']);
            $table->dropColumn([
                'phone',
                'role',
                'must_change_password',
            ]);
        });
    }
};