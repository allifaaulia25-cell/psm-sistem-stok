<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    protected $fillable = [
        'user_id', 'modul', 'tipe', 'aksi', 'objek_id', 'referensi', 'tgl_transaksi',
        'keterangan', 'data_lama', 'data_baru', 'ip',
    ];

    protected $casts = [
        'data_lama' => 'array',
        'data_baru' => 'array',
        'tgl_transaksi' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}