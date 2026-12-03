<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\LogisticsService;
use Illuminate\Http\Request;

/** Mitra logistik: layanan dan tarif yang tampil di direktori publik. */
class LogisticsServiceController extends Controller
{
    private function partnerId(): int
    {
        return (int) auth()->user()->partner->id;
    }

    private function own(LogisticsService $service): LogisticsService
    {
        abort_unless($service->partner_id === $this->partnerId(), 404);

        return $service;
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', new \App\Rules\NoLinks],
            'coverage' => ['nullable', 'string', 'max:1000', new \App\Rules\NoLinks],
            'price_per_kg' => ['required', 'integer', 'min:0', 'max:10000000'],
            'min_charge' => ['required', 'integer', 'min:0', 'max:10000000'],
            'eta_min' => ['required', 'integer', 'min:0', 'max:60'],
            'eta_max' => ['required', 'integer', 'min:0', 'max:60', 'gte:eta_min'],
            'description' => ['nullable', 'string', 'max:2000', new \App\Rules\NoLinks],
        ];
    }

    public function index()
    {
        return view('partner.services.index', [
            'items' => LogisticsService::where('partner_id', $this->partnerId())->latest()->paginate(12),
        ]);
    }

    public function create()
    {
        return view('partner.services.form', ['item' => new LogisticsService(['eta_min' => 1, 'eta_max' => 3, 'price_per_kg' => 0, 'min_charge' => 0, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        LogisticsService::create($request->validate($this->rules()) + ['partner_id' => $this->partnerId(), 'is_active' => $request->boolean('is_active', true)]);

        return redirect()->route('partner.services.index')->with('success', 'Layanan ditambahkan.');
    }

    public function edit(LogisticsService $service)
    {
        return view('partner.services.form', ['item' => $this->own($service)]);
    }

    public function update(Request $request, LogisticsService $service)
    {
        $this->own($service)->update($request->validate($this->rules()) + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('partner.services.index')->with('success', 'Layanan diperbarui.');
    }

    public function destroy(LogisticsService $service)
    {
        $this->own($service)->delete();

        return redirect()->route('partner.services.index')->with('success', 'Layanan dihapus.');
    }
}
