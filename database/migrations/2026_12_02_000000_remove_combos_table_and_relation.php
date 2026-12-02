<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('detalle_pedido') && Schema::hasColumn('detalle_pedido', 'fk_id_combo')) {
            $hasForeignKey = collect(Schema::getForeignKeys('detalle_pedido'))
                ->contains(fn (array $foreignKey) => $foreignKey['name'] === 'fk_detalle_combo');

            if ($hasForeignKey) {
                Schema::table('detalle_pedido', function (Blueprint $table) {
                    $table->dropForeign('fk_detalle_combo');
                });
            }

            Schema::table('detalle_pedido', function (Blueprint $table) {
                $table->dropColumn('fk_id_combo');
            });
        }

        Schema::dropIfExists('combos');
    }

    public function down(): void
    {
        if (!Schema::hasTable('combos')) {
            Schema::create('combos', function (Blueprint $table) {
                $table->integer('id')->autoIncrement()->primary();
                $table->string('combo', 50)->nullable();
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('detalle_pedido') && !Schema::hasColumn('detalle_pedido', 'fk_id_combo')) {
            Schema::table('detalle_pedido', function (Blueprint $table) {
                $table->integer('fk_id_combo')->nullable();
                $table->foreign('fk_id_combo', 'fk_detalle_combo')
                    ->references('id')
                    ->on('combos');
            });
        }
    }
};
