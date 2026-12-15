<?php

namespace App\Providers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Use custom models so SoftDeletes works
        config(['permission.models.role' => Role::class]);
        config(['permission.models.permission' => Permission::class]);

        ResetPassword::createUrlUsing(function ($user, string $token) {
            $frontendUrl = rtrim(config('app.frontend_url', 'https://ema-coffee.drogatech.com'), '/');
            return $frontendUrl . '/reset-password?token=' . $token . '&email=' . urlencode($user->email);
        });
    }
}
