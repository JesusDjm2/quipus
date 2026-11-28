<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de colores Ascher y sus componentes RGB (tabla catalogo_colores).
 */
class CatalogoColor extends Model
{
    protected $connection = 'quipu';
    protected $table = 'catalogo_colores';
    protected $primaryKey = 'codigo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $casts = [
        'r' => 'float',
        'g' => 'float',
        'b' => 'float',
    ];
}
