<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\Partner;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    public function index(Request $request)
    {
        $query = Partner::with(['user', 'shop'])->latest();

        $status = $request->query('status', 'pending');
        if (array_key_exists($status, Partner::STATUS)) {
            $query->where('status', $status);
        }

        $type = $request->query('tipe');
        if ($type && array_key_exists($type, Partner::TYPES)) {
            $query->where('type', $type);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('business_name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        return view('admin.partners.index', [
            'partners' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'type' => $type,
            'search' => $search,
            'counts' => Partner::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Partner $partner)
    {
        $partner->load(['user', 'shop']);
        $shop = $partner->shop;

        $orders = $shop ? Order::where('shop_id', $shop->id) : null;

        return view('admin.partners.show', [
            'partner' => $partner,
            'shop' => $shop,
            'productsCount' => $shop ? $shop->products()->count() : 0,
            'ordersCount' => $orders ? (clone $orders)->count() : 0,
            'revenue' => $orders ? (int) (clone $orders)->where('status', 'completed')->sum('total') : 0,
            'rating' => $shop ? (float) $shop->reviews()->avg('rating') : 0,
            'ratingCount' => $shop ? $shop->reviews()->count() : 0,
            'recentOrders' => $orders ? (clone $orders)->with('user')->latest()->take(5)->get() : collect(),
            'logs' => AdminLog::with('admin')->where('subject_type', 'partner')->where('subject_id', $partner->id)->latest()->take(8)->get(),
        ]);
    }

    public function approve(Partner $partner)
    {
        if ($partner->status === 'approved') {
            return back()->with('error', 'Mitra ini sudah disetujui.');
        }

        if (config('lokaloka.security.require_verified_email') && ! $partner->user->hasVerifiedEmail()) {
            return back()->with('error', 'Email mitra ini belum diverifikasi (OTP). Minta mitra memasukkan kode 6 digit dulu sebelum disetujui.');
        }

        $partner->update(['status' => 'approved', 'review_note' => null, 'reviewed_at' => now()]);
        \App\Services\Notifier::to($partner->user, 'Akun mitra disetujui', 'Selamat! Akun "'.$partner->business_name.'" kini aktif.', route('partner.dashboard', [], false), 'partner');
        AdminLog::record('partner.approve', "Menyetujui mitra {$partner->business_name}", 'partner', $partner->id);

        return back()->with('success', "Mitra \"{$partner->business_name}\" disetujui.");
    }

    public function reject(Request $request, Partner $partner)
    {
        if ($partner->status !== 'pending') {
            return back()->with('error', 'Hanya pendaftaran yang menunggu verifikasi yang bisa ditolak.');
        }

        $data = $request->validate(['review_note' => ['required', 'string', 'max:500']], [
            'review_note.required' => 'Tulis alasan penolakan agar mitra bisa memperbaiki datanya.',
        ]);

        $partner->update(['status' => 'rejected', 'review_note' => $data['review_note'], 'reviewed_at' => now()]);
        \App\Services\Notifier::to($partner->user, 'Pendaftaran mitra ditolak', $data['review_note'], route('partner.dashboard', [], false), 'partner');
        AdminLog::record('partner.reject', "Menolak mitra {$partner->business_name}: {$data['review_note']}", 'partner', $partner->id);

        return back()->with('success', "Mitra \"{$partner->business_name}\" ditolak.");
    }

    /** Tangguhkan mitra aktif: toko dan produknya otomatis hilang dari katalog dan tidak bisa menerima pesanan baru. */
    public function suspend(Request $request, Partner $partner)
    {
        if ($partner->status !== 'approved') {
            return back()->with('error', 'Hanya mitra yang sudah disetujui yang bisa ditangguhkan.');
        }

        $data = $request->validate(['review_note' => ['required', 'string', 'max:500']], [
            'review_note.required' => 'Tulis alasan penangguhan.',
        ]);

        $partner->update(['status' => 'suspended', 'review_note' => $data['review_note'], 'reviewed_at' => now()]);
        \App\Services\Notifier::to($partner->user, 'Akun mitra ditangguhkan', $data['review_note'], route('partner.dashboard', [], false), 'partner');
        AdminLog::record('partner.suspend', "Menangguhkan mitra {$partner->business_name}: {$data['review_note']}", 'partner', $partner->id);

        return back()->with('success', "Mitra \"{$partner->business_name}\" ditangguhkan dan disembunyikan dari katalog.");
    }

    public function reactivate(Partner $partner)
    {
        if ($partner->status !== 'suspended') {
            return back()->with('error', 'Mitra ini tidak sedang ditangguhkan.');
        }

        $partner->update(['status' => 'approved', 'review_note' => null, 'reviewed_at' => now()]);
        \App\Services\Notifier::to($partner->user, 'Akun mitra diaktifkan kembali', 'Toko dan fitur mitra Anda aktif lagi.', route('partner.dashboard', [], false), 'partner');
        AdminLog::record('partner.reactivate', "Mengaktifkan kembali mitra {$partner->business_name}", 'partner', $partner->id);

        return back()->with('success', "Mitra \"{$partner->business_name}\" aktif kembali.");
    }
}
