<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Realtime
{
    private static bool $menunggu = false;

    /**
     * Beri tahu server Node bahwa ada data berubah.
     * Di request web: dikirim sekali saja setelah request selesai.
     * Di console/queue worker: dikirim langsung.
     */
    public static function stokBerubah(): void
    {
        if (app()->runningInConsole()) {
            self::kirim();
            return;
        }

        if (self::$menunggu) {
            return;
        }

        self::$menunggu = true;

        app()->terminating(function () {
            self::$menunggu = false;
            self::kirim();
        });
    }

    private static function kirim(): void
    {
        try {
            Http::withHeaders(['X-Realtime-Key' => config('services.realtime.key')])
                ->timeout(2)
                ->post(rtrim(config('services.realtime.url'), '/') . '/notify');
        } catch (\Throwable $e) {
            Log::warning('Realtime notify gagal: ' . $e->getMessage());
        }
    }
}