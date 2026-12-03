@php
    $u = auth()->user();
    $p = $u->partner;
    $isAdmin = $u->isAdmin();
    $shop = $p?->type === 'seller' ? $p->shop : null;
    $approvedSeller = $u->role === 'seller' && $p && $p->isApproved() && $shop;

    $badge = 0;
    if ($isAdmin) {
        $badge = \App\Models\Partner::where('status', 'pending')->count();
    } elseif ($approvedSeller) {
        $badge = \App\Models\Order::where('shop_id', $shop->id)->whereIn('status', ['awaiting_confirmation', 'processing'])->count();
    }

    // [route, label, ikon, badge, pola rute aktif]
    $menu = [];
    if ($isAdmin) {
        $menu[] = ['Utama', [
            ['admin.dashboard', 'Ringkasan', 'grid', 0, 'admin.dashboard'],
            ['admin.report', 'Laporan platform', 'chart', 0, 'admin.report'],
            ['admin.banners.index', 'Iklan & banner', 'camera', 0, 'admin.banners.*'],
        ]];
        $menu[] = ['Layanan pelanggan', [
            ['admin.tickets.index', 'Tiket bantuan', 'message', \App\Services\TicketService::openCount(), 'admin.tickets.*'],
            ['chat.index', 'Pantau chat', 'message', 0, 'chat.*'],
            ['admin.users.index', 'Semua pengguna', 'users', 0, 'admin.users.*'],
            ['admin.coupons.index', 'Kupon platform', 'percent', 0, 'admin.coupons.*'],
            ['admin.platform-reviews.index', 'Ulasan platform', 'star', 0, 'admin.platform-reviews.*'],
        ]];
        $menu[] = ['Pengguna', [
            ['admin.buyers.index', 'Pembeli', 'users', 0, 'admin.buyers.*'],
            ['admin.partners.index', 'Mitra', 'briefcase', $badge, 'admin.partners.*'],
        ]];
        $menu[] = ['Katalog', [
            ['admin.products.index', 'Produk', 'package', 0, 'admin.products.*'],
            ['admin.categories.index', 'Kategori', 'layers', 0, 'admin.categories.*'],
            ['admin.reviews.index', 'Ulasan', 'star', 0, 'admin.reviews.*'],
        ]];
        $menu[] = ['Transaksi', [
            ['admin.orders.index', 'Pesanan', 'receipt', 0, 'admin.orders.*'],
            ['admin.payments.index', 'Pembayaran', 'wallet', \App\Models\Order::where('refund_status', 'needed')->count(), 'admin.payments.*'],
            ['admin.complaints.index', 'Komplain', 'shield', \App\Models\Complaint::whereIn('status', ['open', 'disputed'])->count(), 'admin.complaints.*'],
            ['admin.payouts.index', 'Pencairan dana', 'wallet', \App\Models\Payout::where('status', 'requested')->count(), 'admin.payouts.*'],
            ['admin.courier-payouts.index', 'Pencairan kurir', 'truck', \App\Models\CourierPayout::where('status', 'requested')->count(), 'admin.courier-payouts.*'],
            ['admin.commissions.index', 'Komisi', 'percent', 0, 'admin.commissions.*'],
        ]];
        $menu[] = ['Sistem', [
            ['admin.integrations', 'Status integrasi', 'settings', 0, 'admin.integrations'],
            ['admin.logs', 'Log aktivitas', 'clock', 0, 'admin.logs'],
            ['admin.security', 'Log keamanan', 'shield', 0, 'admin.security'],
            ['security.show', 'Keamanan akun', 'shield', 0, 'security.*'],
            ['admin.account', 'Akun saya', 'user', 0, 'admin.account*'],
        ]];
    } else {
        $menu[] = ['Utama', [['partner.dashboard', 'Dashboard', 'grid', 0, 'partner.dashboard']]];
        if ($approvedSeller) {
            $menu[] = ['Penjualan', [
                ['partner.orders.index', 'Pesanan', 'receipt', $badge, 'partner.orders.*'],
                ['partner.products.index', 'Produk saya', 'package', 0, ['partner.products.index', 'partner.products.edit']],
                ['partner.products.create', 'Tambah produk', 'plus', 0, 'partner.products.create'],
                ['partner.complaints.index', 'Komplain', 'shield', \App\Models\Complaint::where('shop_id', $shop->id)->where('status', 'open')->count(), 'partner.complaints.*'],
                ['partner.reviews.index', 'Ulasan pembeli', 'star', 0, 'partner.reviews.*'],
                ['partner.coupons.index', 'Kupon toko', 'percent', 0, 'partner.coupons.*'],
                ['partner.report', 'Laporan penjualan', 'chart', 0, 'partner.report'],
                ['partner.payouts.index', 'Saldo & pencairan', 'wallet', 0, 'partner.payouts.*'],
                ['chat.index', 'Chat pembeli', 'message', \App\Services\ChatService::unread($u), 'chat.*'],
            ]];
        }
        if ($p && $p->isApproved()) {
            if ($p->type === 'seller') {
                $menu[] = ['Jaringan', [
                    ['partner.directory.logistics', 'Mitra logistik', 'truck', 0, 'partner.directory.logistics'],
                ]];
            } elseif ($p->type === 'logistics') {
                $menu[] = ['Pengiriman', [
                    ['chat.index', 'Chat penerima', 'message', \App\Services\ChatService::unread($u), 'chat.*'],
                    ['partner.shipments.index', 'Paket saya', 'truck', \App\Models\Shipment::where('courier_partner_id', $p->id)->whereIn('status', ['ready', 'picked_up', 'in_transit', 'out_for_delivery'])->count(), 'partner.shipments.*'],
                ]];
                $menu[] = ['Layanan', [
                    ['partner.services.index', 'Layanan pengiriman', 'truck', 0, ['partner.services.index', 'partner.services.edit']],
                    ['partner.services.create', 'Tambah layanan', 'plus', 0, 'partner.services.create'],
                ]];
                $menu[] = ['Keuangan', [
                    ['partner.earnings.index', 'Pendapatan & pencairan', 'wallet', 0, 'partner.earnings.*'],
                ]];
            }
        }
        if ($p && $p->isApproved() && $p->type !== 'seller') {
            $menu[] = ['Laporan', [['partner.report.periodic', 'Laporan & pendapatan', 'chart', 0, 'partner.report.periodic']]];
        }
        $pengaturan = [];
        if ($u->role === 'seller') {
            $pengaturan[] = ['partner.shop.edit', 'Profil toko', 'store', 0, 'partner.shop.*'];
        }
        $pengaturan[] = ['partner.profile', 'Akun & profil usaha', 'user', 0, 'partner.profile*'];
        $pengaturan[] = ['platform.reviews', 'Ulasan platform', 'star', 0, 'platform.reviews'];
        $pengaturan[] = ['help.index', 'Pusat bantuan', 'message', \App\Models\Ticket::where('against_user_id', $u->id)->whereNotIn('status', ['resolved', 'closed'])->count(), 'help.*'];
        $pengaturan[] = ['security.show', 'Keamanan akun', 'shield', 0, 'security.*'];
        $menu[] = ['Pengaturan', $pengaturan];
    }

    $roleLabel = $isAdmin ? 'Administrator' : ($p?->type_label ?? 'Mitra');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Lokaloka</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/extra.css') }}?v=6">
