<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'type', 'email', 'ip', 'device', 'user_agent', 'detail', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public const TYPES = [
        'login_ok' => ['Masuk berhasil', 'approved'],
        'login_failed' => ['Gagal masuk', 'rejected'],
        'login_locked' => ['Akun dikunci sementara', 'rejected'],
        'login_blocked' => ['Masuk ditolak (nonaktif)', 'rejected'],
        '2fa_failed' => ['Kode 2FA salah', 'rejected'],
        '2fa_enabled' => ['2FA diaktifkan', 'approved'],
        '2fa_disabled' => ['2FA dinonaktifkan', 'pending'],
        '2fa_reset' => ['2FA direset admin', 'pending'],
        'password_changed' => ['Kata sandi diubah', 'pending'],
        'password_reset' => ['Kata sandi diatur ulang', 'pending'],
        'sessions_revoked' => ['Perangkat lain dikeluarkan', 'pending'],
        'email_verified' => ['Email diverifikasi', 'approved'],
        'webhook_bad_signature' => ['Webhook dengan tanda tangan palsu', 'rejected'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getLabelAttribute(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function getClassAttribute(): string
    {
        return self::TYPES[$this->type][1] ?? 'pending';
    }
}
