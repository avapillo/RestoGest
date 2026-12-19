<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('registro_gasto');
    Schema::dropIfExists('admin_activity_logs');
    Schema::dropIfExists('historial_caja');
    Schema::dropIfExists('caja_estado');
    Schema::dropIfExists('mesas');
    Schema::dropIfExists('seccion');
    Schema::dropIfExists('estados');
    Schema::dropIfExists('productos');
    Schema::dropIfExists('categoria');
    Schema::dropIfExists('usuario_roles');
    Schema::dropIfExists('usuarios');
    Schema::dropIfExists('rol_usuario');

    Schema::create('usuarios', function (Blueprint $table) {
        $table->id();
        $table->string('nombre');
        $table->string('gmail')->unique();
        $table->string('contrasenia');
        $table->integer('id_rol_usuario')->nullable();
        $table->softDeletes();
    });

    Schema::create('rol_usuario', function (Blueprint $table) {
        $table->integer('id_rol')->primary();
        $table->string('rol_nombre');
        $table->softDeletes();
    });

    Schema::create('usuario_roles', function (Blueprint $table) {
        $table->integer('fk_id_usuario');
        $table->integer('fk_id_rol');
        $table->primary(['fk_id_usuario', 'fk_id_rol']);
    });

    Schema::create('caja_estado', function (Blueprint $table) {
        $table->id();
        $table->boolean('abierta')->default(false);
        $table->decimal('monto_actual', 12, 2)->default(0);
        $table->decimal('monto_inicial', 12, 2)->default(0);
        $table->dateTime('momento_apertura')->nullable();
        $table->integer('id_usuario')->nullable();
        $table->integer('id_registro_inicio')->nullable();
        $table->integer('id_pedido_inicio')->nullable();
        $table->timestamps();
    });

    Schema::create('historial_caja', function (Blueprint $table) {
        $table->increments('id_historial');
        $table->decimal('monto_total', 10, 2)->nullable();
        $table->decimal('monto_inicial', 12, 2)->default(0);
        $table->decimal('monto_cierre', 12, 2)->default(0);
        $table->dateTime('momento_cierre')->nullable();
        $table->integer('id_usuario')->nullable();
    });

    Schema::create('registro_gasto', function (Blueprint $table) {
        $table->increments('id_gasto');
        $table->string('producto')->nullable();
        $table->decimal('monto', 10, 2)->nullable();
        $table->integer('fk_id_historial')->nullable();
        $table->foreign('fk_id_historial', 'fk_registro_gasto_historial')
            ->references('id_historial')
            ->on('historial_caja');
    });

    Schema::create('tipo_pago', function (Blueprint $table) {
        $table->increments('id');
        $table->string('tipo_pago');
    });

    Schema::create('estados', function (Blueprint $table) {
        $table->increments('id');
        $table->string('estado');
    });

    Schema::create('pedidos', function (Blueprint $table) {
        $table->increments('id_pedido');
        $table->decimal('monto_total', 10, 2)->nullable();
        $table->integer('fk_id_mesa')->nullable();
        $table->boolean('es_para_llevar')->nullable();
        $table->integer('fk_id_estado')->nullable();
        $table->integer('fk_id_usuario')->nullable();
        $table->string('nombre_creador')->nullable();
        $table->string('rol_creador')->nullable();
    });

    Schema::create('detalle_pedido', function (Blueprint $table) {
        $table->increments('id_detalle');
        $table->integer('fk_id_pedido');
        $table->decimal('subtotal', 10, 2)->nullable();
        $table->integer('fk_id_producto')->nullable();
        $table->integer('cantidad')->nullable();
        $table->decimal('precio_unitario', 10, 2)->nullable();
        $table->string('descripcion')->nullable();
    });

    Schema::create('registro_pago', function (Blueprint $table) {
        $table->increments('id_registro');
        $table->decimal('monto', 10, 2)->nullable();
        $table->integer('fk_tipo_pago')->nullable();
        $table->date('fecha_pago')->nullable();
        $table->integer('fk_id_historial')->nullable();
        $table->integer('fk_id_pedido')->nullable();
    });

    Schema::create('admin_activity_logs', function (Blueprint $table) {
        $table->increments('id_registro');
        $table->integer('id_usuario');
        $table->string('nombre_usuario')->nullable();
        $table->string('rol_usuario');
        $table->string('accion');
        $table->dateTime('momento');
    });

    Schema::create('categoria', function (Blueprint $table) {
        $table->id();
        $table->string('categoria');
        $table->softDeletes();
    });

    Schema::create('productos', function (Blueprint $table) {
        $table->id();
        $table->string('nombre');
        $table->integer('precio');
        $table->string('imagen')->nullable();
        $table->unsignedBigInteger('fk_id_categoria');
        $table->softDeletes();
        $table->foreign('fk_id_categoria')->references('id')->on('categoria');
    });

    Schema::create('seccion', function (Blueprint $table) {
        $table->increments('id_seccion');
        $table->string('seccion')->nullable();
    });

    Schema::create('mesas', function (Blueprint $table) {
        $table->increments('id_mesa');
        $table->unsignedInteger('fk_id_seccion');
        $table->unsignedInteger('numero_mesa')->nullable();
    });

    DB::table('rol_usuario')->insert(['id_rol' => 1, 'rol_nombre' => 'Administrador']);
    $adminId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Admin de prueba',
        'gmail' => 'admin-pruebas@gmail.com',
        'contrasenia' => Hash::make('clave-segura'),
        'id_rol_usuario' => 1,
    ]);
    $this->withSession(['usuario_id' => $adminId, 'usuario_nom' => 'Admin de prueba']);
});

test('la página de login se carga correctamente', function () {
    $this->get('/')->assertOk()->assertViewIs('interfaz_login');
});

test('un usuario válido puede iniciar sesión con Gmail y contraseña', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Milton',
        'gmail' => 'milton@gmail.com',
        'contrasenia' => Hash::make('2580-segura'),
        'id_rol_usuario' => 1,
    ]);

    $response = $this->post('/login', [
        'gmail' => 'milton@gmail.com',
        'contrasenia' => '2580-segura',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertTrue(session()->has('usuario_id'));
    $this->assertTrue(session()->has('usuario_nom'));
    $this->assertSame('Milton', session('usuario_nom'));
});

