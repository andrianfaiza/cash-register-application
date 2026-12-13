@extends('layouts.app')

@section('title', ($appSettings->bahasa ?? 'id') === 'en' ? 'Cash Audit Log' : 'Audit & Pengawasan Kas')
@section('page-title', ($appSettings->bahasa ?? 'id') === 'en' ? 'Cash Audit Log' : 'Audit & Pengawasan Kas')
@section('description', ($appSettings->bahasa ?? 'id') === 'en' ? 'Monitor transaction changes, deleted records, and balance anomalies.' : 'Pantau perubahan transaksi, transaksi yang dihapus, dan anomali saldo kas.')

@section('content')
    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    @if ($saldoKonsolidasi < 0 || $negativeAccounts->isNotEmpty())
        <div class="rounded-xl border border-red-300 bg-red-50 px-5 py-4 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
            <p class="font-bold">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Negative Balance Warning' : 'Peringatan Saldo Minus Terdeteksi' }}</p>
            @if ($saldoKonsolidasi < 0)
                <p class="mt-1">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Consolidated cash balance is currently negative:' : 'Saldo kas konsolidasi saat ini minus:' }} <strong>{{ format_currency($saldoKonsolidasi) }}</strong></p>
            @endif
            @if ($negativeAccounts->isNotEmpty())
                <ul class="mt-1 list-disc list-inside">
                    @foreach ($negativeAccounts as $acc)
                        <li>{{ $acc->rekening_id }}: <strong>{{ format_currency((int) $acc->saldo) }}</strong></li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-xs font-medium text-slate-400 uppercase">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Consolidated Balance' : 'Saldo Konsolidasi' }}</p>
            <p class="mt-2 text-2xl font-bold {{ $saldoKonsolidasi < 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-slate-100' }}">{{ format_currency($saldoKonsolidasi) }}</p>
        </div>
        <div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-xs font-medium text-slate-400 uppercase">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Total Income' : 'Total Pemasukan' }}</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ format_currency($pemasukan) }}</p>
        </div>
        <div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-xs font-medium text-slate-400 uppercase">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Total Expense' : 'Total Pengeluaran' }}</p>
            <p class="mt-2 text-2xl font-bold text-red-500 dark:text-red-400">{{ format_currency($pengeluaran) }}</p>
        </div>
    </div>

    {{-- TRANSAKSI YANG DIHAPUS (SOFT DELETE) --}}
    <div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Deleted Transactions (Soft Delete)' : 'Transaksi yang Dihapus (Soft Delete)' }}</h2>
            <span class="text-xs text-slate-400">{{ $trashedTransactions->count() }} {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'records' : 'data' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide bg-slate-50/50 dark:bg-slate-950/50">
                        <th class="px-6 py-3 font-medium">ID</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Date' : 'Tanggal' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Type' : 'Tipe' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Amount' : 'Nominal' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Responsible' : 'Penanggung Jawab' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Deleted At' : 'Dihapus Pada' }}</th>
                        <th class="px-6 py-3 font-medium text-right">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Action' : 'Aksi' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($trashedTransactions as $item)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                            <td class="px-6 py-3 text-slate-500">#{{ $item->id }}</td>
                            <td class="px-6 py-3 text-slate-700 dark:text-slate-300">{{ $item->tanggal->format('d/m/Y') }}</td>
                            <td class="px-6 py-3">{{ ucfirst($item->tipe) }}</td>
                            <td class="px-6 py-3 font-semibold {{ $item->tipe === 'masuk' ? 'text-emerald-600' : 'text-red-500' }}">{{ format_currency($item->nominal) }}</td>
                            <td class="px-6 py-3 text-slate-700 dark:text-slate-300">{{ $item->responsible?->name ?? $item->creator?->name ?? '-' }}</td>
                            <td class="px-6 py-3 text-slate-500">{{ $item->deleted_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="px-6 py-3 text-right">
                                <form method="POST" action="{{ route('dashboard.audit.restore', $item->id) }}">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white cursor-pointer">
                                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Restore' : 'Pulihkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-sm text-slate-400 text-center">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No deleted transactions.' : 'Tidak ada transaksi yang dihapus.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- LOG AKTIVITAS TRANSAKSI --}}
    <div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
            <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Transaction Activity Log' : 'Log Aktivitas Transaksi' }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide bg-slate-50/50 dark:bg-slate-950/50">
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Time' : 'Waktu' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Actor' : 'Pelaku' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Event' : 'Aksi' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Transaction' : 'Transaksi' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Details' : 'Detail Perubahan' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($activities as $activity)
                        @php
                            $attrs = $activity->properties->get('attributes', []);
                            $old = $activity->properties->get('old', []);
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                            <td class="px-6 py-3 text-slate-500 whitespace-nowrap">{{ $activity->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="px-6 py-3 font-medium text-slate-800 dark:text-slate-200 whitespace-nowrap">{{ $activity->causer instanceof \App\Models\User ? $activity->causer->name : '-' }}</td>
                            <td class="px-6 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $activity->event === 'deleted' ? 'bg-red-100 text-red-700 dark:bg-red-950/60 dark:text-red-300' : ($activity->event === 'updated' ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300') }}">
                                    {{ strtoupper((string) $activity->event) }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">#{{ $activity->subject_id }}</td>
                            <td class="px-6 py-3 text-xs text-slate-600 dark:text-slate-300">
                                @if (is_array($attrs) && count($attrs) > 0)
                                    @foreach ($attrs as $key => $val)
                                        <div>
                                            <span class="font-semibold">{{ $key }}:</span>
                                            @if (is_array($old) && array_key_exists($key, $old))
                                                <span class="line-through text-slate-400">{{ is_scalar($old[$key]) ? $old[$key] : json_encode($old[$key]) }}</span>
                                                &rarr;
                                            @endif
                                            <span>{{ is_scalar($val) ? $val : json_encode($val) }}</span>
                                        </div>
                                    @endforeach
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-sm text-slate-400 text-center">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No activity logs yet.' : 'Belum ada log aktivitas.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($activities->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-800">
                {{ $activities->links() }}
            </div>
        @endif
    </div>
@endsection
