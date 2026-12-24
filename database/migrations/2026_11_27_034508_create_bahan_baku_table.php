<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bahan_baku', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->foreignId('kualitas_id')->constrained('kualitas');
            $table->string('kode_barang', 50);
            $table->unsignedSmallInteger('panjang');
            $table->unsignedSmallInteger('lebar');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(
                ['supplier_id', 'kualitas_id', 'panjang', 'lebar'],
                'bahan_baku_unik'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan_baku');
    }
};