test('un usuario antiguo puede iniciar sesión y actualizar su contraseña a hash', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Milton',
        'gmail' => 'milton@gmail.com',
        'contrasenia' => '2580',
        'id_rol_usuario' => 1,
    ]);

    $this->post('/login', [
        'gmail' => 'milton@gmail.com',
        'contrasenia' => '2580',
    ])->assertRedirect(route('home'));

    $this->assertSame('Milton', session('usuario_nom'));
    $this->assertTrue(Hash::check(
        '2580',
        DB::table('usuarios')->where('gmail', 'milton@gmail.com')->value('contrasenia')
    ));
});

test('las credenciales inválidas no permiten iniciar sesión', function () {
    $response = $this->from('/')->post('/login', [
        'gmail' => 'milton@gmail.com',
        'contrasenia' => 'incorrecta',
    ]);

    $response->assertRedirect();
    $this->assertSame('Usuario o contraseña incorrectos.', session('error'));
});

test('se puede registrar un usuario con Gmail único y contraseña segura', function () {
    $this->post('/Usuarios/guardar', [
        'nombre' => 'Milton',
        'gmail' => 'Milton@Gmail.com',
        'contrasenia' => 'clave-segura',
        'contrasenia_confirmation' => 'clave-segura',
        'roles' => [1],
    ])->assertRedirect(route('usuario.index'));

    $this->assertDatabaseHas('usuarios', [
        'nombre' => 'Milton',
        'gmail' => 'milton@gmail.com',
    ]);
    $this->assertTrue(Hash::check('clave-segura', DB::table('usuarios')->value('contrasenia')));
});

test('registrar un Gmail eliminado restaura y actualiza el mismo usuario', function () {
    DB::table('rol_usuario')->insert([
        'id_rol' => 2,
        'rol_nombre' => 'Cajero',
    ]);

    $usuarioId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Nombre anterior',
        'gmail' => 'restaurar@gmail.com',
        'contrasenia' => Hash::make('clave-anterior'),
        'deleted_at' => now(),
    ]);
    DB::table('usuario_roles')->insert([
        'fk_id_usuario' => $usuarioId,
        'fk_id_rol' => 1,
    ]);

    $this->post('/Usuarios/guardar', [
        'nombre' => 'Nombre actualizado',
        'gmail' => 'restaurar@gmail.com',
        'contrasenia' => 'clave-nueva',
        'contrasenia_confirmation' => 'clave-nueva',
        'roles' => [2],
    ])
        ->assertRedirect(route('usuario.index'))
        ->assertSessionHas('status', '¡Usuario restaurado y actualizado con éxito!');

    $this->assertSame(1, DB::table('usuarios')->where('gmail', 'restaurar@gmail.com')->count());
    $this->assertDatabaseHas('usuarios', [
        'id' => $usuarioId,
        'nombre' => 'Nombre actualizado',
        'deleted_at' => null,
    ]);
    $this->assertTrue(Hash::check(
        'clave-nueva',
        DB::table('usuarios')->where('id', $usuarioId)->value('contrasenia')
    ));
    $this->assertDatabaseHas('usuario_roles', [
        'fk_id_usuario' => $usuarioId,
        'fk_id_rol' => 2,
    ]);
    $this->assertDatabaseMissing('usuario_roles', [
        'fk_id_usuario' => $usuarioId,
        'fk_id_rol' => 1,
    ]);
});

test('no se puede eliminar el único administrador registrado', function () {
    $adminId = DB::table('usuarios')
        ->where('gmail', 'admin-pruebas@gmail.com')
        ->value('id');

    $this->delete("/Usuarios/{$adminId}/eliminar")
        ->assertRedirect(route('usuario.index'))
        ->assertSessionHas('error', 'No se puede eliminar el único administrador registrado.');

    $this->assertDatabaseHas('usuarios', [
        'id' => $adminId,
        'deleted_at' => null,
    ]);
});

test('se puede eliminar un administrador cuando existe otro registrado', function () {
    $adminId = DB::table('usuarios')
        ->where('gmail', 'admin-pruebas@gmail.com')
        ->value('id');

    $secondAdminId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Segundo administrador',
        'gmail' => 'segundo-admin@gmail.com',
        'contrasenia' => Hash::make('clave-segura'),
        'id_rol_usuario' => 1,
    ]);

    $this->delete("/Usuarios/{$adminId}/eliminar")
        ->assertRedirect(route('usuario.index'))
        ->assertSessionHas('status', '¡Usuario eliminado con éxito!');

    $this->assertNotNull(DB::table('usuarios')->where('id', $adminId)->value('deleted_at'));
    $this->assertNull(DB::table('usuarios')->where('id', $secondAdminId)->value('deleted_at'));
});

test('no se puede registrar un Gmail repetido ni contraseñas distintas', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Milton',
        'gmail' => 'milton@gmail.com',
        'contrasenia' => Hash::make('clave-segura'),
    ]);

    $this->from('/Usuarios')->post('/Usuarios/guardar', [
        'nombre' => 'Otro usuario',
        'gmail' => 'MILTON@GMAIL.COM',
        'contrasenia' => 'clave-segura',
        'contrasenia_confirmation' => 'clave-segura',
        'roles' => [1],
    ])->assertSessionHasErrors('gmail');

    $this->from('/Usuarios')->post('/Usuarios/guardar', [
        'nombre' => 'Otro usuario',
        'gmail' => 'otro@gmail.com',
        'contrasenia' => 'clave-segura',
        'contrasenia_confirmation' => 'otra-clave',
        'roles' => [1],
    ])->assertSessionHasErrors('contrasenia');
});

