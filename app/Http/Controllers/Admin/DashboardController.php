<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $monthStart = now()->startOfMonth();

        $stats = [
            'buyers' => User::where('role', 'buyer')->count(),
            'buyers_new' => User::where('role', 'buyer')->where('created_at', '>=', now()->subDays(7))->count(),
            'buyers_blocked' => User::where('role', 'buyer')->where('is_active', false)->count(),
            'partners_pending' => Partner::where('status', 'pending')->count(),
            'partners_approved' => Partner::where('status', 'approved')->count(),
            'partners_suspended' => Partner::where('status', 'suspended')->count(),
            'products' => Product::count(),
            'products_hidden' => Product::where('is_active', false)->count(),
            'orders' => Order::count(),
            'orders_awaiting' => Order::where('status', 'awaiting_confirmation')->count(),
            'gmv' => (int) Order::where('status', 'completed')->sum('total'),
            'gmv_month' => (int) Order::where('status', 'completed')->where('completed_at', '>=', $monthStart)->sum('total'),
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
            'pending' => Partner::with('user')->where('status', 'pending')->latest()->take(5)->get(),
            'orders' => Order::with(['user', 'shop'])->latest()->take(6)->get(),
            'logs' => AdminLog::with('admin')->latest()->take(6)->get(),
        ]);
    }
}
