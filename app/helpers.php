<?php

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

if (! function_exists('get_app_settings')) {
    function get_app_settings(): Setting
    {
        $shared = view()->shared('appSettings');

        if ($shared instanceof Setting) {
            return $shared;
        }

        $userId = Auth::id();

        if ($userId) {
            return Setting::query()->firstOrCreate(['user_id' => $userId]);
        }

        return Setting::query()->whereNull('user_id')->firstOrCreate([]);
    }
}

if (! function_exists('currency_symbol')) {
    function currency_symbol(): string
    {
        $settings = get_app_settings();

        return ($settings->mata_uang ?? 'idr') === 'usd' ? '$' : 'Rp';
    }
}

if (! function_exists('format_currency')) {
    function format_currency(int|float|null $amount, bool $withSymbol = true): string
    {
        if ($amount === null) {
            $amount = 0;
        }

        $settings = get_app_settings();
        $isUsd = ($settings->mata_uang ?? 'idr') === 'usd';

        $isNegative = $amount < 0;
        $absAmount = abs($amount);

        if ($isUsd) {
            $formatted = number_format($absAmount, 0, '.', ',');
            $symbol = '$';
        } else {
            $formatted = number_format($absAmount, 0, ',', '.');
            $symbol = 'Rp';
        }

        $prefix = $isNegative ? '-' : '';
        if (! $withSymbol) {
            return $prefix.$formatted;
        }

        return $prefix.$symbol.' '.$formatted;
    }
}

if (! function_exists('format_app_date')) {
    function format_app_date(mixed $date, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }

        $carbonDate = $date instanceof Carbon ? $date : Carbon::parse($date);
        $settings = get_app_settings();
        $formatType = $settings->format_tanggal ?? 'dd/mm/yyyy';

        if ($formatType === 'yyyy-mm-dd') {
            $format = $withTime ? 'Y-m-d H:i' : 'Y-m-d';
        } else {
            $format = $withTime ? 'd/m/Y H:i' : 'd/m/Y';
        }

        return $carbonDate->format($format);
    }
}

if (! function_exists('format_date_human')) {
    function format_date_human(mixed $date): string
    {
        if (! $date) {
            return '-';
        }

        $carbonDate = $date instanceof Carbon ? $date : Carbon::parse($date);
        $settings = get_app_settings();
        $lang = $settings->bahasa ?? 'id';

        $carbonDate->locale($lang);

        return $carbonDate->translatedFormat('j F Y');
    }
}

if (! function_exists('transaction_status_label')) {
    /**
     * Localized label for a transaction status value stored in the database.
     */
    function transaction_status_label(?string $status): string
    {
        $isEnglish = (get_app_settings()->bahasa ?? 'id') === 'en';

        return match ($status) {
            'Sukses' => $isEnglish ? 'Success' : 'Sukses',
            'Pending' => 'Pending',
            'Gagal' => $isEnglish ? 'Failed' : 'Gagal',
            default => $status ?: ($isEnglish ? 'Unknown' : 'Tidak diketahui'),
        };
    }
}

if (! function_exists('global_filter_date')) {
    /**
     * Resolve the date currently active in the global topbar filter.
     */
    function global_filter_date(): Carbon
    {
        $date = request()->attributes->get('global_date')
            ?? session('global_date')
            ?? Carbon::today()->toDateString();

        try {
            return Carbon::parse($date);
        } catch (Throwable) {
            return Carbon::today();
        }
    }
}

if (! function_exists('parse_user_agent')) {
    /**
     * Convert a raw browser user agent into a short, readable browser and OS label.
     *
     * @return array{browser: string, os: string, label: string}
     */
    function parse_user_agent(?string $userAgent): array
    {
        $agent = (string) $userAgent;
        $language = get_app_settings()->bahasa ?? 'id';
        $isEnglish = $language === 'en';

        if (preg_match('/Edg\/|EdgA\/|EdgiOS\//i', $agent)) {
            $browser = 'Microsoft Edge';
        } elseif (preg_match('/OPR\/|Opera/i', $agent)) {
            $browser = 'Opera';
        } elseif (preg_match('/SamsungBrowser/i', $agent)) {
            $browser = 'Samsung Internet';
        } elseif (preg_match('/Chrome\/|CriOS/i', $agent)) {
            $browser = 'Google Chrome';
        } elseif (preg_match('/Firefox\/|FxiOS/i', $agent)) {
            $browser = 'Mozilla Firefox';
        } elseif (preg_match('/Safari\//i', $agent)) {
            $browser = 'Safari';
        } elseif (preg_match('/MSIE|Trident/i', $agent)) {
            $browser = 'Internet Explorer';
        } else {
            $browser = $isEnglish ? 'Unknown Browser' : 'Peramban tidak diketahui';
        }

        if (preg_match('/Windows NT/i', $agent)) {
            $os = 'Windows';
        } elseif (preg_match('/Android/i', $agent)) {
            $os = 'Android';
        } elseif (preg_match('/iPhone|iPad|iPod/i', $agent)) {
            $os = 'iOS';
        } elseif (preg_match('/Macintosh|Mac OS X/i', $agent)) {
            $os = 'macOS';
        } elseif (preg_match('/Linux/i', $agent)) {
            $os = 'Linux';
        } else {
            $os = $isEnglish ? 'Unknown OS' : 'Sistem tidak diketahui';
        }

        return [
            'browser' => $browser,
            'os' => $os,
            'label' => $browser.' • '.$os,
        ];
    }
}
