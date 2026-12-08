<?php

namespace App\Support;

/** Formatos para mostrar números en las vistas */
class Fmt
{
    /** 0.734 -> "73%" */
    public static function pct(?float $p): string
    {
        return $p === null ? '—' : round($p * 100) . '%';
    }

    /** Cuota justa (decimal) = 1 / probabilidad. 0.5 -> "2.00" */
    public static function odds(?float $p): string
    {
        return ($p === null || $p <= 0.001) ? '—' : number_format(1 / $p, 2);
    }

    public static function dec(?float $value, int $decimals = 1): string
    {
        return $value === null ? '—' : number_format($value, $decimals);
    }

    public static function line(float $line): string
    {
        return number_format($line, 1);
    }
}
