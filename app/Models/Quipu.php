<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Representa un quipu del corpus (tabla quipus).
 */
class Quipu extends Model
{
    protected $connection = 'quipu';
    protected $table = 'quipus';
    protected $primaryKey = 'codigo_qu';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $casts = [
        'ordinal' => 'integer',
        'cuerdas_colgantes' => 'integer',
    ];

    public function cuerdas(): HasMany
    {
        return $this->hasMany(Cuerda::class, 'codigo_qu', 'codigo_qu');
    }
}
