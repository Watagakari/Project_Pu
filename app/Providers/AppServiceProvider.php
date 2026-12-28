<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Aplikasi ini hanya berbahasa Indonesia, apa pun isi APP_LOCALE.
        $this->app->setLocale('id');

        Model::preventLazyLoading($this->app->runningUnitTests());

        Password::defaults(fn () => Password::min(8)->max(72)->mixedCase()->numbers());

        // Batas chat menjaga beban server sekaligus biaya AI.
        RateLimiter::for('chat', fn (Request $r) => [
            Limit::perMinute(20)->by('menit:'.$r->user()?->id_user),
            Limit::perDay(300)->by('hari:'.$r->user()?->id_user),
        ]);
        RateLimiter::for('akun', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
    }
}
