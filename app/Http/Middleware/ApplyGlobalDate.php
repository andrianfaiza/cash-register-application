<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
