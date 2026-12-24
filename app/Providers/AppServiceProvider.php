<?php

namespace App\Providers;

use App\Support\Realtime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen('eloquent.*', function (string $event, array $data) {
            if (! preg_match('/^eloquent\.(created|updated|deleted|restored): /', $event)) {
                return;
            }

            $model = $data[0] ?? null;
            if (! $model instanceof Model) {
                return;
            }

            // abaikan update yang hanya mengubah remember_token (terjadi saat login)
            if (str_starts_with($event, 'eloquent.updated')
                && collect($model->getChanges())->except(['remember_token', 'updated_at'])->isEmpty()) {
                return;
            }

            Realtime::stokBerubah();
        });
    }
}