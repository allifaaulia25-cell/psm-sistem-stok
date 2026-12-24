<?php

namespace App\Models;

use App\Models\BahanBaku;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Override;

class Supplier extends Model
{
    protected $table = 'suppliers';

    protected $fillable = ['kode', 'nama', 'nama_kontak', 'telepon', 'alamat', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (Supplier $supplier) {
            $supplier->uuid ??= (string) Str::uuid();
        });
    }

    public function labelLog(): string
    {
        return "supplier {$this->kode} - {$this->nama}";
    }

    public function bahanBaku()
    {
        return $this->hasMany(BahanBaku::class, 'supplier_id');
    }

    #[Override]
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}