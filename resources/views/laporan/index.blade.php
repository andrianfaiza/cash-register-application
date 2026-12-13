@extends('layouts.app')

@section('title', ($appSettings->bahasa ?? 'id') === 'en' ? 'Reports' : 'Laporan')
@section('page-title', ($appSettings->bahasa ?? 'id') === 'en' ? 'Reports' : 'Laporan')
@section('description', 'Analisis cash flow, pembagian pengeluaran, dan ekspor laporan.')
@section('content')

{{-- PERIODE & EXPORT BAR --}}
<div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 px-4 sm:px-6 py-4 flex items-center justify-between flex-wrap gap-3">
    <div class="flex items-center gap-2 sm:gap-3 min-w-0">
        <span class="hidden sm:inline text-xs md:text-sm font-medium text-slate-600 dark:text-slate-300 whitespace-nowrap shrink-0">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Report Period:' : 'Periode Laporan:' }}</span>
        <form method="GET" action="{{ route('laporan') }}" class="flex flex-wrap items-center gap-2 min-w-0">
            <input type="hidden" name="date" value="{{ $globalDate ?? now()->toDateString() }}">
            <input type="hidden" name="period" value="custom">
            @if ($search !== '')
                <input type="hidden" name="q" value="{{ $search }}">
            @endif
            <label class="sr-only" for="reportStartDate">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Start date' : 'Tanggal mulai' }}</label>
            <input id="reportStartDate" type="date" name="start" value="{{ $start->toDateString() }}" required lang="id" dir="ltr"
                class="min-w-0 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-200">
            <span class="text-slate-400">-</span>
            <label class="sr-only" for="reportEndDate">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'End date' : 'Tanggal selesai' }}</label>
            <input id="reportEndDate" type="date" name="end" value="{{ $end->toDateString() }}" required lang="id" dir="ltr"
                class="min-w-0 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-200">
            <button type="submit" class="rounded-lg bg-slate-950 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-700">
                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Apply' : 'Terapkan' }}
            </button>
        </form>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('laporan.export-pdf', $exportPeriodParams) }}" target="_blank" class="flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-200 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg px-4 py-2 hover:bg-slate-50 dark:hover:bg-slate-800">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3" />
            </svg>
            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Export PDF / Print' : 'Ekspor PDF / Cetak' }}
        </a>
        <a href="{{ route('laporan.export-excel', $exportPeriodParams) }}" class="flex items-center gap-2 text-sm font-semibold text-white bg-orange-500 hover:bg-orange-600 rounded-lg px-4 py-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3" />
            </svg>
            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Export Excel' : 'Ekspor Excel' }}
        </a>
    </div>
</div>

{{-- CATATAN LAPORAN --}}
@php
    $reportDate = \Carbon\Carbon::parse($globalDate ?? now());
    $reportWeekStart = $reportDate->copy()->startOfWeek();
    $reportWeekEnd = $reportDate->copy()->endOfWeek();
    $reportMonthStart = $reportDate->copy()->startOfMonth();
    $reportMonthEnd = $reportDate->copy()->endOfMonth();
