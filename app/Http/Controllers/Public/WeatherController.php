<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\WeatherExplorerRequest;
use App\Models\PopularLocation;
use Illuminate\View\View;

class WeatherController extends Controller
{
    public function __invoke(WeatherExplorerRequest $request): View
    {
        $popularLocations = PopularLocation::query()
            ->orderBy('sort_order')
            ->get();

        return view('pages.public.weather.index', [
            'popularLocations' => $popularLocations,
            'initialAdm4' => $request->resolvedAdm4($popularLocations->first()?->adm4_code),
        ]);
    }
}
