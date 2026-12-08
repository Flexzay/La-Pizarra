<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cuota de una casa de apuestas para un mercado de un partido */
class Odd extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['odd' => 'float'];
    }
}
