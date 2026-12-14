<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Categoria;
use App\Models\DetallePedido;
use App\Models\CajaEstado;
use App\Models\Pendiente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Seccion;
use App\Models\Mesas;
use App\Support\ResolverClientePendiente;

class MesasController extends Controller
{

public function mostrarMesas(Request $request)
{
    $seccionSeleccionada = $request->query('fk_id_seccion', 'todas');
    $secciones = Seccion::all();
    $categorias = Categoria::all();
    $productos = Producto::orderBy('nombre')->get();
    $tiposPago = DB::table('tipo_pago')
        ->orderBy('tipo_pago')
        ->get();
    $tipoPagoPendienteId = $tiposPago
        ->firstWhere('tipo_pago', 'Cobro Pendiente')
        ?->id;
    $pedidosPendientes = static fn ($query) => $query->sinCobrar();

    $query = Mesas::with([
        'seccion',
        'pedidos' => $pedidosPendientes,
        'pedidos.estado',
        'pedidos.detalles.producto',
    ]);

    if ($seccionSeleccionada !== 'todas' && !empty($seccionSeleccionada)) {
        $query->where('fk_id_seccion', $seccionSeleccionada);
    }

    $mesas = $query->get();

    return view('interfaz_mesa', compact('mesas', 'secciones', 'seccionSeleccionada', 'categorias', 'productos', 'tiposPago', 'tipoPagoPendienteId'));
}

public function registrarMesa(Request $request)
{
    $datos = $request->validate([
        'numero_mesa' => [
            'required',
            'integer',
            'min:1',
            Rule::unique('mesas', 'numero_mesa')
                ->where(fn ($query) => $query->where('fk_id_seccion', $request->input('fk_id_seccion'))),
        ],
        'fk_id_seccion' => ['required', 'exists:seccion,id_seccion'],
        '_mesa_form' => ['required', 'in:crear'],
    ], [
        'numero_mesa.unique' => 'Ya existe una mesa con ese número en la sección seleccionada.',
    ]);

    Mesas::create([
        'numero_mesa' => $datos['numero_mesa'],
        'fk_id_seccion' => $datos['fk_id_seccion'],
    ]);

    return redirect()
        ->route('mesas.index', ['fk_id_seccion' => $datos['fk_id_seccion']])
        ->with('status', 'Mesa registrada correctamente.');
}

public function mostrarOrdenesPedidos(Request $request){
    $seccionSeleccionada = $request->query('fk_id_seccion', 'todas');
    $secciones = Seccion::all();
    $pedidosPendientes = static fn ($query) => $query->sinCobrar();

    $query = Mesas::whereHas('pedidos', $pedidosPendientes)->with([
        'seccion',
        'pedidos' => $pedidosPendientes,
        'pedidos.estado',
        'pedidos.detalles.producto',
    ]);

    if ($seccionSeleccionada !== 'todas' && !empty($seccionSeleccionada)) {
        $query->where('fk_id_seccion', $seccionSeleccionada);
    }

    $mesas = $query->get();

    return view('interfaz_mesa', compact('mesas', 'secciones', 'seccionSeleccionada'));
}