@endphp
<div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
    <div class="mb-4">
        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Report Notes' : 'Catatan Laporan' }}</h2>
        <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Summary notes for each reporting period.' : 'Catatan ringkas untuk setiap periode laporan.' }}</p>
        @if ($search !== '')
            <p class="mt-2 inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Active search' : 'Pencarian aktif' }}: "{{ $search }}"
            </p>
        @endif
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <button type="button" data-report-period="daily" data-active="{{ $period === 'daily' ? 'true' : 'false' }}" aria-pressed="{{ $period === 'daily' ? 'true' : 'false' }}"
            class="relative rounded-lg border p-4 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 {{ $period === 'daily' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-500/20 dark:bg-blue-950/30' : 'border-slate-200 bg-slate-50/70 hover:border-blue-300 dark:border-slate-800 dark:bg-slate-950/40' }}">
            @if ($period === 'daily')
                <span class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white">
                    <span aria-hidden="true">✓</span>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Active' : 'Aktif' }}
                </span>
            @endif
            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Daily Note' : 'Catatan Harian' }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ format_date_human($reportDate) }}</p>
            <p class="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Review cash movement and transactions recorded on the selected date.' : 'Tinjau pergerakan kas dan transaksi yang tercatat pada tanggal aktif.' }}</p>
        </button>
        <button type="button" data-report-period="weekly" data-active="{{ $period === 'weekly' ? 'true' : 'false' }}" aria-pressed="{{ $period === 'weekly' ? 'true' : 'false' }}"
            class="relative rounded-lg border p-4 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 {{ $period === 'weekly' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-500/20 dark:bg-blue-950/30' : 'border-slate-200 bg-slate-50/70 hover:border-blue-300 dark:border-slate-800 dark:bg-slate-950/40' }}">
            @if ($period === 'weekly')
                <span class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white">
                    <span aria-hidden="true">✓</span>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Active' : 'Aktif' }}
                </span>
            @endif
            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Weekly Note' : 'Catatan Mingguan' }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ format_date_human($reportWeekStart) }} - {{ format_date_human($reportWeekEnd) }}</p>
            <p class="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Compare weekly income and expenses to identify short-term cash changes.' : 'Bandingkan pemasukan dan pengeluaran mingguan untuk melihat perubahan kas jangka pendek.' }}</p>
        </button>
        <button type="button" data-report-period="monthly" data-active="{{ $period === 'monthly' ? 'true' : 'false' }}" aria-pressed="{{ $period === 'monthly' ? 'true' : 'false' }}"
            class="relative rounded-lg border p-4 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 {{ $period === 'monthly' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-500/20 dark:bg-blue-950/30' : 'border-slate-200 bg-slate-50/70 hover:border-blue-300 dark:border-slate-800 dark:bg-slate-950/40' }}">
            @if ($period === 'monthly')
                <span class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white">
                    <span aria-hidden="true">✓</span>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Active' : 'Aktif' }}
                </span>
            @endif
            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Monthly Note' : 'Catatan Bulanan' }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ format_date_human($reportMonthStart) }} - {{ format_date_human($reportMonthEnd) }}</p>
            <p class="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Use the monthly recap to evaluate account balances and overall cash performance.' : 'Gunakan ringkasan bulanan untuk menilai saldo rekening dan kinerja kas secara keseluruhan.' }}</p>
        </button>
    </div>

    <script id="reportPeriodData" data-anchor="{{ $globalDate ?? now()->toDateString() }}"></script>
    <script>
        window.selectReportPeriod = function (period) {
            const url = new URL(window.location.href);
            const anchor = document.getElementById('reportPeriodData')?.dataset.anchor;

            url.searchParams.set('period', period);
            url.searchParams.delete('start');
            url.searchParams.delete('end');
            if (anchor) {
                url.searchParams.set('date', anchor);
            }

            if (window.Turbo && typeof window.Turbo.visit === 'function') {
                window.Turbo.visit(url.toString());
            } else {
                window.location.assign(url.toString());
            }
        };

        document.querySelectorAll('[data-report-period]').forEach(function (button) {
            button.addEventListener('click', function () {
                window.selectReportPeriod(button.dataset.reportPeriod);
            });
        });
    </script>
</div>

