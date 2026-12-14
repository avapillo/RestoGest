<?php

use App\Http\Middleware\AdminSession;
use App\Models\CajaEstado;
use App\Models\Cliente;
use App\Models\Pendiente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('crea cliente sin DNI y vincula el movimiento por ID', function () {
    $this->withoutMiddleware(AdminSession::class)
        ->post(route('pendientes.store'), [
            'nombre' => '  Ana Pérez  ',
            'monto' => 1250,
            'dni_ultimos_4' => '0042',
        ])
        ->assertRedirect(route('pendientes.index'));

    $cliente = Cliente::query()->sole();

    expect($cliente->nombre)->toBe('Ana Pérez')
        ->and($cliente->dni_ultimos_4)->toBeNull();

    $this->assertDatabaseHas('pendientes', [
        'cliente_id' => $cliente->id,
        'nombre' => 'Ana Pérez',
        'monto' => 1250,
    ]);
});

test('permite elegir el cliente existente o crear un homónimo con DNI', function () {
    $existente = Cliente::create([
        'nombre' => 'Juan Pérez',
        'dni_ultimos_4' => null,
    ]);
    Pendiente::create([
        'nombre' => $existente->nombre,
        'cliente_id' => $existente->id,
        'monto' => 100,
        'fecha_registro' => now()->subDay(),
    ]);

    $this->withoutMiddleware(AdminSession::class)
        ->getJson(route('pendientes.buscar', ['nombre' => 'Juan Pérez']))
        ->assertOk()
        ->assertJsonPath('coincidencias.0.id', $existente->id)
        ->assertJsonPath('coincidencias.0.ultimo_registro.monto', '100.00');

    $this->post(route('pendientes.store'), [
        'nombre' => 'Juan Pérez',
        'cliente_id' => $existente->id,
        'monto' => 250,
    ])->assertRedirect(route('pendientes.index'));

    $this->post(route('pendientes.store'), [
        'nombre' => 'Juan Pérez',
        'dni_ultimos_4' => '0042',
        'monto' => 300,
    ])->assertRedirect(route('pendientes.index'));

    expect(Cliente::where('nombre', 'Juan Pérez')->count())->toBe(2);
    $this->assertDatabaseHas('clientes', [
        'nombre' => 'Juan Pérez',
        'dni_ultimos_4' => '0042',
    ]);
    $this->assertDatabaseHas('pendientes', [
        'cliente_id' => $existente->id,
        'monto' => 250,
    ]);
});

test('busca por nombre parcial o DNI exacto y ordena por fecha de movimiento', function () {
    $anterior = Cliente::create([
        'nombre' => 'María López',
        'dni_ultimos_4' => '0012',
    ]);
    $reciente = Cliente::create([
        'nombre' => 'María López',
        'dni_ultimos_4' => '9999',
    ]);

    Pendiente::create([
        'nombre' => $anterior->nombre,
        'cliente_id' => $anterior->id,
        'monto' => 100,
        'fecha_registro' => now()->subDay(),
    ]);
    Pendiente::create([
        'nombre' => $reciente->nombre,
        'cliente_id' => $reciente->id,
        'monto' => 200,
        'fecha_registro' => now(),
    ]);
    $registroAnteriorId = Pendiente::where('cliente_id', $anterior->id)->value('id');
    $registroRecienteId = Pendiente::where('cliente_id', $reciente->id)->value('id');

    $this->withoutMiddleware(AdminSession::class)
        ->getJson(route('pendientes.buscar', ['q' => '0012']))
        ->assertOk()
        ->assertJsonCount(1, 'resultados')
        ->assertJsonPath('resultados.0.dni_ultimos_4', '0012')
        ->assertJsonPath('resultados.0.cobrar_url', route('pendientes.cobrar', $registroAnteriorId))
        ->assertJsonPath('resultados.0.edit_url', route('pendientes.update', $registroAnteriorId))
        ->assertJsonPath('resultados.0.delete_url', route('pendientes.destroy', $registroAnteriorId));

    $this->getJson(route('pendientes.buscar', ['q' => 'María']))
        ->assertOk()
        ->assertJsonCount(2, 'resultados')
        ->assertJsonPath('resultados.0.monto', '200.00')
        ->assertJsonPath(
            'resultados.0.cobrar_url',
            route('pendientes.cobrar', $registroRecienteId)
        )
        ->assertJsonPath('resultados.1.monto', '100.00');
});

