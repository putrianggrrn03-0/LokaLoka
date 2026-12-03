<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Review;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data DEMO fiktif untuk pengembangan. Semua toko, produk, dan harga di sini
 * hanya contoh dan bukan data usaha sebenarnya. Hapus sebelum produksi.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin Lokaloka',
            'email' => 'admin@lokaloka.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $buyer = User::create([
            'name' => 'Pembeli Demo',
            'email' => 'pembeli@lokaloka.test',
            'password' => 'password123',
            'role' => 'buyer',
            'city' => 'Medan',
        ]);

        $categories = [];
        foreach ([
            'makanan' => ['Makanan & Oleh-oleh', 'Camilan, bumbu, dan oleh-oleh khas daerah'],
            'minuman' => ['Minuman', 'Kopi, teh, dan minuman olahan lokal'],
            'kriya' => ['Kriya & Handmade', 'Anyaman, ukiran, dan kerajinan tangan'],
            'fashion' => ['Fashion & Tekstil', 'Tenun, batik, dan aksesori'],
            'pertanian' => ['Pertanian & Bahan Baku', 'Hasil bumi dan bahan baku produksi'],
            'herbal' => ['Kecantikan & Herbal', 'Perawatan tubuh dan ramuan alami'],
            'rumah' => ['Rumah Tangga', 'Perlengkapan dapur dan dekorasi rumah'],
        ] as $slug => [$name, $desc]) {
            $categories[$slug] = Category::create(['name' => $name, 'slug' => $slug, 'description' => $desc]);
        }

        $shops = [
            [
                'email' => 'dairi@lokaloka.test', 'owner' => 'Mitra Demo Dairi',
                'name' => 'Kedai Aroma Dairi', 'city' => 'Sidikalang',
                'tagline' => 'Kopi dataran tinggi, disangrai dalam batch kecil.',
                'description' => 'Kedai sangrai kecil yang bekerja sama dengan petani kopi di dataran tinggi Dairi.',
                'products' => [
                    ['cat' => 'minuman', 'name' => 'Kopi Arabika Dairi 200 gr', 'price' => 68000, 'ws' => [58000, 10], 'stock' => 40, 'unit' => 'pack', 'w' => 200,
                        'desc' => 'Biji kopi arabika sangrai medium dengan aroma cokelat dan rempah ringan.',
                        'story' => 'Dipetik merah oleh petani kebun keluarga, dijemur di para-para, lalu disangrai dalam batch kecil setiap minggu.'],
                    ['cat' => 'minuman', 'name' => 'Kopi Robusta Gilingan Kasar 250 gr', 'price' => 45000, 'ws' => [38000, 12], 'stock' => 55, 'unit' => 'pack', 'w' => 250,
                        'desc' => 'Robusta pekat untuk kopi tubruk atau susu, digiling kasar siap seduh.',
                        'story' => 'Resep sangrai diturunkan dari kedai kopi pertama keluarga pemilik.'],
                    ['cat' => 'pertanian', 'name' => 'Gula Aren Cetak 500 gr', 'price' => 32000, 'ws' => null, 'stock' => 30, 'unit' => 'pack', 'w' => 500,
                        'desc' => 'Gula aren cetak tanpa pemutih, cocok untuk minuman dan kue tradisional.',
                        'story' => 'Dimasak perlahan dari nira segar oleh kelompok penyadap setempat.'],
                ],
            ],
            [
                'email' => 'siantar@lokaloka.test', 'owner' => 'Mitra Demo Siantar',
                'name' => 'Rumah Tenun Siantar', 'city' => 'Pematangsiantar',
                'tagline' => 'Tenun tangan dengan motif geometris kontemporer.',
                'description' => 'Studio tenun kecil yang memproduksi syal dan tas dari benang katun pewarna alami.',
                'products' => [
                    ['cat' => 'fashion', 'name' => 'Syal Tenun Tangan Motif Geometris', 'price' => 185000, 'ws' => [160000, 6], 'stock' => 18, 'unit' => 'pcs', 'w' => 220,
                        'desc' => 'Syal katun tenun tangan, hangat dan ringan, tersedia warna tanah.',
                        'story' => 'Satu syal membutuhkan dua hari menenun di alat tenun bukan mesin.'],
                    ['cat' => 'fashion', 'name' => 'Tote Bag Tenun Lapis Kanvas', 'price' => 125000, 'ws' => null, 'stock' => 22, 'unit' => 'pcs', 'w' => 350,
                        'desc' => 'Tote bag harian dengan panel tenun dan lapisan kanvas kuat.',
                        'story' => 'Sisa benang tenun dipakai ulang jadi panel warna-warni.'],
                    ['cat' => 'rumah', 'name' => 'Taplak Meja Tenun 120x120', 'price' => 210000, 'ws' => null, 'stock' => 9, 'unit' => 'pcs', 'w' => 400,
                        'desc' => 'Taplak meja tenun dengan tepi rumbai, ukuran 120x120 cm.',
                        'story' => 'Dirancang agar warnanya kian lembut setiap kali dicuci.'],
                ],
            ],
            [
                'email' => 'medan@lokaloka.test', 'owner' => 'Mitra Demo Medan',
                'name' => 'Dapur Medan Rasa', 'city' => 'Medan',
                'tagline' => 'Camilan rumahan untuk oleh-oleh dan teman kerja.',
                'description' => 'Dapur rumahan yang membuat camilan dan sambal dalam kemasan kedap udara.',
                'products' => [
                    ['cat' => 'makanan', 'name' => 'Sambal Teri Kacang 180 gr', 'price' => 38000, 'ws' => [32000, 12], 'stock' => 60, 'unit' => 'botol', 'w' => 180,
                        'desc' => 'Sambal teri medan dengan kacang tanah sangrai, pedas gurih tahan lama.',
                        'story' => 'Resep keluarga yang awalnya dibuat untuk bekal anak kuliah merantau.'],
                    ['cat' => 'makanan', 'name' => 'Bolu Gulung Pandan', 'price' => 55000, 'ws' => null, 'stock' => 25, 'unit' => 'box', 'w' => 450,
                        'desc' => 'Bolu gulung lembut beraroma pandan dengan selai kaya.',
                        'story' => 'Dipanggang pagi hari setiap pesanan, tanpa pengawet.'],
                    ['cat' => 'makanan', 'name' => 'Keripik Singkong Balado 250 gr', 'price' => 27000, 'ws' => [22000, 20], 'stock' => 80, 'unit' => 'pack', 'w' => 250,
                        'desc' => 'Keripik singkong renyah berbumbu balado manis pedas.',
                        'story' => 'Singkong dipasok dari petani mitra, diiris tipis dan digoreng bertahap.'],
                ],
            ],
            [
                'email' => 'simalungun@lokaloka.test', 'owner' => 'Mitra Demo Simalungun',
                'name' => 'Kriya Simalungun', 'city' => 'Pematang Raya',
                'tagline' => 'Anyaman natural untuk rumah yang hangat.',
                'description' => 'Kelompok pengrajin anyaman pandan dan bambu dari desa-desa sekitar Simalungun.',
                'products' => [
                    ['cat' => 'kriya', 'name' => 'Keranjang Anyaman Pandan Sedang', 'price' => 95000, 'ws' => [80000, 8], 'stock' => 28, 'unit' => 'pcs', 'w' => 300,
                        'desc' => 'Keranjang serbaguna anyaman pandan, cocok untuk penyimpanan dan dekorasi.',
                        'story' => 'Dianyam oleh ibu-ibu pengrajin di sela waktu setelah panen.'],
                    ['cat' => 'rumah', 'name' => 'Tatakan Bambu Set 4', 'price' => 48000, 'ws' => null, 'stock' => 35, 'unit' => 'set', 'w' => 260,
                        'desc' => 'Set empat tatakan gelas dari bambu yang dihaluskan dan dilapis food-safe.',
                        'story' => 'Memanfaatkan sisa bambu produksi agar tidak ada yang terbuang.'],
                    ['cat' => 'herbal', 'name' => 'Sabun Serai Batang 100 gr', 'price' => 24000, 'ws' => [19000, 15], 'stock' => 50, 'unit' => 'pcs', 'w' => 100,
                        'desc' => 'Sabun batang berbahan minyak nabati dengan aroma serai segar.',
                        'story' => 'Serai diambil dari kebun pengrajin sendiri, dibuat dalam batch kecil.'],
                ],
            ],
        ];

        $demoShops = [];
        $demoProducts = [];

        foreach ($shops as $s) {
            $user = User::create([
                'name' => $s['owner'], 'email' => $s['email'], 'password' => 'password123',
                'role' => 'seller', 'phone' => '081200000000', 'city' => $s['city'],
            ]);

            $partner = Partner::create([
                'user_id' => $user->id, 'type' => 'seller', 'business_name' => $s['name'],
                'contact_phone' => '081200000000', 'city' => $s['city'],
                'description' => $s['description'], 'status' => 'approved', 'reviewed_at' => now(),
            ]);

            $shop = Shop::create([
                'partner_id' => $partner->id, 'name' => $s['name'],
                'slug' => Str::slug($s['name']), 'tagline' => $s['tagline'],
                'description' => $s['description'], 'city' => $s['city'],
                // Rekening FIKTIF untuk demo. Seller asli mengisi sendiri di Profil Toko.
                'bank_name' => 'Bank Demo', 'bank_account' => '1234567890', 'bank_holder' => $s['owner'],
                'shipping_cost' => 15000,
            ]);
            $demoShops[$s['email']] = $shop;

            foreach ($s['products'] as $p) {
                $demoProducts[$s['email']][] = Product::create([
                    'shop_id' => $shop->id,
                    'category_id' => $categories[$p['cat']]->id,
                    'name' => $p['name'],
                    'slug' => Str::slug($p['name']).'-'.Str::lower(Str::random(5)),
                    'description' => $p['desc'],
                    'story' => $p['story'],
                    'price' => $p['price'],
                    'wholesale_price' => $p['ws'][0] ?? null,
                    'min_wholesale_qty' => $p['ws'][1] ?? null,
                    'stock' => $p['stock'],
                    'unit' => $p['unit'],
                    'weight_grams' => $p['w'],
                    'origin_city' => $s['city'],
                    'is_active' => true,
                ]);
            }
        }

        // Satu mitra "menunggu verifikasi" agar alur persetujuan admin bisa dicoba.
        $pending = User::create([
            'name' => 'Calon Seller Demo', 'email' => 'calon@lokaloka.test', 'password' => 'password123',
            'role' => 'seller', 'phone' => '081311111111', 'city' => 'Medan',
        ]);
        $pendingPartner = Partner::create([
            'user_id' => $pending->id, 'type' => 'seller', 'business_name' => 'Roti Rumahan Bu Demo',
            'contact_phone' => '081311111111', 'city' => 'Medan',
            'description' => 'Roti dan kue kering rumahan.', 'status' => 'pending',
        ]);
        Shop::create([
            'partner_id' => $pendingPartner->id, 'name' => 'Roti Rumahan Bu Demo',
            'slug' => 'roti-rumahan-bu-demo', 'description' => 'Roti dan kue kering rumahan.', 'city' => 'Medan',
        ]);

        // Demo: toko pertama melayani COD.
        Shop::orderBy('id')->first()?->update(['cod_enabled' => true]);

        // Demo mitra logistik (fiktif).
        $mk = function (string $role, string $email, string $biz, string $city, string $province = 'Sumatera Utara') {
            $u = User::create(['name' => $biz.' (demo)', 'email' => $email, 'password' => 'password123', 'role' => $role, 'phone' => '0812'.random_int(10000000, 99999999), 'city' => $city]);

            return Partner::create(['user_id' => $u->id, 'type' => $role, 'business_name' => $biz, 'contact_phone' => $u->phone, 'city' => $city,
                'province' => $province, 'description' => 'Mitra demo.', 'status' => 'approved', 'reviewed_at' => now()]);
        };
        $logi = $mk('logistics', 'logistik@lokaloka.test', 'Kurir Dataran Tinggi', 'Medan');

        \App\Models\LogisticsService::create(['partner_id' => $logi->id, 'name' => 'Reguler Sumut', 'coverage' => 'Medan, Pematangsiantar, Dairi, Simalungun', 'price_per_kg' => 9000, 'min_charge' => 12000, 'eta_min' => 1, 'eta_max' => 3, 'description' => 'Tarif demo.']);

        // Demo moderasi admin: satu pembeli dinonaktifkan dan satu mitra ditangguhkan.
        User::create([
            'name' => 'Pembeli Diblokir Demo', 'email' => 'diblokir@lokaloka.test', 'password' => 'password123',
            'role' => 'buyer', 'phone' => '081322222222', 'city' => 'Medan',
            'is_active' => false, 'suspended_reason' => 'Contoh akun yang dinonaktifkan (demo).',
        ]);
        $susp = User::create([
            'name' => 'Seller Ditangguhkan Demo', 'email' => 'tangguh@lokaloka.test', 'password' => 'password123',
            'role' => 'seller', 'phone' => '081333333333', 'city' => 'Medan',
        ]);
        $suspPartner = Partner::create([
            'user_id' => $susp->id, 'type' => 'seller', 'business_name' => 'Toko Ditangguhkan Demo',
            'contact_phone' => '081333333333', 'city' => 'Medan',
            'description' => 'Contoh mitra yang ditangguhkan.', 'status' => 'suspended',
            'review_note' => 'Contoh penangguhan (demo).',
        ]);
        Shop::create([
            'partner_id' => $suspPartner->id, 'name' => 'Toko Ditangguhkan Demo',
            'slug' => 'toko-ditangguhkan-demo', 'description' => 'Contoh mitra yang ditangguhkan.', 'city' => 'Medan',
        ]);

        // ---------- Pesanan & ulasan DEMO (fiktif) ----------
        $address = Address::create([
            'user_id' => $buyer->id, 'label' => 'Rumah', 'recipient_name' => 'Pembeli Demo',
            'phone' => '081234567890', 'province' => 'Sumatera Utara', 'city' => 'Medan',
            'address' => 'Jl. Contoh No. 1, Kec. Medan Baru', 'postal_code' => '20154', 'is_default' => true,
        ]);

        // Pesanan selesai + ulasan (supaya rating dan laporan terisi)
        $o1 = $this->makeOrder($buyer, $address, $demoShops['dairi@lokaloka.test'], [[$demoProducts['dairi@lokaloka.test'][0], 2]], 'completed', 12);
        $this->review($buyer, $o1, 5, 'Aromanya harum dan segar. Pengiriman cepat dan kemasan rapi.');

        $o2 = $this->makeOrder($buyer, $address, $demoShops['medan@lokaloka.test'], [[$demoProducts['medan@lokaloka.test'][0], 3], [$demoProducts['medan@lokaloka.test'][2], 1]], 'completed', 20);
        $this->review($buyer, $o2, 4, 'Sambalnya enak dan pedasnya pas. Keripik agak cepat habis.');

        // Dua pesanan selesai dibayar lewat gateway, agar saldo & pencairan penjual bisa dicoba.
        $o1->update(['payment_method' => 'gateway']);
        $o2->update(['payment_method' => 'gateway']);

        // Pesanan di berbagai tahap
        $this->makeOrder($buyer, $address, $demoShops['medan@lokaloka.test'], [[$demoProducts['medan@lokaloka.test'][1], 1]], 'shipped', 3);
        $this->makeOrder($buyer, $address, $demoShops['simalungun@lokaloka.test'], [[$demoProducts['simalungun@lokaloka.test'][0], 1]], 'processing', 2);
        $this->makeOrder($buyer, $address, $demoShops['siantar@lokaloka.test'], [[$demoProducts['siantar@lokaloka.test'][0], 1]], 'pending_payment', 0);

        // Varian demo (produk pertama toko Medan) + kupon contoh
        $vp = $demoProducts['medan@lokaloka.test'][0];
        foreach ([['Kemasan 250 gram', 1.0, 20], ['Kemasan 500 gram', 1.8, 15], ['Kemasan 1 kg', 3.3, 10]] as $i => [$name, $mult, $stock]) {
            $vp->variants()->create(['name' => $name, 'price' => (int) (round($vp->price * $mult / 500) * 500), 'stock' => $stock, 'is_active' => true, 'sort' => $i]);
        }
        $vp->syncFromVariants();

        \App\Models\Coupon::create(['code' => 'LOKAL10', 'title' => 'Diskon 10% belanja produk lokal', 'scope' => 'platform', 'type' => 'percent', 'value' => 10, 'max_discount' => 20000, 'min_subtotal' => 50000, 'per_user_limit' => 1, 'is_active' => true]);
        \App\Models\Coupon::create(['code' => 'GRATISONGKIR', 'title' => 'Gratis ongkir', 'scope' => 'platform', 'type' => 'free_shipping', 'value' => 0, 'max_discount' => 15000, 'min_subtotal' => 75000, 'per_user_limit' => 2, 'is_active' => true]);
        \App\Models\Coupon::create(['code' => 'TOKOMEDAN5K', 'title' => 'Potongan Rp 5.000 dari toko', 'scope' => 'shop', 'shop_id' => $demoShops['medan@lokaloka.test']->id, 'type' => 'fixed', 'value' => 5000, 'min_subtotal' => 30000, 'per_user_limit' => 3, 'is_active' => true]);

        // Akun demo dianggap sudah terverifikasi emailnya.
        User::query()->update(['email_verified_at' => now()]);
    }

    /** Buat pesanan demo dengan status tertentu (tanpa mengurangi stok). */
    private function makeOrder(User $buyer, Address $address, Shop $shop, array $lines, string $status, int $daysAgo): Order
    {
        $subtotal = 0;
        foreach ($lines as [$product, $qty]) {
            $subtotal += $product->priceFor($qty) * $qty;
        }

        $created = now()->subDays($daysAgo);
        $extra = match ($status) {
            'processing' => ['paid_at' => $created->copy()->addHours(3)],
            'shipped' => ['paid_at' => $created->copy()->addHours(3), 'shipped_at' => $created->copy()->addDay(), 'courier' => 'Kurir Demo', 'tracking_number' => 'DEMO0001234'],
            'completed' => ['paid_at' => $created->copy()->addHours(3), 'shipped_at' => $created->copy()->addDay(), 'completed_at' => $created->copy()->addDays(4), 'courier' => 'Kurir Demo', 'tracking_number' => 'DEMO0005678'],
            default => [],
        };

        $order = Order::create(array_merge([
            'code' => 'LKL-'.$created->format('ymd').'-'.Str::upper(Str::random(5)),
            'user_id' => $buyer->id, 'shop_id' => $shop->id, 'status' => $status,
            'recipient_name' => $address->recipient_name, 'recipient_phone' => $address->phone,
            'ship_province' => $address->province, 'ship_city' => $address->city,
            'ship_address' => $address->address, 'ship_postal' => $address->postal_code,
            'subtotal' => $subtotal, 'shipping_cost' => $shop->shipping_cost,
            'total' => $subtotal + $shop->shipping_cost,
            'commission_rate' => 5, 'commission_amount' => (int) round($subtotal * 0.05),
            'expires_at' => $status === 'pending_payment' ? now()->addHours(24) : null,
            'created_at' => $created, 'updated_at' => $created,
        ], $extra));

        foreach ($lines as [$product, $qty]) {
            $unit = $product->priceFor($qty);
            $order->items()->create([
                'product_id' => $product->id, 'product_name' => $product->name, 'image_path' => $product->image_path,
                'unit_price' => $unit, 'qty' => $qty, 'subtotal' => $unit * $qty,
            ]);
        }

        return $order;
    }

    private function review(User $buyer, Order $order, int $rating, string $comment): void
    {
        $item = $order->items()->first();
        Review::create([
            'user_id' => $buyer->id, 'product_id' => $item->product_id, 'order_id' => $order->id,
            'rating' => $rating, 'comment' => $comment,
        ]);
    }
}
