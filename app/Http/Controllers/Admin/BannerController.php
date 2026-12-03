<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Banner;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BannerController extends Controller
{
    public function index(Request $request)
    {
        $placement = array_key_exists((string) $request->query('posisi'), Banner::PLACEMENTS) ? (string) $request->query('posisi') : null;

        return view('admin.banners.index', [
            'banners' => Banner::when($placement, fn ($q) => $q->where('placement', $placement))
                ->orderBy('placement')->orderBy('sort_order')->orderByDesc('id')->get(),
            'placement' => $placement,
            'counts' => Banner::selectRaw('placement, count(*) as c')->groupBy('placement')->pluck('c', 'placement'),
        ]);
    }

    public function create(Request $request)
    {
        $banner = new Banner(['placement' => $request->query('posisi', 'hero'), 'is_active' => true, 'sort_order' => 0]);

        return view('admin.banners.form', ['banner' => $banner]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $data['image_path'] = Uploads::replace($request->file('image'), null, 'banners');
        $banner = Banner::create($data);
        AdminLog::record('banner.create', 'Menambah banner "'.($banner->title ?: '#'.$banner->id).'" ('.$banner->placement.')', Banner::class, $banner->id);

        return redirect()->route('admin.banners.index')->with('success', 'Banner ditambahkan.');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.form', ['banner' => $banner]);
    }

    public function update(Request $request, Banner $banner)
    {
        $data = $this->validated($request, false);
        $data['image_path'] = Uploads::replace($request->file('image'), $banner->image_path, 'banners');
        $banner->update($data);
        AdminLog::record('banner.update', 'Mengubah banner "'.($banner->title ?: '#'.$banner->id).'"', Banner::class, $banner->id);

        return redirect()->route('admin.banners.index')->with('success', 'Banner diperbarui.');
    }

    public function toggle(Banner $banner)
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', $banner->is_active ? 'Banner diaktifkan.' : 'Banner dinonaktifkan.');
    }

    public function destroy(Banner $banner)
    {
        Storage::disk('public')->delete($banner->image_path);
        AdminLog::record('banner.delete', 'Menghapus banner "'.($banner->title ?: '#'.$banner->id).'"', Banner::class, $banner->id);
        $banner->delete();

        return redirect()->route('admin.banners.index')->with('success', 'Banner dihapus.');
    }

    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'placement' => ['required', Rule::in(array_keys(Banner::PLACEMENTS))],
            'title' => ['nullable', 'string', 'max:80'],
            'subtitle' => ['nullable', 'string', 'max:140'],
            'cta_label' => ['nullable', 'string', 'max:30'],
            'badge' => ['nullable', 'string', 'max:24'],
            'link_url' => ['nullable', 'string', 'max:300', function ($attr, $value, $fail) {
                if ($value && ! Banner::safeLink($value)) {
                    $fail('Tautan harus diawali "/" (halaman Lokaloka) atau "https://".');
                }
            }],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'image' => [$creating ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'image.required' => 'Foto banner wajib diunggah.',
            'image.max' => 'Ukuran foto maksimal 4 MB.',
            'ends_at.after_or_equal' => 'Tanggal berakhir harus setelah tanggal mulai.',
        ]);

        unset($data['image']);
        $data['link_url'] = Banner::safeLink($data['link_url'] ?? null);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
