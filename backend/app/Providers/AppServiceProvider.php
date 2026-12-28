<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();

        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email', ''));

            return [
                Limit::perMinute(10)->by($email.'|'.$request->ip()),
            ];
        });

        // Only saved reports count towards 5 every 10 minutes, so form errors do not lock anyone out.
        // The second limit covers every attempt.
        RateLimiter::for('feedback', function (Request $request) {
            $tooMany = function (Request $request, array $headers) {
                $seconds = (int) ($headers['Retry-After'] ?? 60);
                $minutes = max(1, (int) ceil($seconds / 60));

                return response()->json([
                    'message' => 'You have sent several reports in a short time. Please try again in '
                        .$minutes.' '.Str::plural('minute', $minutes).'.',
                    'retry_after' => $seconds,
                ], 429, $headers);
            };

            return [
                Limit::perMinutes(10, 5)
                    ->by('saved|'.$request->user()->id)
                    ->after(fn ($response) => $response->getStatusCode() === 201)
                    ->response($tooMany),
                Limit::perMinute(20)->by('attempt|'.$request->user()->id)->response($tooMany),
            ];
        });
    }
}
