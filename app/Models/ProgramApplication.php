<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramApplication extends Model
{
    public const STATUS = ['submitted' => 'Diajukan', 'accepted' => 'Diterima', 'declined' => 'Ditolak'];

    protected $guarded = [];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return ['submitted' => 'pending', 'accepted' => 'approved', 'declined' => 'rejected'][$this->status] ?? '';
    }
}
