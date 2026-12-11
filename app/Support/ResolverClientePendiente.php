<?php

namespace App\Support;

use App\Models\Cliente;
use Illuminate\Validation\ValidationException;

class ResolverClientePendiente
{
    public function resolver(?int $clienteId, string $nombre, ?string $dniUltimos4): Cliente
    {
        $nombre = trim($nombre);
        $dniUltimos4 = $dniUltimos4 !== null ? trim($dniUltimos4) : null;
        $dniUltimos4 = $dniUltimos4 === '' ? null : $dniUltimos4;

        if ($clienteId !== null) {
            $cliente = Cliente::query()->lockForUpdate()->findOrFail($clienteId);

            if ($cliente->nombre !== $nombre) {
                throw ValidationException::withMessages([
                    'nombre' => 'El nombre no coincide con el cliente seleccionado.',
                ]);
            }

            return $cliente;
        }

        $coincidencias = Cliente::query()->where('nombre', $nombre);

        if ($dniUltimos4 !== null) {
            $cliente = (clone $coincidencias)
                ->where('dni_ultimos_4', $dniUltimos4)
                ->first();

            return $cliente ?? Cliente::create([
                'nombre' => $nombre,
                'dni_ultimos_4' => $dniUltimos4,
            ]);
        }

        $clientes = $coincidencias->get();
        if ($clientes->count() === 1 && $clientes->first()->dni_ultimos_4 === null) {
            return $clientes->first();
        }

        if ($clientes->isNotEmpty()) {
            throw ValidationException::withMessages([
                'dni_ultimos_4' => 'Ese nombre ya está registrado. Ingresá los últimos 4 dígitos del DNI para identificar al cliente.',
            ]);
        }

        return Cliente::create([
            'nombre' => $nombre,
            'dni_ultimos_4' => null,
        ]);
    }
}
