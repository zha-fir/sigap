<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LayananHarian extends Model
{
    protected $fillable = [
        'tanggal', 'kuota', 'status_kehadiran', 'catatan_izin',
        'izin_sampai', 'dibuka_at', 'operator_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kuota' => 'integer',
            'izin_sampai' => 'date',
            'dibuka_at' => 'datetime',
        ];
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}