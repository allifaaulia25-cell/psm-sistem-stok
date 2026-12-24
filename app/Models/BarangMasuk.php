<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangMasuk extends Model
{
    protected $table = 'barang_masuk';

    protected $fillable = [
        'bahan_baku_id', 'tanggal_datang', 'qty',
        'no_surat_jalan', 'catatan', 'dicatat_oleh',
    ];

    protected $casts = ['tanggal_datang' => 'date'];

    public function bahanBaku()
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
