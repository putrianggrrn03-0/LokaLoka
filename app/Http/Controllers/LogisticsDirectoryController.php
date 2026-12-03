<?php

namespace App\Http\Controllers;

use App\Models\LogisticsService;
use Illuminate\Http\Request;

/** Direktori publik mitra logistik yang sudah disetujui. */
class LogisticsDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $query = LogisticsService::visible()->with('partner')->orderBy('price_per_kg');

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(fn ($w) => $w->where('coverage', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"));
        }

        return view('logistics', ['services' => $query->paginate(12)->withQueryString(), 'search' => $q]);
    }
}
