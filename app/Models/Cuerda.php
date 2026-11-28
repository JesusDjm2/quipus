<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Representa una cuerda colgante registrada en el corpus (tabla cuerdas).
 */
class Cuerda extends Model
{
    protected $connection = 'quipu';
    protected $table = 'cuerdas';
    protected $primaryKey = 'cuerda_uid';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $casts = [
        'posicion' => 'integer',
        'valor' => 'integer',
        'n_nudos' => 'integer',
        'grupo_ordinal' => 'integer',
        'longitud_cm' => 'float',
        'posicion_cm' => 'float',
    ];

    public function quipu(): BelongsTo
    {
        return $this->belongsTo(Quipu::class, 'codigo_qu', 'codigo_qu');
    }
}
