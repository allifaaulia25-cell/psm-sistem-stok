<?php

namespace App\Providers;

use App\Support\PencatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class LogAktivitasServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $peta = ['created' => 'create', 'updated' => 'update', 'deleted' => 'delete'];

        foreach ($peta as $event => $aksi) {
            Event::listen("eloquent.{$event}: *", function (string $nama, array $payload) use ($aksi) {
                $model = $payload[0] ?? null;

                if ($model instanceof Model) {
                    PencatatLog::catat($aksi, $model);
                }
            });
        }
    }
}