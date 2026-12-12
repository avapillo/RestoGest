<?php

use App\Http\Middleware\AdminSession;
use App\Models\CajaEstado;
use App\Models\Pendiente;
use App\Models\Pedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('registra el consumo de una mesa como pendiente sin sumarlo al efectivo', function () {
    $tipoPagoPendienteId = DB::table('tipo_pago')
        ->where('tipo_pago', 'Cobro Pendiente')
        ->value('id');
    $seccionId = DB::table('seccion')->insertGetId(['seccion' => 'Salón'], 'id_seccion');
    $mesaId = DB::table('mesas')->insertGetId([
        'numero_mesa' => 4,
        'fk_id_seccion' => $seccionId,
    ], 'id_mesa');
    $categoriaId = DB::table('categoria')->insertGetId(['categoria' => 'Comida']);
    $productoId = DB::table('productos')->insertGetId([
        'nombre' => 'Hamburguesa',
        'precio' => 1000,
        'fk_id_categoria' => $categoriaId,
    ]);
    $estadoServidoId = DB::table('estados')->where('estado', 'Servido')->value('id');
    $pedidoIds = [];

    foreach ([1000, 500] as $subtotal) {
        $pedidoId = DB::table('pedidos')->insertGetId([
            'fk_id_mesa' => $mesaId,
            'fk_id_estado' => $estadoServidoId,
            'es_para_llevar' => false,
        ], 'id_pedido');
        $pedidoIds[] = $pedidoId;
        DB::table('detalle_pedido')->insert([
            'fk_id_pedido' => $pedidoId,
            'fk_id_producto' => $productoId,
            'cantidad' => 1,
            'subtotal' => $subtotal,
            'precio_unitario' => $subtotal,
        ]);
    }

    CajaEstado::create([
        'abierta' => true,
        'monto_actual' => 50,
    ]);

    $this->withoutMiddleware(AdminSession::class)
        ->post(route('pedido.pagar'), [
            'fk_id_mesa' => $mesaId,
            'fk_tipo_pago' => $tipoPagoPendienteId,
            'nombre' => 'Ana Pérez',
            'dni_ultimos_4' => '0042',
        ])
        ->assertRedirect()
        ->assertSessionHas('status', 'Consumo de la mesa registrado en Pendientes correctamente.');

    expect((float) Pendiente::query()->sum('monto'))->toBe(1500.0)
        ->and(Pendiente::query()->count())->toBe(1)
        ->and(Pedido::sinCobrar()->count())->toBe(0);

    foreach ($pedidoIds as $pedidoId) {
        $this->assertDatabaseHas('registro_pago', [
            'fk_id_pedido' => $pedidoId,
            'fk_tipo_pago' => $tipoPagoPendienteId,
        ]);
    }

    $pendiente = Pendiente::with('cliente')->sole();
    expect($pendiente->cliente->nombre)->toBe('Ana Pérez')
        ->and($pendiente->fk_id_mesa)->toBe($mesaId);

    $this->assertDatabaseHas('caja_estado', [
        'abierta' => true,
        'monto_actual' => '50.00',
    ]);

    $this->getJson('/api/caja/estado')
        ->assertOk()
        ->assertJsonPath('cobros_pendientes_hoy', 0);

    $this->get(route('pendientes.index'))
        ->assertOk()
        ->assertSee('Mesa 4')
        ->assertSee('$1.500,00')
        ->assertSee('Editar')
        ->assertSee('Eliminar')
        ->assertSee('data-url="'.route('pendientes.update', $pendiente->id).'"', false)
        ->assertSee('action="'.route('pendientes.destroy', $pendiente->id).'"', false);

    $this->put(route('pendientes.update', $pendiente->id), [
        'monto' => '1750.00',
    ])->assertRedirect(route('pendientes.index'));

    $this->assertDatabaseHas('pendientes', [
        'id' => $pendiente->id,
        'monto' => '1750.00',
    ]);

    $this->delete(route('pendientes.destroy', $pendiente->id))
        ->assertRedirect(route('pendientes.index'));

    $this->assertDatabaseMissing('pendientes', ['id' => $pendiente->id]);
    $this->assertDatabaseHas('registro_pago', [
        'fk_id_pedido' => $pedidoIds[0],
        'fk_tipo_pago' => $tipoPagoPendienteId,
    ]);
});