{{-- CHART + KOMPOSISI --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- Fluktuasi Arus Kas Bersih --}}
    <div class="app-card lg:col-span-2 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 flex flex-col justify-between">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Net Cashflow Fluctuation' : 'Fluktuasi Arus Kas Bersih (Net Cashflow)' }}</h2>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Net Cashflow' : 'Arus Kas Bersih' }}
            </div>
        </div>

        @if (count($flux) > 0)
            <div wire:ignore class="relative h-48 w-full">
                <canvas id="netCashflowChart"></canvas>
            </div>
        @else
            <div class="flex items-center justify-center h-48 text-sm text-slate-400">
                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No cashflow recorded for this period.' : 'Belum ada arus kas pada periode ini.' }}
            </div>
        @endif
    </div>

    {{-- Komposisi Pengeluaran --}}
    <div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200 mb-5">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Expense Breakdown' : 'Komposisi Pengeluaran' }}</h2>
        <div class="space-y-4">
            @forelse ($composition as $k)
                <div class="flex items-start justify-between">
                    <div class="flex items-start gap-2">
                        <span class="w-2 h-2 rounded-full bg-orange-500 mt-1.5"></span>
                        <div>
                            <p class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ ucfirst($k['name']) }}</p>
                            <p class="text-xs text-slate-400 dark:text-slate-500">{{ format_currency($k['amount']) }}</p>
                        </div>
                    </div>
                    <span class="text-sm font-semibold text-slate-700 dark:text-slate-300">{{ $k['percent'] }}%</span>
                </div>
            @empty
                <p class="text-sm text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No expenses recorded.' : 'Belum ada pengeluaran.' }}</p>
            @endforelse
        </div>
    </div>
</div>

{{-- DETAIL TRANSAKSI PERIODE --}}
<div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800">
    <div class="px-4 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800">
        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">
            {{ $period === 'daily'
                ? (($appSettings->bahasa ?? 'id') === 'en' ? 'Daily Transaction Details' : 'Detail Transaksi Harian')
                : (($appSettings->bahasa ?? 'id') === 'en' ? 'Transaction Details for the Selected Period' : 'Detail Transaksi Periode Terpilih') }}
        </h2>
        <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">
            {{ format_date_human($start) }}@if ($start->toDateString() !== $end->toDateString()) - {{ format_date_human($end) }}@endif
        </p>
    </div>

    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-400 uppercase tracking-wide bg-slate-50/50 dark:bg-slate-950/50">
                    <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Date' : 'Tanggal' }}</th>
                    <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Time' : 'Jam' }}</th>
                    <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Description' : 'Deskripsi' }}</th>
                    <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Category' : 'Kategori' }}</th>
                    <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Type' : 'Tipe' }}</th>
                    <th class="px-6 py-3 font-medium text-right">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Amount' : 'Nominal' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($reportTransactions as $transaction)
                    <tr class="table-row-enter hover:bg-slate-50 dark:hover:bg-slate-800/50" style="--motion-delay: {{ min($loop->index * 30, 360) }}ms">
                        <td class="px-6 py-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ format_date_human($transaction->tanggal) }}</td>
                        <td class="px-6 py-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $transaction->created_at?->format('H:i') ?? '-' }}</td>
                        <td class="px-6 py-4 font-medium text-slate-800 dark:text-slate-200">{{ $transaction->deskripsi ?: '-' }}</td>
                        <td class="px-6 py-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ ucfirst($transaction->kategori) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap {{ $transaction->tipe === 'masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500 dark:text-red-400' }}">
                            {{ $transaction->tipe === 'masuk'
                                ? (($appSettings->bahasa ?? 'id') === 'en' ? 'Cash Inflow' : 'Kas Masuk')
                                : (($appSettings->bahasa ?? 'id') === 'en' ? 'Cash Outflow' : 'Kas Keluar') }}
                        </td>
                        <td class="px-6 py-4 text-right font-semibold whitespace-nowrap {{ $transaction->tipe === 'masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500 dark:text-red-400' }}">
                            {{ $transaction->tipe === 'masuk' ? '+' : '-' }}{{ format_currency($transaction->nominal) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-4 text-sm text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No transactions match the selected period and search.' : 'Tidak ada transaksi sesuai periode dan pencarian.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-3 p-4">
        @forelse ($reportTransactions as $transaction)
            <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ format_date_human($transaction->tanggal) }} · {{ $transaction->created_at?->format('H:i') ?? '-' }}</p>
                    <p class="text-sm font-semibold {{ $transaction->tipe === 'masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500 dark:text-red-400' }}">
                        {{ $transaction->tipe === 'masuk' ? '+' : '-' }}{{ format_currency($transaction->nominal) }}
                    </p>
                </div>
                <p class="mt-2 text-sm font-medium text-slate-800 dark:text-slate-200">{{ $transaction->deskripsi ?: '-' }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ ucfirst($transaction->kategori) }}</p>
            </div>
        @empty
            <p class="text-sm text-slate-400 text-center py-4">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No transactions match the selected period and search.' : 'Tidak ada transaksi sesuai periode dan pencarian.' }}</p>
        @endforelse
    </div>
