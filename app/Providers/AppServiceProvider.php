<?php

namespace App\Providers;

use App\Contracts\CloudArchiveClient;
use App\Models\Event;
use App\Observers\EventObserver;
use App\Services\OmcCloudArchiveClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CloudArchiveClient::class, OmcCloudArchiveClient::class);
    }

    public function boot(): void
    {
        Event::observe(EventObserver::class);

        RateLimiter::for('crm-login', function (Request $request): array {
            $input = $request->input('email');
            $email = is_string($input) && strlen($input) <= 254 ? Str::lower(trim($input)) : '';
            $ip = $request->ip() ?? 'unknown';

            return [
                Limit::perMinute(5)->by('email-ip:'.hash('sha256', $email.'|'.$ip)),
                Limit::perHour(30)->by('ip:'.$ip),
            ];
        });

        RateLimiter::for('crm-api', function (Request $request): Limit {
            $identity = $request->user()?->getAuthIdentifier() ?? $request->ip() ?? 'unknown';

            return Limit::perMinute(180)->by((string) $identity);
        });

        RateLimiter::for('public-event-registration', function (Request $request): array {
            $ip = $request->ip() ?? 'unknown';
            $limits = [
                Limit::perMinute(12)->by('minute:'.$ip),
                Limit::perHour(120)->by('hour:'.$ip),
            ];

            $email = $request->input('email');
            $eventId = filter_var($request->input('event_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($eventId !== false && is_string($email) && strlen($email) <= 255 && trim($email) !== '') {
                $limits[] = Limit::perMinutes(10, 4)->by('event-email-ip:'.hash('sha256', $eventId.'|'.Str::lower(trim($email)).'|'.$ip));
            }

            return $limits;
        });

        RateLimiter::for('crm-two-factor', fn (Request $request): array => $this->userLimits($request, 8, 30));
        RateLimiter::for('crm-sensitive-mail', fn (Request $request): array => $this->userLimits($request, 20, 240));
        RateLimiter::for('crm-mail-send', function (Request $request): array {
            $limits = $this->userLimits($request, 5, 30);

            // Requests without mailbox permission must not spend its shared capacity.
            if ($request->user()?->canAccessAdminProMail() === true) {
                $limits[] = Limit::perMinute(15)->by('mailbox:minute');
                $limits[] = Limit::perHour(90)->by('mailbox:hour');
            }

            return $limits;
        });
        RateLimiter::for('crm-support-write', fn (Request $request): array => $this->userLimits($request, 12, 60));
    }

    private function userLimits(Request $request, int $perMinute, int $perHour): array
    {
        $userId = $request->user()?->getAuthIdentifier();
        $identity = $userId !== null ? 'user:'.$userId : 'ip:'.($request->ip() ?? 'unknown');

        return [
            Limit::perMinute($perMinute)->by('minute:'.$identity),
            Limit::perHour($perHour)->by('hour:'.$identity),
        ];
    }
}
