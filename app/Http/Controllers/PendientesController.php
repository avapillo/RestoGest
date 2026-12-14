<?php

namespace App\Http\Controllers;

use App\Models\CajaEstado;
use App\Models\Cliente;
use App\Models\Pendiente;
use App\Support\ResolverClientePendiente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class PendientesController extends Controller
{
    // Mostrar la pantalla de pendientes
    public function index()
    {
        $pendientes = Pendiente::with(['cliente', 'mesa'])
            ->orderByDesc('fecha_registro')
            ->orderByDesc('id')
            ->get();

        return view('interfaz_pendientes', [
            'pendientes' => $pendientes,
            'cobrosPendientes' => collect(),
            'vista' => 'registros',
        ]);
    }

    public function historialCobros()
    {
        $cobrosPendientes = DB::table('registro_pago as pago')
            ->join('tipo_pago as tipo', 'tipo.id', '=', 'pago.fk_tipo_pago')
            ->where('tipo.tipo_pago', 'Cobro Pendiente')
            ->orderByDesc('pago.fecha_pago')
            ->orderByDesc('pago.id_registro')
            ->get([
                'pago.id_registro',
                'pago.fecha_pago',
                'pago.monto',
                'pago.cliente_nombre',
            ]);

        return view('interfaz_pendientes', [
            'pendientes' => collect(),
            'cobrosPendientes' => $cobrosPendientes,
            'vista' => 'cobros',
        ]);
    }

    // Registrar un pendiente
    public function store(Request $request, ResolverClientePendiente $resolverCliente)
    {
        $nombre = trim((string) $request->input('nombre', ''));
        $request->merge(['nombre' => $nombre]);
        // Validación de los datos ingresados
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150', 'regex:/^\p{L}[\p{L}\p{M}]*(?: \p{L}[\p{L}\p{M}]*)*$/u'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'cliente_id' => ['nullable', 'integer', 'exists:clientes,id'],
            'dni_ultimos_4' => ['nullable', 'regex:/^\d{4}$/'],
        ], [
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'dni_ultimos_4.regex' => 'Ingresá exactamente 4 dígitos numéricos.',
        ]);
         // Validación adicional para el DNI si se proporciona
        DB::transaction(function () use ($datos, $nombre, $resolverCliente): void {
            $cliente = $resolverCliente->resolver(
                isset($datos['cliente_id']) ? (int) $datos['cliente_id'] : null,
                $nombre,
                $datos['dni_ultimos_4'] ?? null
            );

            Pendiente::create([
                'nombre' => $cliente->nombre,
                'cliente_id' => $cliente->id,
                'monto' => $datos['monto'],
                'fecha_registro' => now(),
            ]);
        });

        return redirect()->route('pendientes.index')
            ->with('status', 'Registro agregado correctamente.');
    }

    /**
     * Valida el nuevo nombre y monto, bloquea el movimiento y su cliente durante la transacción,
     * sincroniza el nombre en el cliente y sus movimientos, y actualiza el monto del movimiento seleccionado.
     */
    public function update(Request $request, $id)
    {
        if ($request->has('nombre')) {
            $request->merge([
                'nombre' => trim((string) $request->input('nombre')),
            ]);
        }

        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:150', 'regex:/^\p{L}[\p{L}\p{M}]*(?: \p{L}[\p{L}\p{M}]*)*$/u'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        ], [
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
        ]);

        DB::transaction(function () use ($datos, $id): void {
            $pendiente = Pendiente::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $cliente = $pendiente->cliente()->lockForUpdate()->firstOrFail();

            if (isset($datos['nombre']) && $datos['nombre'] !== $cliente->nombre) {
                $cliente->update(['nombre' => $datos['nombre']]);
                $cliente->pendientes()->update(['nombre' => $datos['nombre']]);
            }

            $pendiente->update(['monto' => $datos['monto']]);
        });

        return redirect()->route('pendientes.index')
            ->with('status', 'Registro modificado correctamente.');
    }

    public function cobrar(Request $request, int $id)
    {
        $datos = $request->validate([
            'monto' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
        ]);

        $saldoRestanteCentavos = DB::transaction(function () use ($datos, $id): int {
            $caja = CajaEstado::query()->lockForUpdate()->first();

            if (!$caja || !$caja->abierta) {
                throw ValidationException::withMessages([
                    'monto' => 'Debe abrir la caja antes de cobrar un pendiente.',
                ]);
            }

            $pendiente = Pendiente::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $montoCentavos = (int) round((float) $datos['monto'] * 100);
            $saldoCentavos = (int) round((float) $pendiente->monto * 100);

            if ($montoCentavos > $saldoCentavos) {
                throw ValidationException::withMessages([
                    'monto' => 'El cobro no puede superar el saldo pendiente.',
                ]);
            }

            $tipoPagoId = DB::table('tipo_pago')
                ->where('tipo_pago', 'Cobro Pendiente')
                ->value('id');

            if ($tipoPagoId === null) {
                throw new LogicException('No está configurado el tipo de pago Cobro Pendiente.');
            }

            if ($caja->id_registro_inicio === null) {
                $caja->update([
                    'id_registro_inicio' => DB::table('registro_pago')->max('id_registro') ?? 0,
                ]);
            }

            DB::table('registro_pago')->insert([
                'monto' => number_format($montoCentavos / 100, 2, '.', ''),
                'fk_tipo_pago' => $tipoPagoId,
                'fecha_pago' => now()->toDateString(),
                'cliente_nombre' => $pendiente->cliente()->value('nombre'),
            ]);

            $saldoRestanteCentavos = $saldoCentavos - $montoCentavos;

            if ($saldoRestanteCentavos === 0) {
                $pendiente->delete();
            } else {
                $pendiente->update([
                    'monto' => number_format($saldoRestanteCentavos / 100, 2, '.', ''),
                ]);
            }

            return $saldoRestanteCentavos;
        });

        $status = $saldoRestanteCentavos === 0
            ? 'Pendiente cobrado por completo.'
            : 'Cobro registrado. Saldo restante: $'.number_format($saldoRestanteCentavos / 100, 2, ',', '.');

        return redirect()->route('pendientes.index')->with('status', $status);
    }

    // Eliminar un pendiente
    public function destroy($id)
    {
        $pendiente = Pendiente::findOrFail($id);
        $pendiente->delete();

        return redirect()->route('pendientes.index')
            ->with('status', 'Registro eliminado correctamente.');
    }

    public function buscarPersona(Request $request)
    {
        if ($request->filled('nombre')) {
            $nombre = trim((string) $request->query('nombre'));
            validator(['nombre' => $nombre], [
                'nombre' => ['required', 'string', 'max:150'],
            ])->validate();

            $clientes = Cliente::where('nombre', $nombre)
                ->get()
                ->filter(fn (Cliente $cliente) => $cliente->nombre === $nombre)
                ->values();

            $clientes->load(['pendientes' => fn ($query) => $query
                ->orderByDesc('fecha_registro')
                ->orderByDesc('id')]);

            return response()->json([
                'coincidencias' => $clientes->map(function (Cliente $cliente): array {
                    $ultimoRegistro = $cliente->pendientes->first();

                    return [
                        'id' => $cliente->id,
                        'nombre' => $cliente->nombre,
                        'dni_ultimos_4' => $cliente->dni_ultimos_4,
                        'ultimo_registro' => $ultimoRegistro ? [
                            'monto' => $ultimoRegistro->monto,
                            'fecha_registro' => $ultimoRegistro->fecha_registro?->format('d/m/Y H:i'),
                        ] : null,
                    ];
                }),
            ]);
        }

        $datos = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
        ]);
        $busqueda = trim((string) ($datos['q'] ?? ''));

        if ($busqueda === '') {
            return response()->json(['resultados' => []]);
        }

        $registros = Pendiente::with('cliente')
            ->whereHas('cliente', function ($query) use ($busqueda): void {
                if (preg_match('/^\d{4}$/', $busqueda)) {
                    $query->where('dni_ultimos_4', $busqueda);
                } else {
                    $query->where('nombre', 'like', '%'.$busqueda.'%');
                }
            })
            ->orderByDesc('fecha_registro')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'resultados' => $registros->map(fn (Pendiente $registro): array => [
                'id' => $registro->id,
                'cliente_id' => $registro->cliente_id,
                'nombre' => $registro->cliente->nombre,
                'dni_ultimos_4' => $registro->cliente->dni_ultimos_4,
                'monto' => $registro->monto,
                'fecha_registro' => $registro->fecha_registro?->format('d/m/Y H:i'),
                // El ID del movimiento define las rutas que usará la interfaz para editarlo o eliminarlo.
                'cobrar_url' => route('pendientes.cobrar', $registro->id),
                'edit_url' => route('pendientes.update', $registro->id),
                'delete_url' => route('pendientes.destroy', $registro->id),
            ]),
        ]);
    }
}
