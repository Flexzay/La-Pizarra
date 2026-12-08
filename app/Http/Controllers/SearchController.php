<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Models\Team;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('search', [
            'q' => $q,
            'teams' => $q === '' ? collect() : Team::where('name', 'like', "%{$q}%")->orderBy('name')->limit(30)->get(),
            'leagues' => $q === '' ? collect() : League::where('name', 'like', "%{$q}%")->orWhere('country', 'like', "%{$q}%")->orderBy('name')->get(),
        ]);
    }
}
