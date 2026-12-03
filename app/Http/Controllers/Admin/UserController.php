<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\SecurityEvent;
use App\Models\Shipment;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserNote;
use Illuminate\Http\Request;

/** Direktori semua pengguna + profil lengkap untuk pemantauan dan layanan pelanggan. Setiap akses data pribadi dicatat. */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('peran', '');
        $state = (string) $request->query('status', '');

        $users = User::where('role', '!=', 'admin')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('city', 'like', "%{$q}%")))
            ->when($role !== '', fn ($w) => $w->where('role', $role))
            ->when($state === 'aktif', fn ($w) => $w->where('is_active', true))
            ->when($state === 'nonaktif', fn ($w) => $w->where('is_active', false))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'search' => $q, 'role' => $role, 'state' => $state]);
    }

    public function show(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 403, 'Data admin tidak ditampilkan di sini.');

        AdminLog::record('pii.view', "Membuka data lengkap {$user->name} ({$user->email})", 'user', $user->id);

        $user->load(['partner.shop', 'addresses']);
        $partner = $user->partner;
        $shop = $partner?->shop;

        $buyerOrders = Order::where('user_id', $user->id);
        $shopOrders = $shop ? Order::where('shop_id', $shop->id) : null;
        $courierShipments = $partner && $partner->type === 'logistics' ? Shipment::where('courier_partner_id', $partner->id) : null;

        return view('admin.users.show', [
            'u' => $user, 'partner' => $partner, 'shop' => $shop,
            'buyer' => [
                'count' => (clone $buyerOrders)->count(),
                'spent' => (int) (clone $buyerOrders)->where('status', 'completed')->sum('total'),
                'recent' => (clone $buyerOrders)->with('shipment')->latest()->take(8)->get(),
            ],
            'seller' => $shopOrders ? [
                'count' => (clone $shopOrders)->count(),
                'revenue' => (int) (clone $shopOrders)->where('status', 'completed')->sum('subtotal'),
                'recent' => (clone $shopOrders)->with('user')->latest()->take(8)->get(),
            ] : null,
            'courier' => $courierShipments ? [
                'count' => (clone $courierShipments)->count(),
                'delivered' => (clone $courierShipments)->where('status', 'delivered')->count(),
                'failed' => (clone $courierShipments)->whereIn('status', ['failed', 'returned'])->count(),
                'recent' => (clone $courierShipments)->with('order')->latest()->take(8)->get(),
            ] : null,
            'tickets' => Ticket::where('user_id', $user->id)->orWhere('against_user_id', $user->id)->latest('last_activity_at')->take(8)->get(),
            'chatCount' => Conversation::where('buyer_id', $user->id)->orWhere('other_id', $user->id)->count(),
            'events' => SecurityEvent::where('user_id', $user->id)->latest('created_at')->latest('id')->take(10)->get(),
            'notes' => UserNote::with('admin')->where('user_id', $user->id)->latest()->get(),
        ]);
    }

    public function addNote(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 403);
        $data = $request->validate(['body' => ['required', 'string', 'min:3', 'max:1500']]);

        UserNote::create(['user_id' => $user->id, 'admin_id' => $request->user()->id, 'body' => trim($data['body'])]);
        AdminLog::record('user.note', "Menambah catatan internal untuk {$user->name}", 'user', $user->id);

        return back()->with('success', 'Catatan disimpan (hanya terlihat admin).');
    }

    public function deleteNote(UserNote $note)
    {
        $note->delete();

        return back()->with('success', 'Catatan dihapus.');
    }
}
