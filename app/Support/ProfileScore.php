<?php

namespace App\Support;

use App\Models\Shop;
use App\Models\User;

/** Skor kelengkapan profil: persentase + daftar yang masih kurang (dengan tautan). */
class ProfileScore
{
    private static function make(array $items): array
    {
        $done = array_filter($items, fn ($i) => $i[1]);
        $todo = array_values(array_filter($items, fn ($i) => ! $i[1]));

        return [
            'percent' => $items ? (int) round(count($done) / count($items) * 100) : 100,
            'todo' => array_map(fn ($i) => ['label' => $i[0], 'href' => $i[2] ?? null], $todo),
            'total' => count($items),
            'done' => count($done),
        ];
    }

    /** Pembeli. */
    public static function buyer(User $u): array
    {
        return self::make([
            ['Foto profil', (bool) $u->avatar_path, route('account.profile')],
            ['Nomor telepon', filled($u->phone), route('account.profile')],
            ['Kota', filled($u->city), route('account.profile')],
            ['Tanggal lahir', (bool) $u->birth_date, route('account.profile')],
            ['Jenis kelamin', filled($u->gender), route('account.profile')],
            ['Email terverifikasi', (bool) $u->email_verified_at, route('security.show')],
            ['Alamat pengiriman', $u->addresses()->exists(), route('addresses.index')],
        ]);
    }

    /** Toko mitra. */
    public static function shop(Shop $s): array
    {
        return self::make([
            ['Logo toko', (bool) $s->logo_path, route('partner.shop.edit')],
            ['Banner toko', (bool) $s->banner_path, route('partner.shop.edit')],
            ['Slogan toko', filled($s->tagline), route('partner.shop.edit')],
            ['Deskripsi toko', filled($s->description), route('partner.shop.edit')],
            ['Alamat lengkap', filled($s->address), route('partner.shop.edit')],
            ['Jam operasional', filled($s->opening_hours), route('partner.shop.edit')],
            ['Kontak (WhatsApp / Instagram)', filled($s->whatsapp) || filled($s->instagram), route('partner.shop.edit')],
            ['Rekening pencairan', $s->hasBankInfo(), route('partner.shop.edit')],
            ['Minimal 1 produk', $s->products()->exists(), route('partner.products.create')],
        ]);
    }

    /** Admin / mitra non-toko. */
    public static function account(User $u, ?string $editRoute = null): array
    {
        return self::make([
            ['Foto profil', (bool) $u->avatar_path, $editRoute],
            ['Nomor telepon', filled($u->phone), $editRoute],
            ['Email terverifikasi', (bool) $u->email_verified_at, route('security.show')],
            ['Verifikasi dua langkah', (bool) $u->two_factor_confirmed_at, route('security.show')],
        ]);
    }
}