</head>
<body class="dash-body">
<div class="dash" id="dash">
    <aside class="dash-side">
        <a class="brand" href="{{ route($u->homeRoute()) }}">
            <span class="logo-mark"><x-icon name="pin" :size="18" /></span><span>Loka<b>loka</b></span>
        </a>

        <div class="dash-role">
            <x-avatar :src="$u->avatar_url" :name="$u->name" :size="38" />
            <div><b>{{ \Illuminate\Support\Str::limit($shop?->name ?? $p?->business_name ?? $u->name, 22) }}</b><span>{{ $roleLabel }}</span></div>
        </div>

        @foreach($menu as [$group, $items])
            <div class="dash-group">{{ $group }}</div>
            @foreach($items as [$route, $label, $icon, $count, $pattern])
                <a class="dash-link {{ request()->routeIs(...(array) $pattern) ? 'active' : '' }}" href="{{ route($route) }}">
                    <x-icon :name="$icon" :size="18" /> {{ $label }}
                    @if($count)<span class="count">{{ $count }}</span>@endif
                </a>
            @endforeach
        @endforeach

        <div class="spacer"></div>
        <form method="POST" action="{{ route('logout') }}" style="margin-top:1rem">@csrf
            <button class="dash-link" type="submit" style="width:100%;background:none;border:0;cursor:pointer;font-family:inherit"><x-icon name="logout" :size="18" /> Keluar</button>
        </form>
    </aside>
    <div class="dash-scrim" onclick="document.getElementById('dash').classList.remove('open')"></div>

    <div class="dash-main">
        <header class="dash-top">
            <button class="dash-toggle" type="button" aria-label="Menu" onclick="document.getElementById('dash').classList.toggle('open')"><x-icon name="menu" :size="20" /></button>
            <div class="who"><span class="nm">{{ $isAdmin ? 'Panel Admin' : 'Pusat Mitra' }}</span></div>
            <div class="right">
                <a class="icon-btn" href="{{ route('notifications.index') }}" aria-label="Notifikasi" title="Notifikasi" style="position:relative">
                    <x-icon name="bell" :size="20" />
                    @if(\App\Services\Notifier::unreadCount() > 0)<span class="count">{{ \App\Services\Notifier::unreadCount() }}</span>@endif
                </a>
                @if($approvedSeller)
                    <a class="btn outline sm" href="{{ route('shop.show', $shop->slug) }}" target="_blank" rel="noopener"><x-icon name="external" :size="14" /> Lihat toko</a>
                @elseif($isAdmin)
                    <a class="btn outline sm" href="{{ route('home') }}" target="_blank" rel="noopener"><x-icon name="external" :size="14" /> Lihat situs</a>
                @endif
                <span class="who"><x-avatar :src="$u->avatar_url" :name="$u->name" :size="32" /><span class="nm">{{ $u->name }}</span></span>
            </div>
        </header>

        <div class="dash-content">
            <x-security-banner />
            @foreach (['success', 'warning', 'error'] as $type)
                @if (session($type))<div class="flash {{ $type }}">{{ session($type) }}</div>@endif
            @endforeach
            @if ($errors->any())
                <div class="flash error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            @php $__panel = $__env->yieldContent('panel'); @endphp
            @if(! request()->routeIs('*.dashboard') && ! str_contains($__panel, 'class="back"'))
                <div style="margin-bottom:1rem"><x-back :href="auth()->user()->role === 'admin' ? route('admin.dashboard') : route('partner.dashboard')" label="Kembali" /></div>
            @endif
            {!! $__panel !!}
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>
