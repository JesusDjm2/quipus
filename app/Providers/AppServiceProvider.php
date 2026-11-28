<?php

namespace App\Providers;

use App\Support\QuipuCompatLayer;
use Illuminate\Database\Events\ConnectionEstablished;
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
        // La base extensa del concurso usa otro esquema: se monta una capa de
        // compatibilidad temporal cada vez que se abre la conexión `quipu`.
        Event::listen(ConnectionEstablished::class, static function (ConnectionEstablished $event): void {
            if ($event->connectionName === QuipuCompatLayer::CONNECTION) {
                QuipuCompatLayer::install($event->connection->getPdo());
            }
        });
    }
}
