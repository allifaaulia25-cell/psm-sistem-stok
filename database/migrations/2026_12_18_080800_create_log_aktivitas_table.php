<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Pengelompokan log: tab di halaman Log Aktivitas
            $table->string('kategori', 30)->default('audit');   // audit, keamanan, error, performa, job, integrasi, bisnis, infra
            $table->string('level', 10)->default('info');       // info, warning, error, critical
            $table->string('event', 100)->nullable();           // contoh: login_failed, slow_query
            $table->string('request_id', 40)->nullable();       // untuk melacak satu kejadian lintas log

            $table->string('modul', 50);
            $table->string('tipe', 50)->nullable();
            $table->enum('aksi', ['create', 'update', 'delete'])->nullable(); // kosong untuk log non-audit
            $table->unsignedBigInteger('objek_id')->nullable();
            $table->string('referensi')->nullable();
            $table->date('tgl_transaksi')->nullable();
            $table->string('keterangan');

            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->json('konteks')->nullable();                // request ID, durasi, query, dan data teknis lain

            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['modul', 'created_at']);
            $table->index(['kategori', 'created_at']);
            $table->index('tipe');
            $table->index('level');
            $table->index('request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};