<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BahanBaku extends Model
{
    protected $table = 'bahan_baku';

    protected $fillable = [
        'supplier_id', 'kualitas_id', 'kode_barang',
        'panjang', 'lebar', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    protected array $logKecuali = [
        'uuid', 'total_masuk', 'total_keluar', 'total_awal',
        'total_rusak', 'total_kurang', 'total_lebih',
    ];

    protected static function booted(): void
    {
        static::creating(function (BahanBaku $bahan) {
            $bahan->uuid ??= (string) Str::uuid();
        });
    }

    public function labelLog(): string
    {
        return "bahan baku {$this->kode_barang} ({$this->panjang} × {$this->lebar})";
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function kualitas()
    {
        return $this->belongsTo(Kualitas::class, 'kualitas_id');
    }

    public function barangMasuk()
    {
        return $this->hasMany(BarangMasuk::class, 'bahan_baku_id');
    }

    public function voucher()
    {
        return $this->hasMany(Voucher::class, 'bahan_baku_id');
    }

    public function penyesuaianStok()
    {
        return $this->hasMany(PenyesuaianStok::class, 'bahan_baku_id');
    }

    protected static function totalStok(): array
    {
        $jenis = fn (string $nilai) => fn ($q) => $q->where('jenis', $nilai);

        return [
            'barangMasuk as total_masuk',
            'voucher as total_keluar' => fn ($q) => $q->where('status', 'selesai'),
            'penyesuaianStok as total_awal' => $jenis('stok_awal'),
            'penyesuaianStok as total_rusak' => $jenis('rusak'),
            'penyesuaianStok as total_kurang' => $jenis('selisih_kurang'),
            'penyesuaianStok as total_lebih' => $jenis('selisih_lebih'),
        ];
    }

    public function scopeDenganStok(Builder $query): void
    {
        $query->withSum(static::totalStok(), 'qty');
    }

    public function getStokAttribute(): int
    {
        if (! array_key_exists('total_masuk', $this->attributes)) {
            $this->loadSum(static::totalStok(), 'qty');
        }

        return (int) $this->total_awal
            + (int) $this->total_masuk
            - (int) $this->total_keluar
            - (int) $this->total_rusak
            - (int) $this->total_kurang
            + (int) $this->total_lebih;
    }
}