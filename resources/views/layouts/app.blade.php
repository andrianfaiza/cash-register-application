<!DOCTYPE html>
<html lang="{{ $appSettings->bahasa ?? 'id' }}" class="{{ ($appSettings->mode_tampilan ?? 'light') === 'dark' ? 'dark' : '' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="strix-verification" content="strix-verify-f07d0c4bff426e70a286ccef525edc4d">
    <title>@yield('title')</title>
	@vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script>
        window.__APP_SETTINGS__ = {
            bahasa: "{{ $appSettings->bahasa ?? 'id' }}",
            mata_uang: "{{ $appSettings->mata_uang ?? 'idr' }}",
            format_tanggal: "{{ $appSettings->format_tanggal ?? 'dd/mm/yyyy' }}",
            mode_tampilan: "{{ $appSettings->mode_tampilan ?? 'light' }}"
        };
    </script>
    <style>
        @keyframes dashboard-rise-in {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes chart-scale-in {
            from { opacity: 0; transform: scale(.96); }
            to { opacity: 1; transform: scale(1); }
        }

        @keyframes table-row-in {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .dashboard-enter {
            animation: dashboard-rise-in 420ms cubic-bezier(.16, 1, .3, 1) backwards;
            animation-delay: var(--motion-delay, 0ms);
        }

        .chart-enter {
            animation: chart-scale-in 460ms cubic-bezier(.16, 1, .3, 1) backwards;
            animation-delay: var(--motion-delay, 0ms);
        }

        .table-row-enter {
            animation: table-row-in 360ms ease-out backwards;
            animation-delay: var(--motion-delay, 0ms);
        }

        /* .app-content > *:not(script),
        .app-content > main > *:not(script) {
            animation: dashboard-rise-in 420ms cubic-bezier(.16, 1, .3, 1) both;
        } */

        .app-content > *:nth-child(2),
        .app-content > main > *:nth-child(2) {
            animation-delay: 60ms;
        }

        .app-content > *:nth-child(3),
        .app-content > main > *:nth-child(3) {
            animation-delay: 120ms;
        }

        .app-content > *:nth-child(4),
        .app-content > main > *:nth-child(4) {
            animation-delay: 180ms;
        }

        .app-card {
            animation: dashboard-rise-in 420ms cubic-bezier(.16, 1, .3, 1) backwards;
            transition: transform 180ms ease-out, box-shadow 180ms ease-out;
        }

        .dashboard-card {
            transition: transform 180ms ease-out, box-shadow 180ms ease-out;
        }

        .dark .project-budget-total {
            color: #fff;
        }

        .app-content .app-card:nth-of-type(2) { animation-delay: 70ms; }
        .app-content .app-card:nth-of-type(3) { animation-delay: 140ms; }

        .app-content tbody tr:not(.table-row-enter) {
            animation: table-row-in 360ms ease-out both;
        }

        .app-content tbody tr:not(.table-row-enter):nth-child(2) { animation-delay: 30ms; }
        .app-content tbody tr:not(.table-row-enter):nth-child(3) { animation-delay: 60ms; }
        .app-content tbody tr:not(.table-row-enter):nth-child(4) { animation-delay: 90ms; }
        .app-content tbody tr:not(.table-row-enter):nth-child(5) { animation-delay: 120ms; }
        .app-content tbody tr:not(.table-row-enter):nth-child(6) { animation-delay: 150ms; }

        @media (hover: hover) and (prefers-reduced-motion: no-preference) {
            .app-card:hover, .dashboard-card:hover {
                transform: translateY(-4px);
                box-shadow: 0 12px 24px -12px rgb(15 23 42 / .28);
            }
        }

        button, select {
            transition-duration: 180ms;
            transition-timing-function: ease-out;
        }

        /*
         * Extra mobile bottom padding keeps content clear of the bottom
         * navigation and device safe areas.
         */
        #appContent {
            padding-bottom: calc(5.5rem + env(safe-area-inset-bottom));
        }

        @media (min-width: 1024px) {
            #appContent {
                padding-bottom: 2rem;
            }
        }

        button:active {
            transform: scale(.95);
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                animation-delay: 0ms !important;
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }

        /* Today button inside the topbar calendar. */
        .flatpickr-calendar .flatpickr-today-footer {
            display: flex;
            justify-content: flex-end;
            padding: .5rem .65rem;
            border-top: 1px solid #e2e8f0;
            background: #fff;
        }

        .dark .flatpickr-calendar .flatpickr-today-footer {
            border-color: #1e293b;
            background: #0f172a;
        }

        .flatpickr-calendar .flatpickr-today-btn {
            border: 0;
            border-radius: .375rem;
            background: #0f172a;
            color: #fff;
            cursor: pointer;
            font-size: .75rem;
            font-weight: 600;
            padding: .35rem .75rem;
        }

        .flatpickr-calendar .flatpickr-today-btn:hover {
            background: #1e293b;
        }

        /* Dashboard cashflow chart period tabs. */
        .chart-period-btn[data-active="true"] {
            background: #0f172a;
            color: #fff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .18);
        }

        .dark .chart-period-btn[data-active="true"] {
            background: #2563eb;
            color: #fff;
        }

        /*
         * Flatpickr (topbar date picker) theme. The default stylesheet is light
         * only, so explicitly mirror the app surfaces for both themes.
         */
        .flatpickr-calendar {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: .75rem;
            box-shadow: 0 20px 40px -24px rgb(15 23 42 / .35);
            color: #0f172a;
            max-width: calc(100vw - 1rem);
            overflow: hidden;
        }

        .flatpickr-calendar.arrowTop:before { border-bottom-color: #e2e8f0; }
        .flatpickr-calendar.arrowTop:after { border-bottom-color: #fff; }
        .flatpickr-calendar.arrowBottom:before { border-top-color: #e2e8f0; }
        .flatpickr-calendar.arrowBottom:after { border-top-color: #fff; }

        .flatpickr-months .flatpickr-month,
        .flatpickr-current-month .flatpickr-monthDropdown-months,
        .flatpickr-current-month input.cur-year {
            color: #0f172a;
            fill: #0f172a;
        }

        .flatpickr-current-month .flatpickr-monthDropdown-months { background: #fff; }

        .flatpickr-months .flatpickr-prev-month,
        .flatpickr-months .flatpickr-next-month {
            color: #64748b;
            fill: #64748b;
        }

        .flatpickr-months .flatpickr-prev-month:hover svg,
        .flatpickr-months .flatpickr-next-month:hover svg { fill: #0f172a; }

        span.flatpickr-weekday { color: #94a3b8; }

        .flatpickr-day {
            border-radius: .5rem;
            color: #334155;
        }

        .flatpickr-day:hover,
        .flatpickr-day.prevMonthDay:hover,
        .flatpickr-day.nextMonthDay:hover,
        .flatpickr-day:focus {
            background: #f1f5f9;
            border-color: #f1f5f9;
        }

        .flatpickr-day.today { border-color: #2563eb; }

        .flatpickr-day.today:hover,
        .flatpickr-day.today:focus {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        .flatpickr-day.selected,
        .flatpickr-day.startRange,
        .flatpickr-day.endRange,
        .flatpickr-day.selected:hover,
        .flatpickr-day.startRange:hover,
        .flatpickr-day.endRange:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        .flatpickr-day.flatpickr-disabled,
        .flatpickr-day.prevMonthDay,
        .flatpickr-day.nextMonthDay { color: #cbd5e1; }

        .flatpickr-day.inRange {
            background: #eff6ff;
            border-color: #eff6ff;
            box-shadow: -5px 0 0 #eff6ff, 5px 0 0 #eff6ff;
        }

        .dark .flatpickr-calendar {
            background: #0f172a;
            border-color: #1e293b;
            box-shadow: 0 24px 48px -24px rgb(0 0 0 / .8);
            color: #e2e8f0;
        }

        .dark .flatpickr-calendar.arrowTop:before { border-bottom-color: #1e293b; }
        .dark .flatpickr-calendar.arrowTop:after { border-bottom-color: #0f172a; }
        .dark .flatpickr-calendar.arrowBottom:before { border-top-color: #1e293b; }
        .dark .flatpickr-calendar.arrowBottom:after { border-top-color: #0f172a; }

        .dark .flatpickr-months .flatpickr-month,
        .dark .flatpickr-current-month .flatpickr-monthDropdown-months,
        .dark .flatpickr-current-month input.cur-year {
            color: #e2e8f0;
            fill: #e2e8f0;
        }

        .dark .flatpickr-current-month .flatpickr-monthDropdown-months { background: #0f172a; }

        .dark .flatpickr-months .flatpickr-prev-month,
        .dark .flatpickr-months .flatpickr-next-month {
            color: #94a3b8;
            fill: #94a3b8;
        }

        .dark .flatpickr-months .flatpickr-prev-month:hover svg,
        .dark .flatpickr-months .flatpickr-next-month:hover svg { fill: #e2e8f0; }

        .dark span.flatpickr-weekday { color: #64748b; }

        .dark .flatpickr-day { color: #cbd5e1; }

        .dark .flatpickr-day:hover,
        .dark .flatpickr-day.prevMonthDay:hover,
        .dark .flatpickr-day.nextMonthDay:hover,
        .dark .flatpickr-day:focus {
            background: #1e293b;
            border-color: #1e293b;
        }

        .dark .flatpickr-day.today { border-color: #3b82f6; }

        .dark .flatpickr-day.today:hover,
        .dark .flatpickr-day.today:focus {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        .dark .flatpickr-day.selected,
        .dark .flatpickr-day.startRange,
        .dark .flatpickr-day.endRange,
        .dark .flatpickr-day.selected:hover,
        .dark .flatpickr-day.startRange:hover,
        .dark .flatpickr-day.endRange:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        .dark .flatpickr-day.flatpickr-disabled,
        .dark .flatpickr-day.prevMonthDay,
        .dark .flatpickr-day.nextMonthDay { color: #475569; }

        .dark .flatpickr-day.inRange {
            background: #172554;
            border-color: #172554;
            box-shadow: -5px 0 0 #172554, 5px 0 0 #172554;
        }

        .dark .flatpickr-calendar .flatpickr-today-btn { background: #2563eb; }
        .dark .flatpickr-calendar .flatpickr-today-btn:hover { background: #1d4ed8; }

        .dark select,
        .dark input[type="date"],
        .dark input[type="datetime-local"],
        .dark input[type="time"] {
            color-scheme: dark;
        }

        html:not(.dark) input[type="date"],
        html:not(.dark) input[type="datetime-local"],
        html:not(.dark) input[type="time"] {
            color-scheme: light;
        }

        @media (max-width: 380px) {
            .flatpickr-calendar,
            .flatpickr-calendar .flatpickr-days,
            .flatpickr-calendar .dayContainer {
                width: calc(100vw - 1rem) !important;
                min-width: 0;
                max-width: calc(100vw - 1rem);
            }

            .flatpickr-calendar .flatpickr-day {
                max-width: none;
                flex-basis: 14.2857%;
                font-size: .75rem;
            }
        }
    </style>
    <script src="{{ asset('js/profile.js') }}"></script>
    <script src="{{ asset('js/date.js') }}"></script>
    <script src="{{ asset('js/search.js') }}"></script>
    <script src="{{ asset('js/notification.js') }}"></script>
    <script src="{{ asset('js/settings.js') }}"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/id.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        window.cashflowLineRevealPlugin = {
            id: 'cashflowLineReveal',
            beforeDatasetsDraw(chart) {
                if (!chart.chartArea) return;
                const { ctx, chartArea } = chart;
                const progress = chart.$lineRevealProgress ?? 0;
                ctx.save();
                ctx.beginPath();
                ctx.rect(chartArea.left, chartArea.top, chartArea.width * progress, chartArea.height);
                ctx.clip();
                chart.$lineRevealClipped = true;
            },
            afterDatasetsDraw(chart) {
                if (chart.$lineRevealClipped) {
                    chart.ctx.restore();
                    chart.$lineRevealClipped = false;
                }
            }
        };

        window.animateCashflowLine = function (chart) {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                chart.$lineRevealProgress = 1;
                chart.draw();
                return;
            }

            const startedAt = performance.now();
            const drawFrame = (timestamp) => {
                const linearProgress = Math.min((timestamp - startedAt) / 900, 1);
                chart.$lineRevealProgress = linearProgress * linearProgress * (3 - 2 * linearProgress);
                chart.draw();
                if (linearProgress < 1) requestAnimationFrame(drawFrame);
            };
            requestAnimationFrame(drawFrame);
        };
    </script>
</head>
<body class="bg-slate-100 dark:bg-slate-900 text-slate-800 dark:text-slate-100 h-screen overflow-hidden">
    @livewireScripts
    <div class="flex h-full w-full overflow-hidden">

        {{-- SIDEBAR - Desktop only --}}
        <aside id="sidebar" class="hidden lg:flex lg:static w-16 shrink-0 bg-slate-950 text-white flex-col justify-between">
            @include('layouts.sidebar')
        </aside>

        {{-- MAIN CONTENT --}}
        <div class="flex-1 flex flex-col min-w-0">

            {{-- TOPBAR --}}
            <header class="flex items-center justify-between bg-white dark:bg-slate-950 dark:border-slate-800 border-b border-slate-200 px-4 md:px-8 py-3 md:py-5">
                @include('layouts.topbar')
            </header>

            <main id="appContent" class="app-content flex-1 px-4 md:px-8 py-3 space-y-4 overflow-y-auto">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Mobile Search Bar (Hidden by default) -->
    <div id="mobileSearchBar" class="hidden sm:hidden fixed top-0 left-0 right-0 z-50 bg-white dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 px-4 py-3 shadow-lg">
        <form action="{{ route('search') }}" method="GET" class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                </svg>
            </span>
            <input id="mobileSearchInput" type="text" name="q" value="{{ request('q') }}" placeholder="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Search transactions, projects...' : 'Cari transaksi, proyek...' }}" class="w-full pl-9 pr-16 py-2 bg-slate-50 border border-slate-200 dark:bg-slate-900 dark:border-slate-800 dark:text-slate-100 rounded-lg text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
            <button id="mobileSearchClear" type="button" aria-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Clear search' : 'Bersihkan pencarian' }}" title="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Clear search' : 'Bersihkan pencarian' }}" class="absolute inset-y-0 right-9 hidden items-center pr-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            <button type="button" onclick="toggleSearchBar()" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </form>
    </div>

    <script>
        function toggleSearchBar() {
            const bar = document.getElementById('mobileSearchBar');
            if (bar) {
                bar.classList.toggle('hidden');
                if (!bar.classList.contains('hidden')) {
                    bar.querySelector('input').focus();
                }
            }
        }
    </script>
    

    @include('layouts.mobile-nav')
</body>
</html>