// Comprueba que el nombre se propaga al cliente y sus movimientos, mientras el monto solo cambia en el seleccionado.
test('modifica el nombre del cliente y el monto adeudado', function () {
    $cliente = Cliente::create([
        'nombre' => 'Ana Pérez',
        'dni_ultimos_4' => '0042',
    ]);
    $pendiente = Pendiente::create([
        'nombre' => $cliente->nombre,
        'cliente_id' => $cliente->id,
        'monto' => 1000,
        'fecha_registro' => now(),
    ]);
    $otroPendiente = Pendiente::create([
        'nombre' => $cliente->nombre,
        'cliente_id' => $cliente->id,
        'monto' => 500,
        'fecha_registro' => now()->subDay(),
    ]);

    $this->withoutMiddleware(AdminSession::class)
        ->put(route('pendientes.update', $pendiente->id), [
            'nombre' => 'Ana Gómez',
            'monto' => '1250.50',
        ])
        ->assertRedirect(route('pendientes.index'));

    $this->assertDatabaseHas('clientes', [
        'id' => $cliente->id,
        'nombre' => 'Ana Gómez',
    ]);
    $this->assertDatabaseHas('pendientes', [
        'id' => $pendiente->id,
        'nombre' => 'Ana Gómez',
        'monto' => '1250.50',
    ]);
    $this->assertDatabaseHas('pendientes', [
        'id' => $otroPendiente->id,
        'nombre' => 'Ana Gómez',
        'monto' => '500.00',
    ]);
});

test('cobra parcialmente un pendiente y lo mantiene fuera del historial de ventas', function () {
    $cliente = Cliente::create([
        'nombre' => 'Ana Pérez',
        'dni_ultimos_4' => '0042',
    ]);
    $pendiente = Pendiente::create([
        'nombre' => $cliente->nombre,
        'cliente_id' => $cliente->id,
        'monto' => 1000,
        'fecha_registro' => now(),
    ]);
    CajaEstado::create([
        'abierta' => true,
        'monto_actual' => 50,
    ]);
    $tipoPagoId = DB::table('tipo_pago')
        ->where('tipo_pago', 'Cobro Pendiente')
        ->value('id');

    $this->withoutMiddleware(AdminSession::class)
        ->get(route('pendientes.index'))
        ->assertOk()
        ->assertSee('Cobrar pendiente')
        ->assertSee('Cobro Pendiente')
        ->assertSee('Ver registros de pendientes')
        ->assertSee('Ver historial de cobros');

    $this->post(route('pendientes.cobrar', $pendiente->id), [
        'monto' => '250.50',
    ])->assertRedirect(route('pendientes.index'));

    $this->assertDatabaseHas('pendientes', [
        'id' => $pendiente->id,
        'monto' => '749.50',
    ]);
    $this->assertDatabaseHas('registro_pago', [
        'monto' => '250.50',
        'fk_tipo_pago' => $tipoPagoId,
        'cliente_nombre' => 'Ana Pérez',
    ]);
    $this->assertDatabaseHas('caja_estado', [
        'abierta' => true,
        'monto_actual' => '50.00',
    ]);

    $tipoEfectivoId = DB::table('tipo_pago')->insertGetId(['tipo_pago' => 'Efectivo']);
    DB::table('registro_pago')->insert([
        [
            'monto' => 80,
            'fk_tipo_pago' => $tipoPagoId,
            'fecha_pago' => now()->subDay()->toDateString(),
        ],
        [
            'monto' => 40,
            'fk_tipo_pago' => $tipoEfectivoId,
            'fecha_pago' => today()->toDateString(),
        ],
    ]);

    $this->getJson('/api/caja/estado')
        ->assertOk()
        ->assertJsonPath('monto_actual', 50)
        ->assertJsonPath('cobros_pendientes_hoy', 250.5);

    $this->getJson('/api/ventas')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.monto', 40)
        ->assertJsonPath('data.0.metodo_pago', 'Efectivo');

    $this->get(route('pendientes.historial-cobros'))
        ->assertOk()
        ->assertSee('Historial de cobros a cuentas pendientes')
        ->assertSee('Ana Pérez')
        ->assertSee('$250,50')
        ->assertSee('Ver registros de pendientes');

    $cobroId = DB::table('registro_pago')
        ->where('fk_tipo_pago', $tipoPagoId)
        ->where('monto', 250.50)
        ->value('id_registro');
    $this->getJson('/api/ventas/'.$cobroId.'/detalle')->assertNotFound();

    CajaEstado::query()->firstOrFail()->update([
        'abierta' => false,
        'id_registro_inicio' => null,
    ]);
    $this->getJson('/api/caja/estado')
        ->assertOk()
        ->assertJsonPath('cobros_pendientes_hoy', 0);
});

test('no permite cobrar más que el saldo pendiente', function () {
    $cliente = Cliente::create(['nombre' => 'Ana Pérez']);
    $pendiente = Pendiente::create([
        'nombre' => $cliente->nombre,
        'cliente_id' => $cliente->id,
        'monto' => 100,
        'fecha_registro' => now(),
    ]);
    CajaEstado::create([
        'abierta' => true,
        'monto_actual' => 50,
    ]);

    $this->withoutMiddleware(AdminSession::class)
        ->from(route('pendientes.index'))
        ->post(route('pendientes.cobrar', $pendiente->id), [
            'monto' => '100.01',
        ])
        ->assertSessionHasErrors('monto');

    $this->assertDatabaseHas('pendientes', [
        'id' => $pendiente->id,
        'monto' => '100.00',
    ]);
    $this->assertDatabaseCount('registro_pago', 0);
    $this->assertDatabaseHas('caja_estado', [
        'abierta' => true,
        'monto_actual' => '50.00',
    ]);
});
