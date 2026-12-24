<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $table = 'voucher';

    protected $fillable = [
        'no_voucher',
        'bahan_baku_id',
        'qty',
        'item',
        'tanggal_ambil',
        'nama_pengambil',
        'status',
        'alasan_batal',
        'catatan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal_ambil' => 'date',
        'item' => 'array',
    ];

    public function labelLog(): string
    {
        return "voucher {$this->no_voucher}";
    }

    public function bahanBaku()
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}