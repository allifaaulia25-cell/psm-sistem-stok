<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenyesuaianStok extends Model
{
    protected $table = 'penyesuaian_stok';

    protected $fillable = [
        'bahan_baku_id', 'jenis', 'qty', 'stok_fisik',
        'tanggal', 'keterangan', 'dicatat_oleh',
    ];

    protected $casts = ['tanggal' => 'date'];

    public function bahanBaku()
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}