<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('la cocina excluye categorías cuyo nombre contiene bebida, sin depender del ID', function () {
    DB::table('categoria')->insert([
        ['id' => 4, 'categoria' => 'Comida', 'deleted_at' => null],
        ['id' => 7, 'categoria' => 'Bebidas', 'deleted_at' => null],
    ]);
    DB::table('estados')->insert(['id' => 1, 'estado' => 'Recibido']);
    DB::table('mesas')->insert([
        'id_mesa' => 1,
        'numero_mesa' => 1,
        'fk_id_seccion' => null,
    ]);
    DB::table('productos')->insert([
        [
            'id' => 1,
            'nombre' => 'Hamburguesa',
            'precio' => 100,
            'fk_id_categoria' => 4,
            'deleted_at' => null,
        ],
        [
            'id' => 2,
            'nombre' => 'Gaseosa',
            'precio' => 50,
            'fk_id_categoria' => 7,
            'deleted_at' => null,
        ],
    ]);

    $pedidoConComida = DB::table('pedidos')->insertGetId([
        'fk_id_mesa' => 1,
        'fk_id_estado' => 1,
        'monto_total' => 150,
        'hora_pedido' => '12:00:00',
    ]);
    $pedidoSoloBebida = DB::table('pedidos')->insertGetId([
        'fk_id_mesa' => 1,
        'fk_id_estado' => 1,
        'monto_total' => 50,
        'hora_pedido' => '12:01:00',
    ]);

    DB::table('detalle_pedido')->insert([
        [
            'fk_id_pedido' => $pedidoConComida,
            'fk_id_producto' => 1,
            'cantidad' => 1,
            'subtotal' => 100,
        ],
        [
            'fk_id_pedido' => $pedidoConComida,
            'fk_id_producto' => 2,
            'cantidad' => 1,
            'subtotal' => 50,
        ],
        [
            'fk_id_pedido' => $pedidoSoloBebida,
            'fk_id_producto' => 2,
            'cantidad' => 1,
            'subtotal' => 50,
        ],
    ]);

    $this->getJson('/api/cocina/pedidos')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.detalles.0.nombre', 'Hamburguesa')
        ->assertJsonMissing(['nombre' => 'Gaseosa']);
});

test('al guardar pedidos determina si son solo bebidas por el nombre de categoría', function () {
    DB::table('categoria')->insert([
        ['id' => 4, 'categoria' => 'Comida', 'deleted_at' => null],
        ['id' => 7, 'categoria' => 'Bebidas', 'deleted_at' => null],
    ]);
    DB::table('estados')->insert([
        ['id' => 1, 'estado' => 'Recibido'],
        ['id' => 3, 'estado' => 'Listo'],
    ]);
    DB::table('mesas')->insert([
        'id_mesa' => 1,
        'numero_mesa' => 1,
        'fk_id_seccion' => null,
    ]);
    DB::table('productos')->insert([
        [
            'id' => 1,
            'nombre' => 'Hamburguesa',
            'precio' => 100,
            'fk_id_categoria' => 4,
            'deleted_at' => null,
        ],
        [
            'id' => 2,
            'nombre' => 'Gaseosa',
            'precio' => 50,
            'fk_id_categoria' => 7,
            'deleted_at' => null,
        ],
    ]);

    $this->postJson('/api/cocina/pedidos', [
        'mesa' => 'Mesa 1',
        'id_mesa' => 1,
        'items' => [
            ['producto' => 'Gaseosa', 'cantidad' => 1, 'precio' => 50],
        ],
    ])->assertCreated()
        ->assertJsonMissingPath('mensaje');

    expect(DB::table('pedidos')->orderByDesc('id_pedido')->value('fk_id_estado'))->toBe(3);

    $this->postJson('/api/cocina/pedidos', [
        'mesa' => 'Mesa 1',
        'id_mesa' => 1,
        'items' => [
            ['producto' => 'Hamburguesa', 'cantidad' => 1, 'precio' => 100],
        ],
    ])->assertCreated()
        ->assertJsonPath('mensaje', 'Pedido enviado a Cocina correctamente.');

    expect(DB::table('pedidos')->orderByDesc('id_pedido')->value('fk_id_estado'))->toBe(1);

    $this->postJson('/api/cocina/pedidos', [
        'mesa' => 'Mesa 1',
        'id_mesa' => 1,
        'items' => [
            ['producto' => 'Gaseosa', 'cantidad' => 1, 'precio' => 50],
            ['producto' => 'Hamburguesa', 'cantidad' => 1, 'precio' => 100],
        ],
    ])->assertCreated()
        ->assertJsonPath('mensaje', 'Pedido enviado a Cocina correctamente.');
});
