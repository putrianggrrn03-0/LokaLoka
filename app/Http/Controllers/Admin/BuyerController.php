<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BuyerController extends Controller
{
    /** Hanya akun pembeli yang dikelola di sini; admin dan mitra punya halaman sendiri. */
    private function buyer(User $user): User
    {
        abort_unless($user->isBuyer(), 404);

        return $user;
    }

    public function index(Request $request)
    {
        $query = User::where('role', 'buyer')
            ->withCount('orders')
            ->withSum(['orders as spent' => fn ($o) => $o->where('status', 'completed')], 'total')
            ->latest();

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $status = $request->query('status');
        if ($status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($status === 'diblokir') {
            $query->where('is_active', false);
        }

        return view('admin.buyers.index', [
            'buyers' => $query->paginate(15)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'total' => User::where('role', 'buyer')->count(),
            'blocked' => User::where('role', 'buyer')->where('is_active', false)->count(),
        ]);
    }

    public function show(User $buyer)
    {
        $this->buyer($buyer);

        return view('admin.buyers.show', [
            'buyer' => $buyer,
            'addresses' => $buyer->addresses()->orderByDesc('is_default')->get(),
            'orders' => $buyer->orders()->with(['shop'])->latest()->take(10)->get(),
            'ordersCount' => $buyer->orders()->count(),
            'spent' => (int) $buyer->orders()->where('status', 'completed')->sum('total'),
            'reviews' => $buyer->reviews()->with('product')->latest()->take(5)->get(),
            'reviewsCount' => $buyer->reviews()->count(),
            'wishCount' => $buyer->wishlist()->count(),
            'cartCount' => $buyer->cartItems()->count(),
            'logs' => AdminLog::with('admin')->where('subject_type', 'user')->where('subject_id', $buyer->id)->latest()->take(8)->get(),
        ]);
    }

    public function suspend(Request $request, User $buyer)
    {
        $this->buyer($buyer);

        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);

        $buyer->forceFill(['is_active' => false, 'suspended_reason' => $data['reason']])->save();
        AdminLog::record('buyer.suspend', "Menonaktifkan pembeli {$buyer->name} ({$buyer->email}): {$data['reason']}", 'user', $buyer->id);

        return back()->with('success', "Akun {$buyer->name} dinonaktifkan. Pembeli akan keluar otomatis.");
    }

    public function activate(User $buyer)
    {
        $this->buyer($buyer);

        $buyer->forceFill(['is_active' => true, 'suspended_reason' => null])->save();
        AdminLog::record('buyer.activate', "Mengaktifkan kembali pembeli {$buyer->name} ({$buyer->email})", 'user', $buyer->id);

        return back()->with('success', "Akun {$buyer->name} diaktifkan kembali.");
    }

    /** Buat kata sandi sementara. Ditampilkan sekali saja; admin menyampaikannya ke pembeli. */
    public function resetPassword(User $buyer)
    {
        $this->buyer($buyer);

        $temp = Str::password(12, symbols: false);
        $buyer->update(['password' => $temp]);
        $buyer->setRememberToken(Str::random(60));
        $buyer->save();
        $buyer->rotateSecurityStamp(); // semua sesi lama pembeli berakhir

        AdminLog::record('buyer.password', "Mereset kata sandi pembeli {$buyer->name} ({$buyer->email})", 'user', $buyer->id);

        return back()->with('success', 'Kata sandi sementara dibuat. Salin sekarang, tidak akan ditampilkan lagi.')
            ->with('temp_password', $temp);
    }
}