    public function procesarPago(Request $request, ResolverClientePendiente $resolverCliente)
    {
        $tipoPagoPendienteId = DB::table('tipo_pago')
            ->where('tipo_pago', 'Cobro Pendiente')
            ->value('id');
        $esCobroPendiente = $tipoPagoPendienteId !== null
            && (string) $request->input('fk_tipo_pago') === (string) $tipoPagoPendienteId;
        if ($request->has('nombre')) {
            $request->merge(['nombre' => trim((string) $request->input('nombre'))]);
        }
        $datos = $request->validate([
            'id_pedido' => ['nullable', 'required_without:fk_id_mesa', 'exists:pedidos,id_pedido'],
            'fk_id_mesa' => ['nullable', 'required_without:id_pedido', 'exists:mesas,id_mesa'],
            'fk_tipo_pago' => ['required', 'exists:tipo_pago,id'],
            'nombre' => [
                Rule::requiredIf($esCobroPendiente),
                'nullable',
                'string',
                'max:150',
                'regex:/^\p{L}[\p{L}\p{M}]*(?: \p{L}[\p{L}\p{M}]*)*$/u',
            ],
            'dni_ultimos_4' => ['nullable', 'regex:/^\d{4}$/'],
        ], [
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'dni_ultimos_4.regex' => 'Ingresá exactamente 4 dígitos numéricos.',
        ]);
        if (isset($datos['nombre'])) {
            $datos['nombre'] = trim($datos['nombre']);
        }
if (!empty($datos['fk_id_mesa'])) {

    DB::transaction(function () use ($datos, $esCobroPendiente, $resolverCliente) {

        $caja = CajaEstado::query()->lockForUpdate()->first();

        if (!$caja || !$caja->abierta) {
            throw ValidationException::withMessages([
                'fk_id_mesa' => 'Debe abrir la caja antes de procesar cobros.',
            ]);
        }

        Mesas::where('id_mesa', $datos['fk_id_mesa'])
            ->lockForUpdate()
            ->firstOrFail();

        $pedidos = Pedido::with('detalles')
            ->sinCobrar()
            ->where('fk_id_mesa', $datos['fk_id_mesa'])
            ->orderBy('id_pedido')
            ->lockForUpdate()
            ->get();

        if ($pedidos->isEmpty()) {
            throw ValidationException::withMessages([
                'fk_id_mesa' => 'La mesa no tiene consumo pendiente.',
            ]);
        }

        $pagos = [];
        $montoTotal = 0;
        $hayComida = false;

        foreach ($pedidos as $pedidoMesa) {

            if ($pedidoMesa->detalles->isEmpty()) {
                throw ValidationException::withMessages([
                    'fk_id_mesa' => 'Hay un pedido sin productos.',
                ]);
            }

            $hayDetallesNoBebida = DB::table('detalle_pedido')
                ->leftJoin('productos', 'productos.id', '=', 'detalle_pedido.fk_id_producto')
                ->leftJoin('categoria', 'categoria.id', '=', 'productos.fk_id_categoria')
                ->where('detalle_pedido.fk_id_pedido', $pedidoMesa->id_pedido)
                ->where(function ($query) {
                    $query->whereNull('detalle_pedido.fk_id_producto')
                        ->orWhereRaw(
                            "LOWER(TRIM(COALESCE(categoria.categoria, ''))) NOT LIKE ?",
                            ['%bebida%']
                        );
                })
                ->exists();

            if ($hayDetallesNoBebida) {

                $hayComida = true;

                $estado = DB::table('estados')
                    ->where('id', $pedidoMesa->fk_id_estado)
                    ->value('estado');

                if (mb_strtolower(trim((string) $estado)) !== 'servido') {
                    throw ValidationException::withMessages([
                        'fk_id_mesa' => 'Todos los pedidos con comida deben estar servidos.',
                    ]);
                }
            }

            // Exactamente el cálculo original de procesarPago().
            $montoPedido = $pedidoMesa->detalles->sum('subtotal');

            if ($montoPedido <= 0) {
                throw ValidationException::withMessages([
                    'fk_id_mesa' => 'Hay un pedido sin importe válido.',
                ]);
            }

            $pagos[] = [
                'monto' => $montoPedido,
                'fk_tipo_pago' => $datos['fk_tipo_pago'],
                'fecha_pago' => now()->toDateString(),
                'fk_id_pedido' => $pedidoMesa->id_pedido,
            ];

            $montoTotal += $montoPedido;
        }

        if (!$hayComida) {
            throw ValidationException::withMessages([
                'fk_id_mesa' => 'Los pedidos que contienen solamente bebidas se cobran individualmente.',
            ]);
        }

        if ($caja->id_registro_inicio === null) {
            $caja->update([
                'id_registro_inicio' => DB::table('registro_pago')->max('id_registro') ?? 0,
            ]);
        }

        if ($esCobroPendiente) {
            $cliente = $resolverCliente->resolver(
                null,
                $datos['nombre'],
                $datos['dni_ultimos_4'] ?? null
            );

            Pendiente::create([
                'nombre' => $cliente->nombre,
                'cliente_id' => $cliente->id,
                'monto' => $montoTotal,
                'fecha_registro' => now(),
                'fk_id_mesa' => $datos['fk_id_mesa'],
            ]);
        }

        DB::table('registro_pago')->insert($pagos);

        if (!$esCobroPendiente) {
            $caja->increment('monto_actual', $montoTotal);
        }
    });

    return redirect()->back()->with(
        'status',
        $esCobroPendiente
            ? 'Consumo de la mesa registrado en Pendientes correctamente.'
            : 'Consumo de la mesa cobrado correctamente.'
    );
}

        

        $pedido = Pedido::with('detalles')->findOrFail($datos['id_pedido']);
        $monto = $pedido->detalles->sum('subtotal');

        if ($monto <= 0) {
            throw ValidationException::withMessages([
                'id_pedido' => 'No se puede cobrar un pedido sin productos.',
            ]);
        }

        DB::transaction(function () use ($datos, $monto, $esCobroPendiente, $resolverCliente) {
            $caja = CajaEstado::query()->lockForUpdate()->first();

            if (!$caja || !$caja->abierta) {
                throw ValidationException::withMessages([
                    'id_pedido' => 'Debe abrir la caja antes de procesar cobros.',
                ]);
            }

            $pedido = Pedido::where('id_pedido', $datos['id_pedido'])
                ->lockForUpdate()
                ->firstOrFail();

            $estadoPedido = DB::table('estados')
                ->where('id', $pedido->fk_id_estado)
                ->value('estado');

            $hayDetallesNoBebida = DB::table('detalle_pedido')
                ->leftJoin('productos', 'productos.id', '=', 'detalle_pedido.fk_id_producto')
                ->leftJoin('categoria', 'categoria.id', '=', 'productos.fk_id_categoria')
                ->where('detalle_pedido.fk_id_pedido', $pedido->id_pedido)
                ->where(function ($query) {
                    $query->whereNull('detalle_pedido.fk_id_producto')
                        ->orWhereRaw(
                            "LOWER(TRIM(COALESCE(categoria.categoria, ''))) NOT LIKE ?",
                            ['%bebida%']
                        );
                })
                ->exists();
            $tieneDetalles = DB::table('detalle_pedido')
                ->where('fk_id_pedido', $pedido->id_pedido)
                ->exists();
            $soloBebidas = $tieneDetalles && !$hayDetallesNoBebida;

            if (
    !in_array(mb_strtolower(trim((string) $estadoPedido)), ['listo', 'servido'], true)
    && !$soloBebidas
) {
                throw ValidationException::withMessages([
                    'id_pedido' => 'No se puede cobrar un pedido que aún no está listo.',
                ]);
            }

            if (DB::table('registro_pago')->where('fk_id_pedido', $pedido->id_pedido)->exists()) {
                throw ValidationException::withMessages([
                    'id_pedido' => 'Este pedido ya fue cobrado.',
                ]);
            }

            if ($caja->id_registro_inicio === null) {
                $caja->update([
                    'id_registro_inicio' => DB::table('registro_pago')->max('id_registro') ?? 0,
                ]);
            }

            DB::table('registro_pago')->insert([
                'monto' => $monto,
                'fk_tipo_pago' => $datos['fk_tipo_pago'],
                'fecha_pago' => now()->toDateString(),
                'fk_id_pedido' => $pedido->id_pedido,
            ]);

            if ($esCobroPendiente) {
                $cliente = $resolverCliente->resolver(
                    null,
                    $datos['nombre'],
                    $datos['dni_ultimos_4'] ?? null
                );

                Pendiente::create([
                    'nombre' => $cliente->nombre,
                    'cliente_id' => $cliente->id,
                    'monto' => $monto,
                    'fecha_registro' => now(),
                    'fk_id_pedido' => $pedido->id_pedido,
                ]);
            } else {
                $caja->increment('monto_actual', $monto);
            }
        });

        return redirect()->back()->with(
            'status',
            $esCobroPendiente
                ? 'Consumo registrado en Pendientes correctamente.'
                : 'Pago procesado exitosamente.'
        );
    }

