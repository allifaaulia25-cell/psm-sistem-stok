<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('voucher', function (Blueprint $table) {
            $table->id();
            $table->string('no_voucher', 50)->unique();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku');
            $table->unsignedInteger('qty');
            $table->json('item')->nullable();               // daftar item, contoh: ["Kain A", "Kain B"]
            $table->date('tanggal_ambil');
            $table->string('nama_pengambil');
            $table->enum('status', ['selesai', 'dibatalkan'])->default('selesai');
            $table->string('alasan_batal')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher');
    }
};