</div>

{{-- RINGKASAN BUKU KAS BULANAN --}}
<div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800">
    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Cash Book Summary for the Selected Period' : 'Ringkasan Buku Kas Periode Terpilih' }}</h2>
    </div>

    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-400 uppercase tracking-wide bg-slate-50/50 dark:bg-slate-950/50">
                    <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Cash Account' : 'Rekening Kas' }}</th>
                    <th class="px-6 py-3 font-medium text-right">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Initial Balance' : 'Saldo Awal' }}</th>
                    <th class="px-6 py-3 font-medium text-right">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Income' : 'Pemasukan' }}</th>
                    <th class="px-6 py-3 font-medium text-right">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Expense' : 'Pengeluaran' }}</th>
                    <th class="px-6 py-3 font-medium text-right">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Final Balance' : 'Saldo Akhir' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($recap as $r)
                    <tr class="table-row-enter hover:bg-slate-50 dark:hover:bg-slate-800/50" style="--motion-delay: {{ min($loop->index * 30, 360) }}ms">
                        <td class="px-6 py-4 font-semibold text-slate-800 dark:text-slate-200 whitespace-nowrap">{{ $r['account'] }}</td>
                        <td class="px-6 py-4 text-right text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ format_currency($r['initial']) }}</td>
                        <td class="px-6 py-4 text-right text-emerald-600 dark:text-emerald-400 font-medium whitespace-nowrap">{{ format_currency($r['income']) }}</td>
                        <td class="px-6 py-4 text-right text-red-500 dark:text-red-400 font-medium whitespace-nowrap">{{ format_currency($r['expense']) }}</td>
                        <td class="px-6 py-4 text-right font-bold text-slate-900 dark:text-slate-100 whitespace-nowrap">{{ format_currency($r['final']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-4 text-sm text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No report data available.' : 'Belum ada data laporan.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-3">
        @forelse ($recap as $r)
            <div class="app-card table-row-enter bg-slate-50 dark:bg-slate-800/40 rounded-lg p-4 border border-slate-100 dark:border-slate-800" style="--motion-delay: {{ min($loop->index * 30, 360) }}ms">
                <p class="font-semibold text-slate-800 dark:text-slate-200 text-sm mb-3">{{ $r['account'] }}</p>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 dark:text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Initial Balance' : 'Saldo Awal' }}</span>
                        <span class="text-slate-600 dark:text-slate-300">{{ format_currency($r['initial']) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 dark:text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Income' : 'Pemasukan' }}</span>
                        <span class="text-emerald-600 dark:text-emerald-400 font-medium">{{ format_currency($r['income']) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 dark:text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Expense' : 'Pengeluaran' }}</span>
                        <span class="text-red-500 dark:text-red-400 font-medium">{{ format_currency($r['expense']) }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-200 dark:border-slate-700">
                        <span class="text-slate-700 dark:text-slate-200 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Final Balance' : 'Saldo Akhir' }}</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100">{{ format_currency($r['final']) }}</span>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-400 text-center py-6">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No report data available.' : 'Belum ada data laporan.' }}</p>
        @endforelse
    </div>
</div>

@if (count($flux) > 0)
<script>
    document.addEventListener('livewire:navigated', function () {
        const ctx = document.getElementById('netCashflowChart');
        if (!ctx) return;

        const isDarkMode = document.documentElement.classList.contains('dark');
        const textColor = isDarkMode ? '#94a3b8' : '#64748b';
        const gridColor = isDarkMode ? 'rgba(51, 65, 85, 0.4)' : 'rgba(226, 232, 240, 0.8)';
        const isDaily = @json($period === 'daily');
        const dailyComparison = @json($dailyComparison);
        const fluxData = @json($flux);
        const incomeLabel = @json(($appSettings->bahasa ?? 'id') === 'en' ? 'Cash Inflow' : 'Kas Masuk');
        const expenseLabel = @json(($appSettings->bahasa ?? 'id') === 'en' ? 'Cash Outflow' : 'Kas Keluar');

        function currencySettings() {
            const isUsd = (window.__APP_SETTINGS__ && window.__APP_SETTINGS__.mata_uang === 'usd');
            return {
                isUsd,
                sym: isUsd ? '$' : 'Rp',
                locale: isUsd ? 'en-US' : 'id-ID',
            };
        }

        function formatCurrencyValue(value) {
            const settings = currencySettings();
            const formatted = new Intl.NumberFormat(settings.locale).format(Math.abs(value));
            return `${value < 0 ? '-' : ''}${settings.sym} ${formatted}`;
        }

        function formatAxisValue(value) {
            const settings = currencySettings();
            const absolute = Math.abs(value);
            let scale = 1;
            let suffix = '';

            if (settings.isUsd) {
                if (absolute >= 1000000000000) {
                    scale = 1000000000000;
                    suffix = ' T';
                } else if (absolute >= 1000000000) {
                    scale = 1000000000;
                    suffix = ' B';
                } else if (absolute >= 1000000) {
                    scale = 1000000;
                    suffix = ' M';
                } else if (absolute >= 1000) {
                    scale = 1000;
                    suffix = ' K';
                }
            } else if (absolute >= 1000000000000) {
                scale = 1000000000000;
                suffix = ' T';
            } else if (absolute >= 1000000000) {
                scale = 1000000000;
                suffix = ' M';
            } else if (absolute >= 1000000) {
                scale = 1000000;
                suffix = ' jt';
            } else if (absolute >= 1000) {
                scale = 1000;
                suffix = ' rb';
            }

            const formatted = new Intl.NumberFormat(settings.locale, {
                maximumFractionDigits: 1,
            }).format(absolute / scale);

            return `${value < 0 ? '-' : ''}${settings.sym} ${formatted}${suffix}`;
        }

        const chartData = isDaily
            ? {
                labels: [@json(format_date_human($start))],
                datasets: [
                    {
                        label: incomeLabel,
                        data: [dailyComparison.income],
                        backgroundColor: '#10b981',
                        borderRadius: 8,
                        borderSkipped: false,
                    },
                    {
                        label: expenseLabel,
                        data: [dailyComparison.expense],
                        backgroundColor: '#ef4444',
                        borderRadius: 8,
                        borderSkipped: false,
                    },
                ],
            }
            : {
                labels: fluxData.map(f => f.label),
                datasets: [{
                    label: 'Net Cashflow',
                    data: fluxData.map(f => f.value),
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.12)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#2563eb',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointHoverBackgroundColor: '#ffffff',
                    pointHoverBorderColor: '#2563eb',
                    pointRadius: 4,
                    pointHoverRadius: 6,
                }],
            };

        const cashflowChart = new Chart(ctx, {
            type: isDaily ? 'bar' : 'line',
            data: chartData,
            plugins: isDaily ? [] : [window.cashflowLineRevealPlugin],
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
                        display: isDaily
                    },
                    tooltip: {
                        backgroundColor: isDarkMode ? '#0f172a' : '#1e293b',
                        titleColor: '#f8fafc',
                        bodyColor: '#f8fafc',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function (context) {
                                const prefix = context.dataset.label ? context.dataset.label + ': ' : '';
                                return ' ' + prefix + formatCurrencyValue(context.raw);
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
                                size: 11
                            }
                        }
                    },
                    y: {
                        beginAtZero: isDaily,
                        grid: {
                            color: gridColor
                        },
                        ticks: {
                            color: textColor,
                            font: {
                                size: 11
                            },
                            callback: formatAxisValue,
                            maxTicksLimit: 6,
                        }
                    }
                }
            }
        });
        if (!isDaily) {
            window.animateCashflowLine(cashflowChart);
        }
    });
</script>
@endif
@endsection