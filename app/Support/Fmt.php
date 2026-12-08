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

    /** Minuto de una incidencia: ['minute' => 45, 'extra' => 2] -> "45+2'" */
    public static function minute(array $event): string
    {
        return $event['minute'] . ($event['extra'] ? '+' . $event['extra'] : '') . "'";
    }

    /** "Cole Palmer" -> "C. Palmer"; "L. Colwill" se queda igual */
    public static function shortName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));

        if (count($parts) < 2 || str_ends_with($parts[0], '.')) {
            return $name;
        }

        return mb_substr($parts[0], 0, 1) . '. ' . implode(' ', array_slice($parts, 1));
    }
}