test('la contraseña se puede cambiar desde el formulario de edición', function () {
    $passwordId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Milton',
        'gmail' => 'milton@gmail.com',
        'contrasenia' => Hash::make('clave-anterior'),
    ]);

    $this->post('/Usuarios/modificar', [
        'id' => $passwordId,
        'nombre' => 'Milton',
        'gmail' => 'milton@gmail.com',
        'contrasenia' => 'clave-nueva',
    ])->assertRedirect(route('usuario.index'));

    $this->assertTrue(Hash::check('clave-nueva', DB::table('usuarios')->where('id', $passwordId)->value('contrasenia')));
});

test('la vista de productos muestra categorías y productos registrados', function () {
    $categoriaId = DB::table('categoria')->insertGetId([
        'categoria' => 'Bebidas',
    ]);

    DB::table('productos')->insert([
        'nombre' => 'Café',
        'precio' => 2500,
        'imagen' => null,
        'fk_id_categoria' => $categoriaId,
    ]);

    $this->get('/Producto')
        ->assertOk()
        ->assertViewHas('categorias')
        ->assertViewHas('productos');
});

test('se puede registrar un producto desde la interfaz', function () {
    $categoriaId = DB::table('categoria')->insertGetId([
        'categoria' => 'Platos',
    ]);

    $this->post('/Producto/guardar', [
        'nombre' => 'Milanesa',
        'precio' => 18000,
        'fk_id_categoria' => $categoriaId,
    ])->assertRedirect(route('producto.index'));

    $this->assertDatabaseHas('productos', [
        'nombre' => 'Milanesa',
        'precio' => 18000,
        'fk_id_categoria' => $categoriaId,
    ]);
});

test('los nombres de productos aceptan números al registrar y modificar', function () {
    $categoriaId = DB::table('categoria')->insertGetId([
        'categoria' => 'Platos',
    ]);

    $this->post('/Producto/guardar', [
        'nombre' => 'Combo 2',
        'precio' => 18000,
        'fk_id_categoria' => $categoriaId,
    ])->assertRedirect(route('producto.index'));

    $productoId = DB::table('productos')->where('nombre', 'Combo 2')->value('id');

    $this->post('/Producto/modificar', [
        'id' => $productoId,
        'nombre' => 'Combo 3',
        'precio' => 20000,
        'fk_id_categoria' => $categoriaId,
    ])->assertRedirect(route('producto.index'));

    $this->assertDatabaseHas('productos', [
        'id' => $productoId,
        'nombre' => 'Combo 3',
    ]);
});

test('el cierre guarda el total y muestra quien cerró solo a administradores', function () {
    $adminId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Admin',
        'gmail' => 'admin@gmail.com',
        'contrasenia' => Hash::make('clave-segura'),
        'id_rol_usuario' => 1,
    ]);
    $cajeroId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cajero',
        'gmail' => 'cajero@gmail.com',
        'contrasenia' => Hash::make('clave-segura'),
    ]);
    DB::table('caja_estado')->insert([
        'abierta' => true,
        'monto_actual' => 7250.50,
        'id_usuario' => $adminId,
    ]);

    $this->withSession(['usuario_id' => $adminId])
        ->getJson('/api/caja/estado')
        ->assertOk()
        ->assertJsonPath('abierta', true)
        ->assertJsonPath('monto_actual', 7250.5);

    $this->postJson('/api/caja/cerrar')
        ->assertCreated()
        ->assertJsonPath('abierta', false);

    $this->assertDatabaseHas('historial_caja', [
        'monto_total' => 7250.50,
        'monto_cierre' => 7250.50,
        'id_usuario' => $adminId,
    ]);

    $this->getJson('/api/historial-caja')
        ->assertOk()
        ->assertJsonPath('0.usuario.nombre', 'Admin');

    $this->assertDatabaseHas('admin_activity_logs', [
        'id_usuario' => $adminId,
        'nombre_usuario' => 'Admin',
        'rol_usuario' => 'Administrador',
        'accion' => 'cierre_caja',
    ]);

    $this->withSession(['usuario_id' => $cajeroId])
        ->getJson('/api/historial-caja')
        ->assertForbidden();
});

test('el cierre guarda los gastos asociados al historial creado', function () {
    $adminId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Admin',
        'gmail' => 'admin-gastos@gmail.com',
        'contrasenia' => Hash::make('clave-segura'),
        'id_rol_usuario' => 1,
    ]);
    DB::table('caja_estado')->insert([
        'abierta' => true,
        'monto_actual' => 5000,
        'monto_inicial' => 2500.75,
        'id_usuario' => $adminId,
    ]);

    $this->withSession(['usuario_id' => $adminId])
        ->postJson('/api/caja/cerrar', [
            'gastos' => [
                ['producto' => 'Aceite', 'monto' => 1200],
                ['producto' => 'Verduras', 'monto' => 800.50],
            ],
        ])
        ->assertCreated();

    $historialId = DB::table('historial_caja')->value('id_historial');

    $this->assertDatabaseCount('registro_gasto', 2);
    $this->assertDatabaseHas('historial_caja', [
        'monto_total' => 5000,
        'monto_inicial' => 2500.75,
        'monto_cierre' => 5500.25,
    ]);
    $this->assertDatabaseHas('registro_gasto', [
        'producto' => 'Aceite',
        'monto' => 1200,
        'fk_id_historial' => $historialId,
    ]);
    $this->assertDatabaseHas('registro_gasto', [
        'producto' => 'Verduras',
        'monto' => 800.50,
        'fk_id_historial' => $historialId,
    ]);
});

test('el cierre incluye cobros de pendientes en el ingreso diario y descuenta gastos', function () {
    $tipoCobroPendienteId = DB::table('tipo_pago')->insertGetId([
        'tipo_pago' => 'Cobro Pendiente',
    ]);
    $ultimoPagoAnterior = DB::table('registro_pago')->insertGetId([
        'monto' => 900,
        'fk_tipo_pago' => $tipoCobroPendienteId,
        'fecha_pago' => now()->toDateString(),
    ]);

    DB::table('caja_estado')->insert([
        'abierta' => true,
        'monto_actual' => 1000,
        'monto_inicial' => 500,
        'id_registro_inicio' => $ultimoPagoAnterior,
    ]);
    DB::table('registro_pago')->insert([
        'monto' => 300.50,
        'fk_tipo_pago' => $tipoCobroPendienteId,
        'fecha_pago' => now()->toDateString(),
    ]);

    $this->postJson('/api/caja/cerrar', [
        'gastos' => [
            ['producto' => 'Insumos', 'monto' => 100.25],
        ],
    ])->assertCreated();

    $this->assertDatabaseHas('historial_caja', [
        'monto_total' => 1300.50,
        'monto_inicial' => 500,
        'monto_cierre' => 1700.25,
    ]);
});

