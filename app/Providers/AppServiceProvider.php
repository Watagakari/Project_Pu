<?php

namespace App\Providers;

use App\Contracts\WhatsAppProvider;
use App\Services\N8nWhatsAppProvider;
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
        $this->app->bind(WhatsAppProvider::class, N8nWhatsAppProvider::class);
    }

    public function boot(): void
    {
        // Aplikasi ini hanya berbahasa Indonesia, apa pun isi APP_LOCALE.
        $this->app->setLocale('id');

        Model::preventLazyLoading($this->app->runningUnitTests());

        Password::defaults(fn () => Password::min(8)->max(72)->mixedCase()->numbers());

        // Batas chat menjaga beban server sekaligus biaya AI.
        RateLimiter::for('chat', fn (Request $r) => [
            Limit::perMinute(20)->by('menit:'.$this->identitasChat($r)),
            Limit::perDay(300)->by('hari:'.$this->identitasChat($r)),
        ]);
        RateLimiter::for('akun', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->ip()));
    }

    private function identitasChat(Request $request): string
    {
        return $request->user('sanctum')?->id_user
            ? 'user:'.$request->user('sanctum')->id_user
            : 'guest:'.hash('sha256', (string) $request->header('X-Guest-Token').$request->ip());
    }
}
