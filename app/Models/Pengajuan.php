<?php

namespace App\Models;

use App\Models\Notifikasi;
use App\StatusPengajuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pengajuan extends Model
{
    protected $fillable = [
        'kode_tiket',
        'mahasiswa_id',
        'jenis_surat_id',
        'template_surat_id',
        'status',
        'catatan_revisi',
        'alasan_tolak',
        'diajukan_at',
        'nomor_antrian',
        'antrian_tanggal',
        'dibuka_at',
        'foto_bukti_pengambilan'
    ];

    protected function casts(): array
    {
        return [
            'status' => \App\StatusPengajuan::class,
            'diajukan_at' => 'datetime',
            'nomor_antrian' => 'integer',
            'antrian_tanggal' => 'date',
            'dibuka_at' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }
    public function jenisSurat(): BelongsTo
    {
        return $this->belongsTo(JenisSurat::class);
    }
    public function templateSurat(): BelongsTo
    {
        return $this->belongsTo(TemplateSurat::class);
    }
    public function anggotas(): HasMany
    {
        return $this->hasMany(PengajuanAnggota::class);
    }
    public function data(): HasMany
    {
        return $this->hasMany(PengajuanData::class);
    }
    public function lampirans(): HasMany
    {
        return $this->hasMany(Lampiran::class);
    }
    public function surat(): HasOne
    {
        return $this->hasOne(Surat::class);
    }

    public function riwayats(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class)->orderBy('created_at');
    }

    // Isian dinamis jadi array: ['nama_lokasi' => 'SMA 1', ...]
    public function dataArray(): array
    {
        return $this->data->pluck('value', 'key')->all();
    }

    // Label nomor antrian untuk tampilan semua role.
    // Data lama/draft yang belum punya nomor antrian menampilkan kode tiket.
    public function labelAntrian(): string
    {
        if ($this->nomor_antrian && $this->antrian_tanggal) {
            return 'Antrian ' . str_pad($this->nomor_antrian, 3, '0', STR_PAD_LEFT)
                . ' · ' . $this->antrian_tanggal->format('d/m/Y');
        }

        return $this->kode_tiket;
    }

    // URL foto bukti pengambilan untuk tampilan operator dan mahasiswa.
    // Null bila operator menyelesaikan penyerahan tanpa foto.
    public function urlFotoBuktiPengambilan(): ?string
    {
        return $this->foto_bukti_pengambilan
            ? asset('storage/' . $this->foto_bukti_pengambilan)
            : null;
    }

    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function scopeSudahDitandatangani(Builder $query): Builder
    {
        return $query->where('status', StatusPengajuan::Ditandatangani)
            ->whereHas('surat', function (Builder $q) {
                $q->whereIn('status_ttd', ['sudah', 'ditandatangani'])
                    ->orWhereNotNull('ditandatangani_at');
            });
    }

    public function isSudahDitandatangani(): bool
    {
        if ($this->status !== StatusPengajuan::Ditandatangani || ! $this->surat) {
            return false;
        }

        return in_array($this->surat->status_ttd, ['sudah', 'ditandatangani'], true)
            || $this->surat->ditandatangani_at !== null;
    }
}