test('el nombre de un gasto solo acepta letras y espacios', function () {
    $adminId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Admin',
        'gmail' => 'admin-gastos-validacion@gmail.com',
        'contrasenia' => Hash::make('clave-segura'),
        'id_rol_usuario' => 1,
    ]);
    DB::table('caja_estado')->insert([
        'abierta' => true,
        'monto_actual' => 500,
        'monto_inicial' => 100,
        'id_usuario' => $adminId,
    ]);

    $this->withSession(['usuario_id' => $adminId])
        ->postJson('/api/caja/cerrar', [
            'gastos' => [
                ['producto' => 'Aceite 123', 'monto' => 100],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('gastos.0.producto');

    $this->assertDatabaseCount('historial_caja', 0);
    $this->assertDatabaseCount('registro_gasto', 0);
});

test('no se puede cerrar la caja si hay pedidos sin cobrar', function () {
    $estadoListoId = DB::table('estados')->insertGetId(['estado' => 'Listo']);
    $pedidoId = DB::table('pedidos')->insertGetId(['fk_id_estado' => $estadoListoId]);
    DB::table('caja_estado')->insert(['abierta' => true, 'monto_actual' => 500]);

    $this->postJson('/api/caja/cerrar')
        ->assertUnprocessable()
        ->assertJsonPath('mensaje', 'No se puede cerrar caja, hay pedidos sin cobrar o sin terminar');

    $this->assertDatabaseCount('historial_caja', 0);
    $this->assertDatabaseHas('caja_estado', ['abierta' => true, 'monto_actual' => 500]);
    $this->assertDatabaseMissing('registro_pago', ['fk_id_pedido' => $pedidoId]);
});

test('no se puede cerrar la caja si hay pedidos sin terminar aunque estén pagados', function () {
    $tipoPagoId = DB::table('tipo_pago')->insertGetId(['tipo_pago' => 'Efectivo']);
    $estadoPreparandoId = DB::table('estados')->insertGetId(['estado' => 'Preparando']);
    $pedidoId = DB::table('pedidos')->insertGetId(['fk_id_estado' => $estadoPreparandoId]);
    DB::table('registro_pago')->insert([
        'fk_id_pedido' => $pedidoId,
        'fk_tipo_pago' => $tipoPagoId,
        'monto' => 500,
    ]);
    DB::table('caja_estado')->insert(['abierta' => true, 'monto_actual' => 500]);

    $this->postJson('/api/caja/cerrar')
        ->assertUnprocessable()
        ->assertJsonPath('mensaje', 'No se puede cerrar caja, hay pedidos sin cobrar o sin terminar');

    $this->assertDatabaseCount('historial_caja', 0);
    $this->assertDatabaseHas('caja_estado', ['abierta' => true, 'monto_actual' => 500]);
});

test('el cierre ignora pedidos anteriores a la apertura de caja', function () {
    $estadoListoId = DB::table('estados')->insertGetId(['estado' => 'Listo']);
    $pedidoAntiguoId = DB::table('pedidos')->insertGetId([
        'fk_id_estado' => $estadoListoId,
    ]);

    $this->postJson('/api/caja/abrir')
        ->assertOk();

    $this->postJson('/api/caja/cerrar')
        ->assertCreated();

    $this->assertDatabaseMissing('registro_pago', [
        'fk_id_pedido' => $pedidoAntiguoId,
    ]);
    $this->assertDatabaseHas('caja_estado', [
        'abierta' => false,
        'id_pedido_inicio' => null,
    ]);
});

test('el cierre permite pedidos pendientes compuestos solo por bebidas', function () {
    $estadoPreparandoId = DB::table('estados')->insertGetId(['estado' => 'Preparando']);
    $categoriaBebidasId = DB::table('categoria')->insertGetId(['categoria' => 'Bebidas frías']);
    $productoId = DB::table('productos')->insertGetId([
        'nombre' => 'Agua',
        'precio' => 1000,
        'fk_id_categoria' => $categoriaBebidasId,
    ]);

    $this->postJson('/api/caja/abrir')
        ->assertOk();

    $pedidoId = DB::table('pedidos')->insertGetId([
        'fk_id_estado' => $estadoPreparandoId,
    ]);
    DB::table('detalle_pedido')->insert([
        'fk_id_pedido' => $pedidoId,
        'fk_id_producto' => $productoId,
        'cantidad' => 1,
        'subtotal' => 1000,
    ]);

    $this->postJson('/api/caja/cerrar')
        ->assertCreated();

    $this->assertDatabaseCount('registro_pago', 0);
    $this->assertDatabaseHas('caja_estado', ['abierta' => false]);
});

test('solo administradores pueden iniciar sesión y acceder a las rutas del sistema', function () {
    DB::table('rol_usuario')->insert(['id_rol' => 2, 'rol_nombre' => 'Cajero']);
    $cajeroId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cajero',
        'gmail' => 'cajero@gmail.com',
        'contrasenia' => Hash::make('clave-segura'),
        'id_rol_usuario' => 2,
    ]);

    $this->from('/')->post('/login', [
        'gmail' => 'cajero@gmail.com',
        'contrasenia' => 'clave-segura',
    ])->assertRedirect('/');

    $this->assertDatabaseMissing('admin_activity_logs', [
        'id_usuario' => $cajeroId,
        'accion' => 'ingreso_sistema',
    ]);

    DB::table('caja_estado')->insert([
        'abierta' => true,
        'monto_actual' => 500,
    ]);

    $this->withSession(['usuario_id' => $cajeroId])->get('/Inicio')->assertRedirect('/');
    $this->withSession(['usuario_id' => $cajeroId])
        ->postJson('/api/caja/abrir')
        ->assertForbidden();
    $this->withSession(['usuario_id' => $cajeroId])
        ->postJson('/api/caja/cerrar')
        ->assertForbidden();

    $this->assertDatabaseHas('caja_estado', [
        'abierta' => true,
        'monto_actual' => 500,
    ]);
});

