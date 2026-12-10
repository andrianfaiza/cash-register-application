@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('description', 'Pantau real-time likuiditas kas, pemasukan, pengeluaran, dan progres anggaran.')
@section('content')
    
{{-- SUMMARY CARDS --}}
<div class="flex">
    <h1 id="greetingText" data-user-name="{{ auth()->user()->name ?? 'Guest' }}" class="text-lg font-bold"></h1>
</div>
<!-- ======================================================== -->
<!-- 1. MOBILE-ONLY LAYOUT                                      -->
<!-- ======================================================== -->
<div class="block lg:hidden mb-6">
<!-- Main dark summary card -->
<div class="dashboard-card dashboard-enter bg-slate-900 text-white rounded-2xl p-5 shadow-lg">
    <!-- Main balance -->
    <div class="mb-5">
        <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Total Consolidated Balance' : 'Total Saldo Konsolidasi' }}</span>
        <h2 class="text-2xl font-bold mt-1">{{ format_currency($saldoKonsolidasi) }}</h2>
        <p class="text-[11px] text-slate-400 mt-1">
            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Net balance from successful transactions' : 'Saldo bersih dari transaksi sukses' }} • <span class="text-emerald-400 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Healthy Liquidity' : 'Likuiditas Sehat' }}</span>
        </p>
    </div>

    <!-- Income and expense summary -->
    <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-800">
        <!-- Income summary -->
        <div class="dashboard-card dashboard-enter bg-slate-800/60 rounded-xl p-3 border border-slate-700/50" style="--motion-delay: 70ms">
            <span class="text-[10px] uppercase font-semibold text-slate-400 block">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Total Income' : 'Total Pemasukan' }}</span>
            <span class="text-sm font-bold text-emerald-400 mt-0.5 block">{{ format_currency($pemasukan) }}</span>
            <span class="text-[9px] text-slate-400 block mt-0.5">{{ $jumlahTransaksiMasuk }} {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'transactions' : 'transaksi' }}</span>
        </div>

        <!-- Expense summary -->
        <div class="dashboard-card dashboard-enter bg-slate-800/60 rounded-xl p-3 border border-slate-700/50" style="--motion-delay: 140ms">
            <span class="text-[10px] uppercase font-semibold text-slate-400 block">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Total Expense' : 'Total Pengeluaran' }}</span>
            <span class="text-sm font-bold text-rose-400 mt-0.5 block">{{ format_currency($pengeluaran) }}</span>
            <span class="text-[9px] text-slate-400 block mt-0.5">{{ $jumlahPosKeluar }} {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'posts' : 'pos' }}</span>
        </div>
    </div>
