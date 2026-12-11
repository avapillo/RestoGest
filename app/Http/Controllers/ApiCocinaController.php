<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApiCocinaController extends Controller
{
    /**
     * Devuelve los pedidos con comidas para la aplicación de cocina.
     * Las bebidas no se muestran en cocina.
     */
    public function pedidos(): JsonResponse
    {
        $pedidos = Pedido::with([
            'mesa',
            'estado',
            'detalles.producto.categoria',
        ]) 
        ->whereIn('fk_id_estado', [1, 2, 3])
        ->orderBy('hora_pedido', 'desc')
        ->get()
        ->map(function ($pedido) {
            $detalles = $pedido->detalles
                ->filter(function ($detalle) {
                    // Excluir bebidas solamente de la respuesta de cocina.
                    if ($detalle->producto) {
                        return !self::esBebida(
                            $detalle->producto->categoria?->categoria
                        );
                    }

                    return true;
                })
                ->values()
                ->map(function ($detalle) {
                    $nombre = $detalle->producto->nombre
                        ?? $detalle->descripcion
                        ?? 'Producto';

                    return [
                        'id_detalle' => $detalle->id_detalle,
                        'fk_id_producto' => $detalle->fk_id_producto,
                        'nombre' => $nombre,
                        'producto' => $nombre,
                        'imagen' => $detalle->producto->imagen ?? null,
                        'cantidad' => $detalle->cantidad,
                        'subtotal' => $detalle->subtotal,
                        'descripcion' => $detalle->descripcion,
                    ];
                });

            return [
                'id_pedido' => $pedido->id_pedido,
                'mesa' => $pedido->fk_id_mesa,
                 'numero_mesa' => $pedido->mesa->numero_mesa ?? null,
                'fecha_pedido' => $pedido->fecha_pedido ?? null,
                'hora_pedido' => $pedido->hora_pedido,
                'monto_total' => $pedido->monto_total,
                'es_para_llevar' => $pedido->es_para_llevar,
                'fk_id_estado' => $pedido->fk_id_estado,
                'estado' => $pedido->estado->estado ?? 'Recibido',
                'detalles' => $detalles,
            ];
        })
        // No mostrar pedidos que solo tengan bebidas en cocina.
        ->filter(function ($pedido) {
            return $pedido['detalles']->isNotEmpty();
        })
        ->values();

        return response()->json($pedidos);
    }

    /**
     * Cambia el estado general del pedido.
     * Estados permitidos: 1 Recibido, 2 Preparando, 3 Listo.
     */
    public function actualizarEstado(Request $request, int $id): JsonResponse
    {
        $datos = $request->validate([
            'fk_id_estado' => [
                'required',
                'integer',
                Rule::exists('estados', 'id'),
                Rule::in([2, 3, 4]),
            ],
        ]);

        $pedido = Pedido::find($id);

        if (!$pedido) {
            return response()->json([
                'mensaje' => 'No se encontró el pedido.',
            ], 404);
        }

        $pedido->fk_id_estado = $datos['fk_id_estado'];
        $pedido->save();

        $pedido->load('estado');

        return response()->json([
            'mensaje' => 'Estado del pedido actualizado correctamente.',
            'id_pedido' => $pedido->id_pedido,
            'fk_id_estado' => $pedido->fk_id_estado,
            'estado' => $pedido->estado->estado,
        ]);
    }

    public function guardar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'mesa' => ['required', 'string'],
            'id_mesa' => ['required', 'integer', Rule::exists('mesas', 'id_mesa')],
            'usuario_id' => ['nullable', 'integer'],
    'nombre_creador' => ['nullable', 'string'],
    'rol_creador' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto' => ['required', 'string'],
            'items.*.cantidad' => ['required', 'integer', 'min:1'],
            'items.*.precio' => ['required', 'numeric', 'min:0'],
            'items.*.descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $numeroMesa = (int) preg_replace('/\D/', '', $datos['mesa']);

        if ($numeroMesa < 1) {
            return response()->json([
                'mensaje' => 'El número de mesa no es válido.',
            ], 422);
        }

        $detalles = [];
        $hayProductosNoBebida = false;

        foreach ($datos['items'] as $item) {
            $producto = DB::table('productos')
                ->leftJoin('categoria', function ($join) {
                    $join->on('productos.fk_id_categoria', '=', 'categoria.id')
                        ->whereNull('categoria.deleted_at');
                })
                ->where('productos.nombre', trim($item['producto']))
                ->select(
                    'productos.id',
                    'categoria.categoria as nombre_categoria'
                )
                ->first();

                   if (!$producto) {
                return response()->json([
                    'mensaje' => 'No se encontró el producto: '
                        . $item['producto'],
                ], 422);
            }

            if (!self::esBebida($producto->nombre_categoria)) {
                $hayProductosNoBebida = true;
            }
            

            $detalles[] = [
    'id_producto' => $producto->id,
    'cantidad' => (int) $item['cantidad'],
    'subtotal' => (float) $item['precio'],
    'descripcion' => $item['descripcion'] ?? '',
];
        }

        $total = 0;

foreach ($detalles as $detalle) {
    $total += (float) $detalle['subtotal'];
}

        $idPedido = DB::transaction(function () use (
            $numeroMesa,
            $detalles,
            $total,
            $datos,
            $hayProductosNoBebida
        ) {
            $idMesa = $datos['id_mesa'];
            $id = DB::table('pedidos')->insertGetId([

                'monto_total' => $total,
                'hora_pedido' => now()->format('H:i:s'),
                'fk_id_mesa' => $idMesa,
                'fk_id_tipo_pago' => null,
                'es_para_llevar' => 0,
                'fk_id_estado' => $hayProductosNoBebida ? 1 : 3,
                'fk_id_usuario' => $datos['usuario_id'] ?? null,
'nombre_creador' => $datos['nombre_creador'] ?? null,
'rol_creador' => $datos['rol_creador'] ?? null,
            ]);

            foreach ($detalles as $detalle) {
                DB::table('detalle_pedido')->insert([
                    'fk_id_pedido' => $id,
                    'fk_id_producto' => $detalle['id_producto'],
                    'cantidad' => $detalle['cantidad'],
                    'subtotal' => $detalle['subtotal'],
                    'descripcion' => $detalle['descripcion'],
                ]);
            }

            return $id;
        });

        $respuesta = [
            'id_pedido' => $idPedido,
            'total' => $total,
        ];

        if ($hayProductosNoBebida) {
            $respuesta['mensaje'] = 'Pedido enviado a Cocina correctamente.';
        }

        return response()->json($respuesta, 201);
    }

    // Verfica la categoria del producto, si es una vevida no muestra el mensaje en la app, si es comida si muestra el mensaje en la app
    private static function esBebida(?string $nombreCategoria): bool
    {
        return mb_strpos(mb_strtolower(trim($nombreCategoria ?? '')), 'bebida') !== false;
    }
}