test('el login de la app exige la aplicación y autoriza el rol correspondiente', function () {
    DB::table('rol_usuario')->insert([
        ['id_rol' => 2, 'rol_nombre' => 'Cocinero'],
        ['id_rol' => 3, 'rol_nombre' => 'Mozo'],
    ]);

    DB::table('usuarios')->insert([
        'nombre' => 'Cocinero',
        'gmail' => 'cocinero@gmail.com',
        'contrasenia' => Hash::make('clave-segura'),
        'id_rol_usuario' => 2,
    ]);
    DB::table('usuarios')->insert([
        'nombre' => 'Mozo',
        'gmail' => 'mozo@gmail.com',
        'contrasenia' => Hash::make('clave-segura'),
        'id_rol_usuario' => 3,
    ]);

    $this->postJson('/api/login-app', [
        'gmail' => 'cocinero@gmail.com',
        'contrasenia' => 'clave-segura',
    ])->assertUnprocessable();

    $this->postJson('/api/login-app', [
        'gmail' => 'mozo@gmail.com',
        'contrasenia' => 'clave-segura',
        'aplicacion' => 'cocina',
    ])->assertForbidden();

    $this->postJson('/api/login-app', [
        'gmail' => 'cocinero@gmail.com',
        'contrasenia' => 'clave-segura',
        'aplicacion' => 'cocina',
    ])->assertOk()
        ->assertJsonPath('exito', true);

    $this->postJson('/api/login-app', [
        'gmail' => 'mozo@gmail.com',
        'contrasenia' => 'clave-segura',
        'aplicacion' => 'mozo',
    ])->assertOk()
        ->assertJsonPath('exito', true);

    $this->postJson('/api/login-app', [
        'gmail' => 'admin-pruebas@gmail.com',
        'contrasenia' => 'clave-segura',
        'aplicacion' => 'cocina',
    ])->assertOk()
        ->assertJsonPath('exito', true);

    $this->postJson('/api/login-app', [
        'gmail' => 'admin-pruebas@gmail.com',
        'contrasenia' => 'clave-segura',
        'aplicacion' => 'mozo',
    ])->assertOk()
        ->assertJsonPath('exito', true);
});

test('el acceso Admin registra ingreso, apertura y cierre de caja', function () {
    $adminId = session('usuario_id');

    $this->post('/login', [
        'gmail' => 'admin-pruebas@gmail.com',
        'contrasenia' => 'clave-segura',
    ])->assertRedirect(route('home'));

    $this->postJson('/api/caja/abrir', ['monto_inicial' => 2500.75])
        ->assertOk()
        ->assertJsonPath('monto_inicial', 2500.75);
    $this->assertDatabaseHas('caja_estado', [
        'abierta' => true,
        'monto_inicial' => 2500.75,
    ]);

    $this->postJson('/api/caja/cerrar')->assertCreated();

    $this->assertDatabaseHas('historial_caja', [
        'monto_inicial' => 2500.75,
    ]);

    $this->assertDatabaseHas('admin_activity_logs', ['id_usuario' => $adminId, 'accion' => 'ingreso_sistema']);
    $this->assertDatabaseHas('admin_activity_logs', ['id_usuario' => $adminId, 'accion' => 'apertura_caja']);
    $this->assertDatabaseHas('admin_activity_logs', ['id_usuario' => $adminId, 'accion' => 'cierre_caja']);
});

test('el monto inicial se guarda al abrir la caja y no se sobrescribe mientras está abierta', function () {
    $this->postJson('/api/caja/abrir', ['monto_inicial' => 2500.75])
        ->assertOk()
        ->assertJsonPath('monto_inicial', 2500.75);

    $this->getJson('/api/caja/estado')
        ->assertOk()
        ->assertJsonPath('abierta', true)
        ->assertJsonPath('monto_inicial', 2500.75);

    $this->postJson('/api/caja/abrir', ['monto_inicial' => 9000])
        ->assertUnprocessable()
        ->assertJsonPath('mensaje', 'La caja ya está abierta.');

    $this->assertDatabaseHas('caja_estado', [
        'abierta' => true,
        'monto_inicial' => 2500.75,
    ]);
});

test('el estado informa cuando la caja está cerrada', function () {
    $this->getJson('/api/caja/estado')
        ->assertOk()
        ->assertJsonPath('abierta', false)
        ->assertJsonPath('monto_actual', 0)
        ->assertJsonPath('mensaje', 'La caja está cerrada.');
});