</div>
</div>
<div class="hidden lg:grid grid-cols-1 md:grid-cols-3 gap-5">
    <!-- Card 1: Main balance -->
    <div class="dashboard-card dashboard-enter bg-slate-900 text-white rounded-2xl p-6 shadow-sm border border-slate-800 flex flex-col justify-between" style="--motion-delay: 0ms">
        <p class="text-xs font-semibold text-orange-500 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TOTAL CONSOLIDATED BALANCE' : 'TOTAL SALDO KONSOLIDASI' }}</p>
        <p class="text-2xl font-bold mt-3">{{ format_currency($saldoKonsolidasi) }}</p>
        <p class="text-xs text-slate-400 mt-3">
            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Net balance from successful transactions' : 'Saldo bersih dari transaksi sukses' }}
            <span class="text-orange-500">&bull; {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Healthy Liquidity' : 'Likuiditas Sehat' }}</span>
        </p>
    </div>

    <!-- Card 2: Total income -->
    <div class="dashboard-card dashboard-enter bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col justify-between" style="--motion-delay: 70ms">
        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TOTAL INCOME' : 'TOTAL PEMASUKAN' }}</p>
        <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-3">{{ format_currency($pemasukan) }}</p>
        <p class="text-xs text-slate-400 dark:text-slate-500 mt-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'From ' . $jumlahTransaksiMasuk . ' successful transactions' : 'Dari ' . $jumlahTransaksiMasuk . ' transaksi sukses' }}</p>
    </div>

    <!-- Card 3: Total expense -->
    <div class="dashboard-card dashboard-enter bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col justify-between" style="--motion-delay: 140ms">
        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TOTAL EXPENSE' : 'TOTAL PENGELUARAN' }}</p>
        <p class="text-2xl font-bold text-red-500 dark:text-red-400 mt-3">{{ format_currency($pengeluaran) }}</p>
        <p class="text-xs text-slate-400 dark:text-slate-500 mt-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'From ' . $jumlahPosKeluar . ' operational & project posts' : 'Dari ' . $jumlahPosKeluar . ' pos operasional & proyek' }}</p>
        
    </div>
</div>

{{-- CHARTS ROW (Weekly Trend 62% + Project Doughnut Gauge 38%) --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

    {{-- Cashflow trend (left 60%-65%) --}}
    <div class="dashboard-card chart-enter lg:col-span-8 xl:col-span-8 bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 flex flex-col justify-between" style="--motion-delay: 70ms">
        <div class="flex flex-col gap-3 mb-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Cashflow Trend' : 'Tren Arus Kas' }}</h2>
                    <p id="cashflowSubtitle" class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Weekly income and expense comparison' : 'Perbandingan arus kas masuk & keluar mingguan' }}</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Income' : 'Pemasukan' }}</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-red-500"></span> {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Expense' : 'Pengeluaran' }}</span>
                </div>
            </div>
            <div class="inline-flex w-fit items-center rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 p-0.5" role="tablist" aria-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Chart period' : 'Periode grafik' }}">
                <button type="button" data-chart-period="daily" data-active="false" role="tab" class="chart-period-btn rounded-md px-3 py-1.5 text-xs font-medium text-slate-500 dark:text-slate-400 transition">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Daily' : 'Harian' }}</button>
                <button type="button" data-chart-period="weekly" data-active="true" role="tab" class="chart-period-btn rounded-md px-3 py-1.5 text-xs font-medium text-slate-500 dark:text-slate-400 transition">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Weekly' : 'Mingguan' }}</button>
                <button type="button" data-chart-period="monthly" data-active="false" role="tab" class="chart-period-btn rounded-md px-3 py-1.5 text-xs font-medium text-slate-500 dark:text-slate-400 transition">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Monthly' : 'Bulanan' }}</button>
            </div>
        </div>

        <div wire:ignore class="relative h-64 sm:h-72 w-full">
            <canvas id="weeklyCashflowChart"></canvas>
        </div>
    </div>

    {{-- Project allocation (right 35%-40% with doughnut central gauge) --}}
    <div class="lg:col-span-4 xl:col-span-4 bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 flex flex-col justify-between">
        <div class="flex items-center justify-between mb-2">
            <div>
                <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Active Project Allocation' : 'Alokasi & Progres Proyek' }}</h2>
                <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Distribution & budget realization' : 'Distribusi pagu & realisasi biaya proyek' }}</p>
            </div>
            @role('admin')
                <a class="text-xs text-blue-600 dark:text-blue-400 font-medium" href="{{ route('proyek')}}">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'View Details' : 'Lihat Detail' }} &rarr;</a>
            @endrole
        </div>

        {{-- Doughnut Chart with Central Progress / Text --}}
        <div class="relative flex items-center justify-center my-2">
            <div wire:ignore class="relative w-48 h-48 sm:w-52 sm:h-52">
                <canvas id="projectDoughnutChart"></canvas>

                {{-- Central Text / Gauge Metric --}}
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center px-4">
                    <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 dark:text-slate-500">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Total Budget' : 'Total Pagu' }}
                    </span>
                    <span class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white leading-tight mt-0.5">
                        {{ format_currency($totalProjectBudget) }}
                    </span>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-orange-500 mt-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                        {{ $avgProgress }}% {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Realized' : 'Terserap' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Project Legend Breakdown List --}}
        <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2 max-h-40 overflow-y-auto pr-1">
            @php
                $projectColors = [
                    '#3b82f6', '#f97316', '#10b981', '#8b5cf6', '#06b6d4',
                    '#ec4899', '#f59e0b', '#6366f1', '#14b8a6', '#e11d48',
                    '#84cc16', '#a855f7'
                ];
            @endphp
            @forelse ($activeProjects as $index => $project)
                @php
                    $color = $projectColors[$index % count($projectColors)];
                @endphp
                <div class="flex items-center justify-between text-xs py-0.5 hover:bg-slate-50 dark:hover:bg-slate-800/40 rounded px-1 transition">
                    <div class="flex items-center gap-2 min-w-0 pr-2">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $color }};"></span>
                        <span class="font-medium text-slate-700 dark:text-slate-300 truncate" title="{{ $project->nama_proyek }}">
                            {{ $project->nama_proyek }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-slate-400 dark:text-slate-500 text-[11px]">{{ format_currency($project->spent) }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold" style="background-color: {{ $color }}18; color: {{ $color }};">
                            {{ $project->progress }}%
                        </span>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 text-center py-2">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No active projects.' : 'Belum ada proyek aktif.' }}</p>
            @endforelse
        </div>
    </div>
</div>

{{-- RECENT TRANSACTIONS --}}
<div class="dashboard-card bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Recent Transactions' : 'Transaksi Terbaru' }}</h2>
            <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Latest cash flow records & verification status' : 'Catatan mutasi kas masuk dan keluar terkini' }}</p>
        </div>
        @role('admin')
            <a class="text-xs text-blue-600 dark:text-blue-400 font-medium" href="{{ route('transaksi')}}">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'View All Transactions' : 'Lihat Semua Transaksi' }} &rarr;</a>
        @endrole
    </div>

    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-400 uppercase tracking-wide border-b border-slate-100 dark:border-slate-800">
                    <th class="pb-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Date' : 'Tanggal' }}</th>
                    <th class="pb-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Description' : 'Deskripsi' }}</th>
                    <th class="pb-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Category' : 'Kategori' }}</th>
                    <th class="pb-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Project' : 'Proyek' }}</th>
                    <th class="pb-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Status' : 'Status' }}</th>
                    <th class="pb-3 font-medium text-right">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Amount' : 'Nominal' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($recentTransactions as $transaction)
                    <tr class="table-row-enter hover:bg-slate-50 dark:hover:bg-slate-800/40 transition" style="--motion-delay: {{ min($loop->index * 30, 360) }}ms">
                        <td class="py-3.5 text-slate-500 dark:text-slate-400 whitespace-nowrap text-xs">{{ format_app_date($transaction->tanggal) }}</td>
                        <td class="py-3.5 font-medium text-slate-800 dark:text-slate-200">{{ $transaction->deskripsi ?: 'Tanpa deskripsi' }}</td>
                        <td class="py-3.5 text-orange-500 font-medium whitespace-nowrap text-xs">{{ ucfirst($transaction->kategori) }}</td>
                        <td class="py-3.5 text-slate-500 dark:text-slate-400 whitespace-nowrap text-xs">{{ $transaction->project?->nama_proyek ?: 'Non-Proyek' }}</td>
                        <td class="py-3.5">
                            <span class="inline-block text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $transaction->status === 'Sukses' ? 'bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-400' : ($transaction->status === 'Pending' ? 'bg-amber-100 dark:bg-amber-950/80 text-amber-700 dark:text-amber-400' : 'bg-red-100 dark:bg-red-950/80 text-red-700 dark:text-red-400') }}">
                                {{ transaction_status_label($transaction->status) }}
                            </span>
                        </td>
                        <td class="py-3.5 text-right font-semibold whitespace-nowrap {{ $transaction->tipe === 'masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500 dark:text-red-400' }}">
                            {{ $transaction->tipe === 'masuk' ? '+' : '-' }}{{ format_currency($transaction->nominal) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-6 text-center text-sm text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No transactions yet.' : 'Belum ada transaksi.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-3">
        @forelse ($recentTransactions as $transaction)
            <div class="dashboard-card table-row-enter bg-slate-50 dark:bg-slate-800/40 rounded-lg p-3 border border-slate-100 dark:border-slate-800" style="--motion-delay: {{ min($loop->index * 30, 360) }}ms">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ format_app_date($transaction->tanggal) }}</span>
                    <span class="inline-block text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $transaction->status === 'Sukses' ? 'bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-400' : ($transaction->status === 'Pending' ? 'bg-amber-100 dark:bg-amber-950/80 text-amber-700 dark:text-amber-400' : 'bg-red-100 dark:bg-red-950/80 text-red-700 dark:text-red-400') }}">
                        {{ transaction_status_label($transaction->status) }}
                    </span>
                </div>
                <p class="font-medium text-slate-800 dark:text-slate-200 text-sm mb-1 truncate">{{ $transaction->deskripsi ?: 'Tanpa deskripsi' }}</p>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2 text-xs min-w-0">
                        <span class="text-orange-500 font-medium truncate">{{ ucfirst($transaction->kategori) }}</span>
                        <span class="text-slate-400">&bull;</span>
                        <span class="text-slate-500 dark:text-slate-400 truncate">{{ $transaction->project?->nama_proyek ?: 'Non-Proyek' }}</span>
                    </div>
                    <span class="font-semibold text-sm shrink-0 ml-2 {{ $transaction->tipe === 'masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500 dark:text-red-400' }}">
                        {{ $transaction->tipe === 'masuk' ? '+' : '-' }}{{ format_currency($transaction->nominal) }}
                    </span>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-400 text-center py-6">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No transactions yet.' : 'Belum ada transaksi.' }}</p>
        @endforelse
    </div>
