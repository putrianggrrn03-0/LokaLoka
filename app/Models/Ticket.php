<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    public const CATEGORIES = [
        'sistem' => 'Kendala sistem / aplikasi',
        'pesanan' => 'Kendala pesanan',
        'pengiriman' => 'Kendala pengiriman / kurir',
        'pembayaran' => 'Kendala pembayaran / dana',
        'akun' => 'Kendala akun',
        'lainnya' => 'Lainnya',
    ];

    /** status => [label, kelas badge] */
    public const STATUS = [
        'open' => ['Baru', 'pending'],
        'in_progress' => ['Diproses admin', 'info'],
        'waiting' => ['Menunggu tanggapan', 'pending'],
        'resolved' => ['Selesai', 'approved'],
        'closed' => ['Ditutup', 'rejected'],
    ];

    public const PRIORITY = ['low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Tinggi', 'urgent' => 'Mendesak'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime', 'last_activity_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function against(): BelongsTo
    {
        return $this->belongsTo(User::class, 'against_user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, ['resolved', 'closed'], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return self::STATUS[$this->status][1] ?? '';
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function getPriorityLabelAttribute(): string
    {
        return self::PRIORITY[$this->priority] ?? $this->priority;
    }
}
