<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registro_pago', function (Blueprint $table) {
            $table->decimal('monto', 10, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('registro_pago', function (Blueprint $table) {
            $table->decimal('monto', 10, 0)->nullable()->change();
        });
    }
};
