<?php

namespace App\Providers;

use App\Models\LoginHistory;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class LoginAuditProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // 1. Auditoría de Logins Exitosos
        Event::listen(static function (Login $event): void {
            LoginHistory::create([
                'user_id' => $event->user?->id,
                'email_attempted' => $event->user?->email,
                'event' => 'successful',
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        });

        // 1. Auditoría de Intentos Fallidos
        Event::listen(static function (Failed $event): void {
            $attemptedEmail = $event->user?->email
                ?? $event->credentials['email']
                ?? request()?->input('email')
                ?? current($event->credentials)
                ?? 'desconocido';
            LoginHistory::create([
                'user_id' => $event->user?->getAuthIdentifier(), // Devuelve null seguro si no hay usuario
                'email_attempted' => $attemptedEmail,
                'event' => 'failed',
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        });

        // 2. Auditoría de Cierres de Sesión (Logouts)
        Event::listen(static function (Logout $event): void {
            LoginHistory::create([
                'user_id' => $event->user?->getAuthIdentifier(),
                'email_attempted' => $event->user?->email ?? 'sesión_caducada_o_invitado',
                'event' => 'logout',
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        });
    }
}
