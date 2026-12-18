<?php

namespace App\Providers;

use App\Models\DocumentActivity;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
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
        // Super Admin melewati semua pemeriksaan permission
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });

        // Audit log aktivitas autentikasi
        Event::listen(Login::class, function (Login $event) {
            DocumentActivity::create([
                'document_type' => 'Auth',
                'document_id' => 0,
                'event' => 'login',
                'description' => 'Masuk panel',
                'user_id' => $event->user->id,
            ]);
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                DocumentActivity::create([
                    'document_type' => 'Auth',
                    'document_id' => 0,
                    'event' => 'logout',
                    'description' => 'Keluar panel',
                    'user_id' => $event->user->id,
                ]);
            }
        });

        Event::listen(Failed::class, function (Failed $event) {
            DocumentActivity::create([
                'document_type' => 'Auth',
                'document_id' => 0,
                'event' => 'login_failed',
                'description' => 'Percobaan login gagal: ' . ($event->credentials['email'] ?? '-'),
                'user_id' => null,
            ]);
        });
    }
}