test('el cobro suma su importe al total actual de la caja', function () {
    $tipoPagoId = DB::table('tipo_pago')->insertGetId(['tipo_pago' => 'Efectivo']);
    $estadoListoId = DB::table('estados')->insertGetId(['estado' => 'Listo']);
    $pedidoId = DB::table('pedidos')->insertGetId([
        'monto_total' => 0,
        'fk_id_estado' => $estadoListoId,
    ]);
    DB::table('detalle_pedido')->insert([
        ['fk_id_pedido' => $pedidoId, 'subtotal' => 1250.50],
        ['fk_id_pedido' => $pedidoId, 'subtotal' => 799.50],
    ]);
    DB::table('caja_estado')->insert([
        'abierta' => true,
        'monto_actual' => 1000,
    ]);

    $this->post('/Mesas/pagar', [
        'id_pedido' => $pedidoId,
        'fk_tipo_pago' => $tipoPagoId,
    ])->assertRedirect();

    $segundoPedidoId = DB::table('pedidos')->insertGetId([
        'monto_total' => 0,
        'fk_id_estado' => $estadoListoId,
    ]);
    DB::table('detalle_pedido')->insert([
        'fk_id_pedido' => $segundoPedidoId,
        'subtotal' => 450,
    ]);

    $this->post('/Mesas/pagar', [
        'id_pedido' => $segundoPedidoId,
        'fk_tipo_pago' => $tipoPagoId,
    ])->assertRedirect();

    $this->assertDatabaseHas('registro_pago', [
        'fk_id_pedido' => $pedidoId,
        'monto' => 2050,
    ]);
    $this->assertDatabaseCount('registro_pago', 2);
    $this->assertDatabaseHas('caja_estado', [
        'abierta' => true,
        'monto_actual' => 3500,
    ]);

    $this->getJson('/api/caja/estado')
        ->assertOk()
        ->assertJsonPath('monto_actual', 3500);

    $cierre = $this->postJson('/api/caja/cerrar')
        ->assertCreated()
        ->json('data');

    expect($cierre['id_usuario'])->toBe(session('usuario_id'));
    $this->assertDatabaseHas('registro_pago', [
        'fk_id_historial' => $cierre['id_historial'],
        'fecha_pago' => now()->toDateString(),
    ]);

    $ventas = $this->getJson('/api/ventas')
        ->assertOk()
        ->assertJsonPath('data.0.metodo_pago', 'Efectivo');
    expect($ventas->json('data.0.fecha_pago'))->toBe(now()->toDateString());
});

test('el cobro no se registra cuando la caja está cerrada', function () {
    $tipoPagoId = DB::table('tipo_pago')->insertGetId(['tipo_pago' => 'Efectivo']);
    $estadoListoId = DB::table('estados')->insertGetId(['estado' => 'Listo']);
    $pedidoId = DB::table('pedidos')->insertGetId([
        'monto_total' => 1000,
        'fk_id_estado' => $estadoListoId,
    ]);
    DB::table('detalle_pedido')->insert([
        'fk_id_pedido' => $pedidoId,
        'subtotal' => 1000,
    ]);

    $this->from('/Mesas')->post('/Mesas/pagar', [
        'id_pedido' => $pedidoId,
        'fk_tipo_pago' => $tipoPagoId,
    ])->assertSessionHasErrors('id_pedido');

    $this->assertDatabaseCount('registro_pago', 0);
});

test('el cobro no se registra si el pedido aún no está listo', function () {
    $tipoPagoId = DB::table('tipo_pago')->insertGetId(['tipo_pago' => 'Efectivo']);
    $estadoPreparandoId = DB::table('estados')->insertGetId(['estado' => 'Preparando']);
    $pedidoId = DB::table('pedidos')->insertGetId([
        'monto_total' => 1000,
        'fk_id_estado' => $estadoPreparandoId,
    ]);
    DB::table('detalle_pedido')->insert([
        'fk_id_pedido' => $pedidoId,
        'subtotal' => 1000,
    ]);
    DB::table('caja_estado')->insert([
        'abierta' => true,
        'monto_actual' => 500,
    ]);

    $this->from('/Mesas')->post('/Mesas/pagar', [
        'id_pedido' => $pedidoId,
        'fk_tipo_pago' => $tipoPagoId,
    ])->assertSessionHasErrors('id_pedido');

    $this->assertDatabaseCount('registro_pago', 0);
    $this->assertDatabaseHas('caja_estado', [
        'abierta' => true,
        'monto_actual' => 500,
    ]);
});

test('se puede cobrar sin estado listo cuando el pedido solo contiene bebidas', function () {
    $tipoPagoId = DB::table('tipo_pago')->insertGetId(['tipo_pago' => 'Efectivo']);
    $estadoPreparandoId = DB::table('estados')->insertGetId(['estado' => 'Preparando']);
    $categoriaBebidasId = DB::table('categoria')->insertGetId(['categoria' => 'Bebidas sin alcohol']);
    $productoId = DB::table('productos')->insertGetId([
        'nombre' => 'Agua',
        'precio' => 1000,
        'fk_id_categoria' => $categoriaBebidasId,
    ]);
    $pedidoId = DB::table('pedidos')->insertGetId([
        'monto_total' => 1000,
        'fk_id_estado' => $estadoPreparandoId,
    ]);
    DB::table('detalle_pedido')->insert([
        'fk_id_pedido' => $pedidoId,
        'fk_id_producto' => $productoId,
        'cantidad' => 1,
        'subtotal' => 1000,
    ]);
    DB::table('caja_estado')->insert([
        'abierta' => true,
        'monto_actual' => 0,
    ]);

    $this->from('/Mesas')->post('/Mesas/pagar', [
        'id_pedido' => $pedidoId,
        'fk_tipo_pago' => $tipoPagoId,
    ])->assertRedirect();

    $this->assertDatabaseHas('registro_pago', [
        'fk_id_pedido' => $pedidoId,
        'monto' => 1000,
    ]);
    $this->assertDatabaseHas('caja_estado', [
        'abierta' => true,
        'monto_actual' => 1000,
    ]);

    $this->postJson('/api/caja/cerrar')->assertCreated();
});

test('no se puede registrar un pedido cuando la caja está cerrada', function () {
    $seccionId = DB::table('seccion')->insertGetId([]);
    $mesaId = DB::table('mesas')->insertGetId(['fk_id_seccion' => $seccionId]);
    $categoriaId = DB::table('categoria')->insertGetId(['categoria' => 'Bebidas']);
    $productoId = DB::table('productos')->insertGetId([
        'nombre' => 'Agua',
        'precio' => 100,
        'fk_id_categoria' => $categoriaId,
    ]);
    DB::table('caja_estado')->insert(['abierta' => false, 'monto_actual' => 0]);

    $this->from('/Mesas')->post('/Mesas/Pedido', [
        'fk_id_seccion' => $seccionId,
        'fk_id_mesa' => $mesaId,
        'es_para_llevar' => 0,
        'items' => [[
            'fk_id_categoria' => $categoriaId,
            'fk_id_producto' => $productoId,
            'cantidad' => 1,
        ]],
    ])->assertSessionHasErrors('fk_id_mesa');

    $this->assertDatabaseCount('pedidos', 0);
});

