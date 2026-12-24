<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Kosong = belum pernah ditinjau owner (menunggu persetujuan)
            $table->timestamp('disetujui_at')->nullable()->after('is_active');
        });

        // Akun yang sudah punya role dianggap sudah pernah ditinjau owner
        DB::table('users')->whereNotNull('role')->update(['disetujui_at' => now()]);

        // "Guest" lama (aktif tapi tanpa role) dikembalikan ke status menunggu persetujuan
        DB::table('users')->where('is_active', true)->whereNull('role')->update(['is_active' => false]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('disetujui_at');
        });
    }
};