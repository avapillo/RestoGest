<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pendiente extends Model
{
    use HasFactory;

    protected $table = 'pendientes';

    protected $fillable = [
        'nombre',
        'monto',
        'cliente_id',
        'fecha_registro',
        'fk_id_pedido',
        'fk_id_mesa',
    ];

    protected function casts(): array
    {
        return [
            'fecha_registro' => 'datetime',
            'monto' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesas::class, 'fk_id_mesa', 'id_mesa');
    }
}