test('se puede registrar un pedido cuando la caja está abierta', function () {
    DB::table('estados')->insert([
        ['id' => 1, 'estado' => 'Recibido'],
        ['id' => 2, 'estado' => 'Preparando'],
        ['id' => 3, 'estado' => 'Listo'],
    ]);
    $seccionId = DB::table('seccion')->insertGetId(['seccion' => 'Salón']);
    $mesaId = DB::table('mesas')->insertGetId([
        'fk_id_seccion' => $seccionId,
        'numero_mesa' => 1,
    ]);
    $categoriaId = DB::table('categoria')->insertGetId(['categoria' => 'Bebidas']);
    $productoId = DB::table('productos')->insertGetId([
        'nombre' => 'Agua',
        'precio' => 100,
        'fk_id_categoria' => $categoriaId,
    ]);
    DB::table('caja_estado')->insert(['abierta' => true, 'monto_actual' => 0]);

    $this->post('/Mesas/Pedido', [
        'fk_id_seccion' => $seccionId,
        'fk_id_mesa' => $mesaId,
        'es_para_llevar' => 0,
        'items' => [[
            'fk_id_categoria' => $categoriaId,
            'fk_id_producto' => $productoId,
            'cantidad' => 1,
        ]],
    ])->assertRedirect(route('mesas.index', ['fk_id_seccion' => $seccionId]));

    $this->assertDatabaseHas('pedidos', [
        'fk_id_mesa' => $mesaId,
        'fk_id_estado' => 3,
        'nombre_creador' => 'Admin de prueba',
        'rol_creador' => 'Administrador',
    ]);
    $this->assertDatabaseCount('detalle_pedido', 1);

    $this->getJson("/api/mesas/{$mesaId}/pedidos-pendientes")
        ->assertOk()
        ->assertJsonPath('data.0.estado', 'Listo');
});

test('la búsqueda de ventas filtra por parámetros y pagina los resultados', function () {
    $efectivoId = DB::table('tipo_pago')->insertGetId(['tipo_pago' => 'Efectivo']);
    $tarjetaId = DB::table('tipo_pago')->insertGetId(['tipo_pago' => 'Tarjeta']);
    $historialId = DB::table('historial_caja')->insertGetId([
        'monto_total' => 1500,
        'momento_cierre' => '2026-10-25 20:00:00',
        'id_usuario' => session('usuario_id'),
    ]);

    $ventaCoincidenteId = DB::table('registro_pago')->insertGetId([
        'monto' => 1500,
        'fk_tipo_pago' => $efectivoId,
        'fecha_pago' => '2026-10-20',
        'fk_id_historial' => $historialId,
    ]);
    $historialTarjetaId = DB::table('historial_caja')->insertGetId([
        'monto_total' => 2500,
        'momento_cierre' => '2026-10-21 20:00:00',
        'id_usuario' => session('usuario_id'),
    ]);
    DB::table('registro_pago')->insert([
        'monto' => 2500,
        'fk_tipo_pago' => $tarjetaId,
        'fecha_pago' => '2026-10-21',
        'fk_id_historial' => $historialTarjetaId,
    ]);
    DB::table('registro_pago')->insert([
        'monto' => 1500,
        'fk_tipo_pago' => $efectivoId,
        'fecha_pago' => '2026-10-19',
    ]);

    $respuestaVentas = $this->getJson('/api/ventas?fk_tipo_pago='.$efectivoId.'&per_page=1')
        ->assertOk()
        ->assertJsonPath('data.0.fecha_pago', '2026-10-20')
        ->assertJsonPath('data.0.monto', 1500)
        ->assertJsonPath('data.0.metodo_pago', 'Efectivo')
        ->assertJsonPath('total', 2)
        ->assertJsonPath('per_page', 1);
    expect(array_keys($respuestaVentas->json('data.0')))->toEqualCanonicalizing([
        'id_registro',
        'fecha_pago',
        'monto',
        'metodo_pago',
    ]);

    $this->getJson('/api/ventas?fk_tipo_pago='.$efectivoId.'&per_page=1&page=2')
        ->assertOk()
        ->assertJsonPath('data.0.fecha_pago', '2026-10-19')
        ->assertJsonPath('data.0.monto', 1500)
        ->assertJsonPath('data.0.metodo_pago', 'Efectivo');

    $this->getJson('/api/ventas?fecha_desde=2026-10-21&fecha_hasta=2026-10-21')
        ->assertOk()
        ->assertJsonPath('data.0.fecha_pago', '2026-10-21')
        ->assertJsonPath('data.0.metodo_pago', 'Tarjeta')
        ->assertJsonPath('total', 1);

    $this->getJson('/api/ventas?fecha_hasta=2026-10-20')
        ->assertOk()
        ->assertJsonPath('total', 2);

    $this->getJson('/api/ventas?per_page=101')->assertUnprocessable();
});

