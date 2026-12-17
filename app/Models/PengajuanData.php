<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanData extends Model
{
    protected $table = 'pengajuan_data';
    protected $fillable = ['pengajuan_id', 'key', 'value', 'perlu_revisi', 'catatan_revisi'];
    protected function casts(): array
    {
        return [
            'perlu_revisi' => 'boolean',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }
}