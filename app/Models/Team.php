<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    protected $guarded = [];

    public function initials(): string
    {
        return $this->short_name ?: mb_strtoupper(mb_substr($this->name, 0, 3));
    }
}
