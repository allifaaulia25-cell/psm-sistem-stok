<?php

namespace App\Models;

use App\Models\BahanBaku;
use Illuminate\Database\Eloquent\Model;

class Kualitas extends Model
{
    protected $table = 'kualitas';

    protected $fillable = ['kode', 'keterangan', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function bahanBaku() 
    {
        return $this->hasMany(BahanBaku::class, 'kualitas_id');
    }
}