test('la página de ventas carga los tipos de pago y los controles de búsqueda', function () {
    DB::table('tipo_pago')->insert(['tipo_pago' => 'Efectivo']);
    $cobroPendienteId = DB::table('tipo_pago')->insertGetId(['tipo_pago' => 'Cobro Pendiente']);
    DB::table('registro_pago')->insert([
        'monto' => 1800,
        'fk_tipo_pago' => $cobroPendienteId,
        'fecha_pago' => now()->toDateString(),
    ]);

    $this->get('/Mesas')
        ->assertOk()
        ->assertSee('<option value="" selected>Seleccionar medio de pago</option>', false)
        ->assertDontSee('<option value="'.$cobroPendienteId.'">Cobro Pendiente</option>', false);

    $this->get('/Ventas')
        ->assertOk()
        ->assertViewIs('interfaz_ventas')
        ->assertSee('Efectivo')
        ->assertDontSee('Cobro Pendiente')
        ->assertSee('id="filtrosVentas"', false)
        ->assertSee('name="fk_tipo_pago"', false)
        ->assertSee('name="fecha_desde"', false)
        ->assertSee('name="fecha_hasta"', false)
        ->assertDontSee('name="monto"', false)
        ->assertSee('<th scope="col">Monto</th>', false)
        ->assertSee('<th scope="col">Tipo de pago</th>', false)
        ->assertSee('<th scope="col">Fecha de pago</th>', false)
        ->assertDontSee('Quién cerró caja')
        ->assertDontSee('Cierres de caja')
        ->assertDontSee('data-historial-api-url=', false)
        ->assertSee('js/ventas.js');

    $this->getJson('/api/ventas')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('el detalle de una venta muestra su mesa, sección y productos cobrados', function () {
    $seccionId = DB::table('seccion')->insertGetId(['seccion' => 'Patio']);
    $mesaId = DB::table('mesas')->insertGetId([
        'fk_id_seccion' => $seccionId,
        'numero_mesa' => 7,
    ]);
    $categoriaId = DB::table('categoria')->insertGetId(['categoria' => 'Bebidas']);
    $productoId = DB::table('productos')->insertGetId([
        'nombre' => 'Limonada',
        'precio' => 2500,
        'fk_id_categoria' => $categoriaId,
    ]);
    $pedidoId = DB::table('pedidos')->insertGetId([
        'fk_id_mesa' => $mesaId,
        'es_para_llevar' => false,
    ]);
    DB::table('detalle_pedido')->insert([
        'fk_id_pedido' => $pedidoId,
        'fk_id_producto' => $productoId,
        'cantidad' => 2,
        'precio_unitario' => 2500,
        'subtotal' => 5000,
    ]);
    $pagoId = DB::table('registro_pago')->insertGetId([
        'monto' => 5000,
        'fk_id_pedido' => $pedidoId,
        'fecha_pago' => '2026-10-22',
    ]);

    $this->getJson('/api/ventas/'.$pagoId.'/detalle')
        ->assertOk()
        ->assertJsonPath('seccion', 'Patio')
        ->assertJsonPath('numero_mesa', 7)
        ->assertJsonPath('para_llevar', false)
        ->assertJsonPath('productos.0.nombre', 'Limonada')
        ->assertJsonPath('productos.0.cantidad', 2)
        ->assertJsonPath('productos.0.precio', 2500)
        ->assertJsonMissingPath('productos.0.subtotal');

    $this->getJson('/api/ventas/999/detalle')->assertNotFound();
});

test('la búsqueda ordena productos pagados y filtra por nombre y fecha', function () {
    $categoriaId = DB::table('categoria')->insertGetId(['categoria' => 'Bebidas']);
    $cafeId = DB::table('productos')->insertGetId([
        'nombre' => 'Café latte',
        'precio' => 2500,
        'fk_id_categoria' => $categoriaId,
    ]);
    $teId = DB::table('productos')->insertGetId([
        'nombre' => 'Té',
        'precio' => 1800,
        'fk_id_categoria' => $categoriaId,
    ]);

    DB::table('registro_pago')->insert([
        ['fk_id_pedido' => 101, 'fecha_pago' => '2026-10-20'],
        ['fk_id_pedido' => 102, 'fecha_pago' => '2026-10-22'],
        ['fk_id_pedido' => 103, 'fecha_pago' => '2026-10-20'],
    ]);
    DB::table('detalle_pedido')->insert([
        ['fk_id_pedido' => 101, 'fk_id_producto' => $cafeId, 'cantidad' => 4],
        ['fk_id_pedido' => 102, 'fk_id_producto' => $cafeId, 'cantidad' => 2],
        ['fk_id_pedido' => 103, 'fk_id_producto' => $teId, 'cantidad' => 3],
        ['fk_id_pedido' => 104, 'fk_id_producto' => $cafeId, 'cantidad' => 8],
    ]);

    $this->getJson('/api/productos-mas-vendidos?fecha_hasta=2026-10-20')
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.nombre', 'Café latte')
        ->assertJsonPath('0.unidades_vendidas', 4)
        ->assertJsonPath('1.nombre', 'Té')
        ->assertJsonPath('1.unidades_vendidas', 3);

    $this->getJson('/api/productos-mas-vendidos?categoria_id='.$categoriaId.'&producto_id='.$cafeId.'&fecha_desde=2026-10-21&fecha_hasta=2026-10-22')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.nombre', 'Café latte')
        ->assertJsonPath('0.unidades_vendidas', 2);

    $this->getJson('/api/productos-mas-vendidos?categoria_id='.$categoriaId)
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.nombre', 'Café latte')
        ->assertJsonPath('0.unidades_vendidas', 6);

    $this->getJson('/api/productos-mas-vendidos?fecha_desde=2026-10-23&fecha_hasta=2026-10-20')
        ->assertUnprocessable();
});

test('el registro de ventas muestra gastos y permite filtrarlos por fecha de cierre', function () {
    $this->get('/Ventas')
        ->assertOk()
        ->assertSee('Registro de gastos')
        ->assertSee('data-api-url=', false);

    $historialHoy = DB::table('historial_caja')->insertGetId([
        'momento_cierre' => '2026-11-15 20:30:00',
        'monto_total' => 50000,
    ]);
    $historialAyer = DB::table('historial_caja')->insertGetId([
        'momento_cierre' => '2026-11-14 19:00:00',
        'monto_total' => 40000,
    ]);

    DB::table('registro_gasto')->insert([
        ['producto' => 'Aceite', 'monto' => 1200.50, 'fk_id_historial' => $historialHoy],
        ['producto' => 'Pan', 'monto' => 800, 'fk_id_historial' => $historialHoy],
        ['producto' => 'Verduras', 'monto' => 1500, 'fk_id_historial' => $historialAyer],
    ]);

    $this->getJson('/api/gastos?fecha_desde=2026-11-15&fecha_hasta=2026-11-15')
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('total_monto', 2000.5)
        ->assertJsonPath('data.0.producto', 'Pan')
        ->assertJsonPath('data.1.producto', 'Aceite');

    $this->getJson('/api/gastos?fecha_desde=2026-11-16&fecha_hasta=2026-11-15')
        ->assertUnprocessable();
});
