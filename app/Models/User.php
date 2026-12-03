<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use Notifiable; // dibutuhkan email reset kata sandi

    public const PARTNER_ROLES = ['seller', 'logistics'];

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'city', 'avatar_path', 'is_active', 'suspended_reason', 'birth_date', 'gender'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery', 'security_stamp', 'email_code'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'email_code_expires_at' => 'datetime',
            'email_code_sent_at' => 'datetime',
            'birth_date' => 'date',
            'last_login_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        // Setiap akun baru otomatis mendapat kode anti-phishing dan stempel sesi.
        static::creating(function (User $user) {
            $user->antiphishing_code = $user->antiphishing_code ?: self::newAntiphishingCode();
            $user->security_stamp = $user->security_stamp ?: Str::random(32);
        });
    }

    public static function newAntiphishingCode(): string
    {
        $w = ['BIRU', 'KOPI', 'RENDANG', 'ULOS', 'DANAU', 'TOBA', 'SIRIH', 'KELAPA', 'JERUK', 'LADA', 'ANGSA', 'MERAK', 'LAUT', 'BUKIT', 'BUNGA', 'PADI'];

        return $w[random_int(0, count($w) - 1)].'-'.$w[random_int(0, count($w) - 1)].'-'.random_int(10, 99);
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && ! empty($this->two_factor_secret);
    }

    /** Mengakhiri semua sesi lain (dan token "ingat saya"). Mengembalikan stempel baru untuk sesi saat ini. */
    public function rotateSecurityStamp(): string
    {
        $stamp = Str::random(32);
        $this->forceFill(['security_stamp' => $stamp, 'remember_token' => Str::random(60)])->save();

        return $stamp;
    }

    public function partner(): HasOne
    {
        return $this->hasOne(Partner::class);
    }

    public function shop(): HasOneThrough
    {
        return $this->hasOneThrough(Shop::class, Partner::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    /**
     * Nama yang ditampilkan ke orang lain: mitra penjual memakai nama toko, mitra logistik memakai nama usaha
     * (bukan nama asli pemilik). Pengguna lain memakai nama akun.
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(function () {
            if ($this->role === 'seller') {
                return $this->partner?->shop?->name ?: ($this->partner?->business_name ?: $this->name);
            }
            if ($this->role === 'logistics') {
                return $this->partner?->business_name ?: $this->name;
            }

            return $this->name;
        });
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function () {
            // Mitra penjual tampil dengan logo tokonya (kalau ada); yang lain memakai foto profil pribadi.
            if ($this->role === 'seller') {
                $logo = $this->partner?->shop?->logo_path;
                if ($logo) {
                    return asset('storage/'.$logo);
                }
            }

            return $this->avatar_path ? asset('storage/'.$this->avatar_path) : null;
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isBuyer(): bool
    {
        return $this->role === 'buyer';
    }

    public function isPartner(): bool
    {
        return in_array($this->role, self::PARTNER_ROLES, true);
    }

    public function homeRoute(): string
    {
        return match (true) {
            $this->isAdmin() => 'admin.dashboard',
            $this->isPartner() => 'partner.dashboard',
            default => 'home',
        };
    }
}
