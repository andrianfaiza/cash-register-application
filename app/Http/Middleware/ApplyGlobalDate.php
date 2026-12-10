<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApplyGlobalDate
{
    /**
     * Resolve the globally selected date from the query string, session, or today.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Schema::hasTable('settings')) {
            $userId = Auth::id();
            $cacheKey = $userId ? "app_settings_{$userId}" : 'app_settings_guest';
            $setting = Cache::rememberForever($cacheKey, function () use ($userId): Setting {
                if ($userId) {
                    return Setting::query()->firstOrCreate(['user_id' => $userId]);
                }

                return Setting::query()->whereNull('user_id')->firstOrCreate([]);
            });

            View::share('appSettings', $setting);
            app()->setLocale($setting->bahasa ?? 'id');
            Carbon::setLocale($setting->bahasa ?? 'id');
        }

        $date = $request->session()->get('global_date');

        $candidate = $request->input('date');

        if (is_string($candidate) && $candidate !== '') {
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', $candidate);

                if ($parsed !== false && $parsed->format('Y-m-d') === $candidate) {
                    $date = $parsed->toDateString();
                    $request->session()->put('global_date', $date);
                }
            } catch (Throwable) {
                // Invalid input is ignored so the session/default date stays active.
            }
        }

        if (! is_string($date) || $date === '') {
            $date = Carbon::today()->toDateString();
            $request->session()->put('global_date', $date);
        }

        $request->attributes->set('global_date', $date);
        View::share('globalDate', $date);

        return $next($request);
    }
}
