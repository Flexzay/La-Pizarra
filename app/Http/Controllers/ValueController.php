<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Odd;
use App\Services\ValueBets;

/** "Valor": apuestas donde la casa paga más que la cuota justa del modelo */
class ValueController extends Controller
{
    public function __invoke(ValueBets $value)
    {
        // Un partido de ejemplo para la calculadora: el próximo con pronóstico, o el último jugado
        $example = Fixture::with(['homeTeam', 'awayTeam', 'prediction'])->has('prediction')
            ->where('kickoff_at', '>=', now())->orderBy('kickoff_at')->first()
            ?? Fixture::with(['homeTeam', 'awayTeam', 'prediction'])->has('prediction')->orderByDesc('kickoff_at')->first();

        return view('value', [
            'rows' => $value->upcoming(),
            'hasOdds' => Odd::exists(),
            'example' => $example,
            'exampleMarkets' => $example ? $value->markets($example) : collect(),
            'minEdge' => ValueBets::MIN_EDGE,
        ]);
    }
}
