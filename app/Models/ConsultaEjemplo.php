<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Consultas SQL oficiales de ejemplo incluidas en el dataset (tabla consultas_ejemplo).
 */
class ConsultaEjemplo extends Model
{
    protected $connection = 'quipu';
    protected $table = 'consultas_ejemplo';
    protected $primaryKey = 'titulo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
}