    public function realizarPedido(Request $request)
    {
        $seccionSeleccionada = $request->input('fk_id_seccion');

        if ($request->expectsJson()) {
            $request->validate([
                'fk_id_seccion' => 'required|exists:seccion,id_seccion',
            ]);

            $mesas = Mesas::where('fk_id_seccion', $seccionSeleccionada)
                ->orderBy('numero_mesa')
                ->get(['id_mesa', 'numero_mesa']);

            return response()->json($mesas);
        }

        $datos = $request->validate([
            'fk_id_seccion' => ['required', 'exists:seccion,id_seccion'],
            'fk_id_mesa' => [
                'required',
                Rule::exists('mesas', 'id_mesa')->where('fk_id_seccion', $seccionSeleccionada),
            ],
            'es_para_llevar' => ['required', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.fk_id_categoria' => ['required', 'exists:categoria,id'],
            'items.*.fk_id_producto' => ['required', 'exists:productos,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1'],
            'items.*.descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $productos = Producto::whereIn(
            'id',
            collect($datos['items'])->pluck('fk_id_producto')->unique()
        )->with('categoria')->get()->keyBy('id');

        foreach ($datos['items'] as $indice => $item) {
            $producto = $productos->get($item['fk_id_producto']);

            if ((int) $producto->fk_id_categoria !== (int) $item['fk_id_categoria']) {
                throw ValidationException::withMessages([
                    "items.$indice.fk_id_producto" => 'El producto no pertenece a la categoría seleccionada.',
                ]);
            }
        }
        $soloBebidas = collect($datos['items'])->every(function ($item) use ($productos) {
            $producto = $productos->get($item['fk_id_producto']);
            $nombreCategoria = mb_strtolower(trim($producto->categoria?->categoria ?? ''));

            return mb_strpos($nombreCategoria, 'bebida') !== false;
        });

        $creatorId = session('usuario_id');
        $creator = $creatorId
            ? DB::table('usuarios')->where('id', $creatorId)->first(['nombre', 'id_rol_usuario'])
            : null;
        $creatorName = $creator?->nombre ?? session('usuario_nom');
        $creatorRole = $creatorId
            ? $this->pedidoCreatorRole((int) $creatorId, $creator?->id_rol_usuario)
            : null;

        DB::transaction(function () use ($datos, $productos, $creatorId, $creatorName, $creatorRole, $soloBebidas) {
            $caja = CajaEstado::query()->lockForUpdate()->first();

            if (!$caja || !$caja->abierta) {
                throw ValidationException::withMessages([
                    'fk_id_mesa' => 'Debe abrir la caja antes de tomar un pedido.',
                ]);
            }

            $pedido = Pedido::create([
                'fk_id_mesa' => $datos['fk_id_mesa'],
                'es_para_llevar' => $datos['es_para_llevar'],
                'fk_id_estado' => $soloBebidas ? 3 : 1,
                'fk_id_usuario' => $creatorId,
                'nombre_creador' => $creatorName,
                'rol_creador' => $creatorRole,
            ]);

            foreach ($datos['items'] as $item) {
                $producto = $productos->get($item['fk_id_producto']);
                $precioUnitario = (int) $producto->precio;

                $pedido->detalles()->create([
                    'fk_id_producto' => $producto->id,
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $precioUnitario,
                    'subtotal' => $precioUnitario * $item['cantidad'],
                    'descripcion' => $item['descripcion'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route('mesas.index', ['fk_id_seccion' => $seccionSeleccionada])
            ->with('status', 'Pedido registrado correctamente.');
    }

    public function modificarPedido(Request $request, $id_pedido)
    {
        $pedido = Pedido::with('detalles')->findOrFail($id_pedido);
        if ($pedido->fk_id_estado == 2) {
    return redirect()
        ->back()
        ->with('error', 'No se puede modificar un pedido que ya está en preparación.');
}

        $datos = $request->validate([
            'es_para_llevar' => ['required', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.fk_id_categoria' => ['required', 'exists:categoria,id'],
            'items.*.fk_id_producto' => ['required', 'exists:productos,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1'],
            'items.*.descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $productos = Producto::whereIn(
            'id',
            collect($datos['items'])->pluck('fk_id_producto')->unique()
        )->get()->keyBy('id');

        foreach ($datos['items'] as $indice => $item) {
            $producto = $productos->get($item['fk_id_producto']);

            if ((int) $producto->fk_id_categoria !== (int) $item['fk_id_categoria']) {
                throw ValidationException::withMessages([
                    "items.$indice.fk_id_producto" => 'El producto no pertenece a la categoría seleccionada.',
                ]);
            }
        }

        DB::transaction(function () use ($pedido, $datos, $productos) {
            $pedido = Pedido::where('id_pedido', $pedido->id_pedido)
                ->lockForUpdate()
                ->firstOrFail();

            if (DB::table('registro_pago')->where('fk_id_pedido', $pedido->id_pedido)->exists()) {
                throw ValidationException::withMessages([
                    'id_pedido' => 'No se puede modificar un pedido que ya fue cobrado.',
                ]);
            }

            $pedido->update(['es_para_llevar' => $datos['es_para_llevar']]);
            // Si el pedido estaba LISTO o SERVIDO, vuelve a RECIBIDO.
if (in_array((int) $pedido->fk_id_estado, [3, 4], true)) {
    $pedido->update(['fk_id_estado' => 1]);
}

            // Eliminar los detalles existentes
            $pedido->detalles()->delete();

            // Crear nuevos detalles
            foreach ($datos['items'] as $item) {
                $producto = $productos->get($item['fk_id_producto']);
                $precioUnitario = (int) $producto->precio;

                $pedido->detalles()->create([
                    'fk_id_producto' => $producto->id,
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $precioUnitario,
                    'subtotal' => $precioUnitario * $item['cantidad'],
                    'descripcion' => $item['descripcion'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route('mesas.index', ['fk_id_seccion' => $pedido->mesa->fk_id_seccion])
            ->with('status', 'Pedido modificado correctamente.');
    }
public function listarApi()
{
    $mesas = \App\Models\Mesas::with([
        'seccion',
        'pedidos' => function ($query) {
            $query->sinCobrar()
                ->with([
                    'estado',
                    'detalles.producto',
                ])
                ->orderBy('id_pedido');
        }
    ])
        ->orderBy('numero_mesa')
        ->get()
        ->map(function ($mesa) {

            $pedidosPendientes = $mesa->pedidos;

            $ultimoPedido = $pedidosPendientes->last();

            // Calcular el consumo real usando los detalles
            $montoPendiente = $pedidosPendientes->sum(function ($pedido) {

                return $pedido->detalles->sum(function ($detalle) {

                    $cantidad = (int) $detalle->cantidad;

                    if ($detalle->precio_unitario !== null) {
                        $precioUnitario = (float) $detalle->precio_unitario;
                    } elseif ($detalle->producto) {
                        $precioUnitario = (float) $detalle->producto->precio;
                    } else {
                        $precioUnitario = $cantidad > 0
                            ? (float) $detalle->subtotal / $cantidad
                            : 0;
                    }

                    return $precioUnitario * $cantidad;
                });
            });

            return [
                'id_mesa' => $mesa->id_mesa,
                'numero_mesa' => (int) $mesa->numero_mesa,
                'fk_id_seccion' => $mesa->fk_id_seccion,

                'seccion' => $mesa->seccion
                    ? $mesa->seccion->seccion
                    : null,

                'monto_pendiente' => $montoPendiente,

                'estado' => $ultimoPedido && $ultimoPedido->estado
                    ? $ultimoPedido->estado->estado
                    : null,

                'nombre_creador' => $ultimoPedido
                    ? $ultimoPedido->nombre_creador
                    : null,

                'rol_creador' => $ultimoPedido
    ? $ultimoPedido->rol_creador
    : null,
            ];
        });

    return response()->json([
        'exito' => true,
        'data' => $mesas,
    ]);
}

public function pedidosPendientesApi($idMesa)
{
    $pedidos = Pedido::with([
        'estado',
        'detalles.producto',
    ])
        ->where('fk_id_mesa', $idMesa)
        ->sinCobrar()
        ->orderBy('id_pedido')
        ->get();

    $datos = $pedidos->map(function ($pedido) {
        return [
            'id_pedido' => $pedido->id_pedido,
            'fk_id_mesa' => $pedido->fk_id_mesa,
            'hora_pedido' => $pedido->hora_pedido,
            'monto_total' => $pedido->monto_total,
            'fk_id_estado' => $pedido->fk_id_estado,
            'estado' => $pedido->estado
                ? $pedido->estado->estado
                : 'Recibido',

            'detalles' => $pedido->detalles->map(function ($detalle) {

                $cantidad = (int) $detalle->cantidad;

                if ($detalle->precio_unitario !== null) {
                    $precioUnitario = (float) $detalle->precio_unitario;
                } elseif ($detalle->producto) {
                    $precioUnitario = (float) $detalle->producto->precio;
                } else {
                    $precioUnitario = $cantidad > 0
                        ? (float) $detalle->subtotal / $cantidad
                        : 0;
                }

                $subtotal = $precioUnitario * $cantidad;

                $nombre = 'Producto';

                if ($detalle->producto) {
                    $nombre = $detalle->producto->nombre;
                }

                return [
                    'nombre' => $nombre,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precioUnitario,
                    'subtotal' => $subtotal,
                    'descripcion' => $detalle->descripcion,
                       'fk_id_categoria' => $detalle->producto
        ? $detalle->producto->fk_id_categoria
        : null,
                ];
            }),
        ];
    });

    return response()->json([
        'exito' => true,
        'data' => $datos,
    ]);
}

private function pedidoCreatorRole(int $creatorId, ?int $directRoleId): ?string
{
    if ($directRoleId) {
        $roleName = DB::table('rol_usuario')
            ->where('id_rol', $directRoleId)
            ->value('rol_nombre');

        if ($roleName) {
            return $roleName;
        }
    }

    if (!Schema::hasTable('usuario_roles')) {
        return null;
    }

    return DB::table('usuario_roles')
        ->join('rol_usuario', 'usuario_roles.fk_id_rol', '=', 'rol_usuario.id_rol')
        ->where('usuario_roles.fk_id_usuario', $creatorId)
        ->orderBy('rol_usuario.rol_nombre')
        ->value('rol_usuario.rol_nombre');
}
}