</div>

<script>
    document.addEventListener('livewire:navigated', function () {
        const settings = window.__APP_SETTINGS__ || {};
        const isEnglish = (settings.bahasa || 'id') === 'en';
        const isDarkMode = document.documentElement.classList.contains('dark');
        const textColor = isDarkMode ? '#94a3b8' : '#64748b';
        const gridColor = isDarkMode ? 'rgba(51, 65, 85, 0.4)' : 'rgba(226, 232, 240, 0.8)';
        const currencySymbol = settings.mata_uang === 'usd' ? '$' : 'Rp';
        const numberLocale = settings.mata_uang === 'usd' ? 'en-US' : 'id-ID';

        const formatFullCurrency = function (value) {
            return currencySymbol + ' ' + new Intl.NumberFormat(numberLocale).format(Number(value) || 0);
        };

        const formatAxisCurrency = function (value) {
            const numeric = Number(value);

            if (!Number.isFinite(numeric) || numeric === 0) {
                return currencySymbol + ' 0';
            }

            const compact = new Intl.NumberFormat(numberLocale, {
                notation: 'compact',
                compactDisplay: 'short',
                maximumFractionDigits: 1,
            }).format(numeric);

            return currencySymbol + ' ' + compact;
        };

        const axisFallbackMax = currencySymbol === '$' ? 100 : 100000;
        const suggestedMaxFor = function (series) {
            const maxValue = Math.max(0, ...series.masuk, ...series.keluar);

            return maxValue > 0 ? maxValue * 1.1 : axisFallbackMax;
        };

        // 1. Line chart: cashflow trend (daily, weekly, and monthly).
        const lineCtx = document.getElementById('weeklyCashflowChart');
        if (lineCtx) {
            if (lineCtx._cashflowChart) {
                lineCtx._cashflowChart.destroy();
            }

            const chartPeriodData = @json($chartData);
            const periodSubtitles = {
                daily: isEnglish ? 'Daily income and expense' : 'Arus kas masuk & keluar harian',
                weekly: isEnglish ? 'Weekly income and expense comparison' : 'Perbandingan arus kas masuk & keluar mingguan',
                monthly: isEnglish ? 'Monthly income and expense comparison' : 'Perbandingan arus kas masuk & keluar bulanan',
            };
            const initialPeriod = 'weekly';
            const initialSeries = chartPeriodData[initialPeriod];

            const lineChart = new Chart(lineCtx, {
                type: 'line',
                data: {
                    labels: initialSeries.labels,
                    datasets: [
                        {
                            label: isEnglish ? 'Income' : 'Pemasukan',
                            data: initialSeries.masuk,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.12)',
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.35,
                            pointBackgroundColor: '#10b981',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointHoverBackgroundColor: '#ffffff',
                            pointHoverBorderColor: '#10b981',
                            pointRadius: 4,
                            pointHoverRadius: 7,
                        },
                        {
                            label: isEnglish ? 'Expense' : 'Pengeluaran',
                            data: initialSeries.keluar,
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.12)',
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.35,
                            pointBackgroundColor: '#ef4444',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointHoverBackgroundColor: '#ffffff',
                            pointHoverBorderColor: '#ef4444',
                            pointRadius: 4,
                            pointHoverRadius: 7,
                        }
                    ]
                },
                plugins: [window.cashflowLineRevealPlugin],
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: isDarkMode ? '#0f172a' : '#1e293b',
                            titleColor: '#f8fafc',
                            bodyColor: '#f8fafc',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (context) {
                                    return ' ' + context.dataset.label + ': ' + formatFullCurrency(context.raw);
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: textColor,
                                font: {
                                    size: 12
                                },
                                maxRotation: 0,
                                autoSkip: true,
                                maxTicksLimit: 8,
                            }
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: suggestedMaxFor(initialSeries),
                            grid: {
                                color: gridColor
                            },
                            ticks: {
                                color: textColor,
                                font: {
                                    size: 11
                                },
                                precision: 0,
                                callback: formatAxisCurrency,
                            }
                        }
                    }
                }
            });

            lineCtx._cashflowChart = lineChart;
            window.animateCashflowLine(lineChart);

            const subtitle = document.getElementById('cashflowSubtitle');
            const periodButtons = document.querySelectorAll('[data-chart-period]');

            const applyPeriod = function (period) {
                const series = chartPeriodData[period];
                if (!series) {
                    return;
                }

                lineChart.data.labels = series.labels;
                lineChart.data.datasets[0].data = series.masuk;
                lineChart.data.datasets[1].data = series.keluar;
                lineChart.options.scales.y.suggestedMax = suggestedMaxFor(series);
                lineChart.update();
                window.animateCashflowLine(lineChart);

                if (subtitle && periodSubtitles[period]) {
                    subtitle.textContent = periodSubtitles[period];
                }

                periodButtons.forEach(function (button) {
                    button.dataset.active = String(button.dataset.chartPeriod === period);
                });
            };

            periodButtons.forEach(function (button) {
                button.onclick = function () {
                    applyPeriod(button.dataset.chartPeriod);
                };
                button.dataset.active = String(button.dataset.chartPeriod === initialPeriod);
            });
        }

        // 2. Doughnut chart: project allocation and progress (central gauge).
        const doughnutCtx = document.getElementById('projectDoughnutChart');
        if (doughnutCtx) {
            if (doughnutCtx._projectChart) {
                doughnutCtx._projectChart.destroy();
            }

            const projectData = @json($activeProjects);
            const projectLabels = projectData.map(p => p.nama_proyek);
            const projectBudgets = projectData.map(p => Number(p.pagu_anggaran) || 0);
            const projectSpent = projectData.map(p => Number(p.spent) || 0);
            const projectProgress = projectData.map(p => Number(p.progress) || 0);

            const colors = [
                '#3b82f6', '#f97316', '#10b981', '#8b5cf6', '#06b6d4',
                '#ec4899', '#f59e0b', '#6366f1', '#14b8a6', '#e11d48',
                '#84cc16', '#a855f7'
            ];
            const bgColors = projectLabels.map((_, i) => colors[i % colors.length]);

            // Calculate the total project budget.
            const totalBudget = projectBudgets.reduce((total, budget) => total + budget, 0);

            // Preserve a visible slice for small budgets so chart borders do not hide them.
            const chartValues = projectBudgets.map(b => {
                if (totalBudget > 0) {
                    const minSlice = totalBudget * 0.04;
                    return b > 0 ? Math.max(b, minSlice) : minSlice;
                }
                return 1;
            });

            const doughnutChart = new Chart(doughnutCtx, {
                type: 'doughnut',
                data: {
                    labels: projectLabels,
                    datasets: [{
                        data: chartValues.length > 0 ? chartValues : [1],
                        backgroundColor: bgColors.length > 0 ? bgColors : ['#3b82f6'],
                        borderWidth: 2,
                        borderColor: isDarkMode ? '#0f172a' : '#ffffff',
                        hoverOffset: 5,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '74%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: isDarkMode ? '#0f172a' : '#1e293b',
                            titleColor: '#f8fafc',
                            bodyColor: '#f8fafc',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (context) {
                                    const index = context.dataIndex;
                                    const budget = formatFullCurrency(projectBudgets[index] || 0);
                                    const spent = formatFullCurrency(projectSpent[index] || 0);
                                    const prog = projectProgress[index] || 0;
                                    return [
                                        (isEnglish ? ' Budget: ' : ' Pagu: ') + budget,
                                        (isEnglish ? ' Spent: ' : ' Terserap: ') + spent + ' (' + prog + '%)'
                                    ];
                                }
                            }
                        }
                    }
                }
            });

            doughnutCtx._projectChart = doughnutChart;
        }
    });
</script>
@endsection