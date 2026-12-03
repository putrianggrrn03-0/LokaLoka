<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\LogisticsService;
use Illuminate\Http\Request;

/** Direktori: penjual mencari mitra logistik. */
class DirectoryController extends Controller
{
    public function logistics(Request $request)
    {
        $query = LogisticsService::visible()->with('partner')->orderBy('price_per_kg');

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(fn ($w) => $w->where('coverage', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%")
                ->orWhereHas('partner', fn ($p) => $p->where('business_name', 'like', "%{$q}%")->orWhere('city', 'like', "%{$q}%")));
        }

        return view('partner.directory.logistics', ['services' => $query->paginate(12)->withQueryString(), 'search' => $q]);
    }
}
