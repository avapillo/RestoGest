<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pendientes', 'fk_id_pedido')) {
            Schema::table('pendientes', function (Blueprint $table) {
                $table->integer('fk_id_pedido')->nullable();
            });
        }

        if (!Schema::hasColumn('pendientes', 'fk_id_mesa')) {
            Schema::table('pendientes', function (Blueprint $table) {
                $table->integer('fk_id_mesa')->nullable();
            });
        }

        if (!Schema::hasIndex('pendientes', ['fk_id_pedido'], 'unique')) {
            Schema::table('pendientes', function (Blueprint $table) {
                $table->unique('fk_id_pedido');
            });
        }

        if (!Schema::hasForeignKey('pendientes', ['fk_id_pedido'])) {
            Schema::table('pendientes', function (Blueprint $table) {
                $table->foreign('fk_id_pedido')
                    ->references('id_pedido')
                    ->on('pedidos')
                    ->restrictOnDelete();
            });
        }

        if (!Schema::hasForeignKey('pendientes', ['fk_id_mesa'])) {
            Schema::table('pendientes', function (Blueprint $table) {
                $table->foreign('fk_id_mesa')
                    ->references('id_mesa')
                    ->on('mesas')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasForeignKey('pendientes', ['fk_id_pedido'])) {
            Schema::table('pendientes', function (Blueprint $table) {
                $table->dropForeign(['fk_id_pedido']);
            });
        }

        if (Schema::hasForeignKey('pendientes', ['fk_id_mesa'])) {
            Schema::table('pendientes', function (Blueprint $table) {
                $table->dropForeign(['fk_id_mesa']);
            });
        }

        if (Schema::hasIndex('pendientes', ['fk_id_pedido'], 'unique')) {
            Schema::table('pendientes', function (Blueprint $table) {
                $table->dropUnique(['fk_id_pedido']);
            });
        }

        foreach (['fk_id_pedido', 'fk_id_mesa'] as $column) {
            if (Schema::hasColumn('pendientes', $column)) {
                Schema::table('pendientes', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
