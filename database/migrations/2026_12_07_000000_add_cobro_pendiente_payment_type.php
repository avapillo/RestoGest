<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('tipo_pago')->where('tipo_pago', 'Cobro Pendiente')->exists()) {
            DB::table('tipo_pago')->insert(['tipo_pago' => 'Cobro Pendiente']);
        }
    }

    public function down(): void
    {
        $tipoPago = DB::table('tipo_pago')
            ->where('tipo_pago', 'Cobro Pendiente')
            ->first();

        if (
            $tipoPago !== null
            && ! DB::table('registro_pago')->where('fk_tipo_pago', $tipoPago->id)->exists()
        ) {
            DB::table('tipo_pago')->where('id', $tipoPago->id)->delete();
        }
    }
};
