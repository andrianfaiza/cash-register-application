@extends('layouts.app')

@section('title', (($appSettings->bahasa ?? 'id') === 'en' ? 'Search Results' : 'Hasil Pencarian') . ' - "' . $query . '"')
@section('page-title', (($appSettings->bahasa ?? 'id') === 'en' ? 'Search Results' : 'Hasil Pencarian') . ' - "' . $query . '"')
@section('description', 'Menampilkan hasil pencarian untuk kata kunci: "' . $query . '"')

@section('content')
<div class="space-y-6">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6">
        <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100 mb-4">
            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Search Results' : 'Hasil Pencarian' }} "{{ $query }}"
        </h2>
        @if ($query === '')
            <p class="text-sm text-slate-500">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Enter a keyword in the top search bar to search for transactions or projects.' : 'Masukkan kata kunci pada kolom pencarian topbar untuk mencari transaksi atau proyek.' }}</p>
        @else
            <p class="text-sm text-slate-500 mb-6">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Found '.$transactions->total().' transactions and '.$projects->total().' projects matching your search.' : 'Ditemukan '.$transactions->total().' transaksi dan '.$projects->total().' proyek yang cocok.' }}</p>
        @endif
    </div>

    @if ($query !== '')
        {{-- TRANSAKSI MATCHES --}}
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6">
            <h3 class="text-md font-bold text-slate-800 dark:text-slate-200 mb-4">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Transactions' : 'Transaksi' }}</h3>
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 uppercase border-b border-slate-100 dark:border-slate-700">
                            <th class="pb-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Date' : 'Tanggal' }}</th>
                            <th class="pb-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Description' : 'Deskripsi' }}</th>
                            <th class="pb-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Category' : 'Kategori' }}</th>
                            <th class="pb-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Status' : 'Status' }}</th>
                            <th class="pb-3 text-right">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Amount' : 'Nominal' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse ($transactions as $t)
                            <tr>
                                <td class="py-3 text-slate-500 whitespace-nowrap">{{ format_app_date($t->tanggal) }}</td>
                                <td class="py-3 font-medium text-slate-800 dark:text-slate-200">{{ $t->deskripsi ?: (($appSettings->bahasa ?? 'id') === 'en' ? 'No description available.' : 'Tanpa deskripsi') }}</td>
                                <td class="py-3 text-orange-500 whitespace-nowrap">{{ ucfirst($t->kategori) }}</td>
                                <td class="py-3">
                                    <span class="inline-block text-xs font-semibold px-2.5 py-1 rounded-full {{ $t->status === 'Sukses' ? 'bg-emerald-100 text-emerald-700' : ($t->status === 'Pending' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                                        {{ transaction_status_label($t->status) }}
                                    </span>
                                </td>
                                <td class="py-3 text-right font-semibold whitespace-nowrap {{ $t->tipe === 'keluar' ? 'text-red-500' : 'text-emerald-600' }}">
                                    {{ $t->tipe === 'keluar' ? '-' : '+' }}{{ format_currency($t->nominal) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-slate-400">
                                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No transactions found.' : 'Tidak ada transaksi yang ditemukan.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="md:hidden space-y-3">
                @forelse ($transactions as $t)
                    <div class="bg-slate-50 dark:bg-slate-800/40 rounded-lg p-3 border border-slate-100 dark:border-slate-800">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ format_app_date($t->tanggal) }}</span>
                            <span class="inline-block text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $t->status === 'Sukses' ? 'bg-emerald-100 text-emerald-700' : ($t->status === 'Pending' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                                {{ transaction_status_label($t->status) }}
                            </span>
                        </div>
                        <p class="font-medium text-slate-800 dark:text-slate-200 text-sm mb-1">{{ $t->deskripsi ?: (($appSettings->bahasa ?? 'id') === 'en' ? 'No description available.' : 'Tanpa deskripsi') }}</p>
                        <div class="flex items-center justify-between">
                            <span class="text-orange-500 font-medium text-xs">{{ ucfirst($t->kategori) }}</span>
                            <span class="font-semibold text-sm {{ $t->tipe === 'keluar' ? 'text-red-500' : 'text-emerald-600' }}">
                                {{ $t->tipe === 'keluar' ? '-' : '+' }}{{ format_currency($t->nominal) }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400 text-center py-6">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No transactions found.' : 'Tidak ada transaksi yang ditemukan.' }}
                    </p>
                @endforelse
            </div>

            {{-- PAGINATION TRANSAKSI --}}
            @if ($transactions->hasPages())
                <div class="flex items-center justify-between gap-3 pt-4 mt-4 border-t border-slate-100 dark:border-slate-700">
                    <p class="text-xs text-slate-400">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Showing '.$transactions->count().' of '.$transactions->total().' transactions' : 'Menampilkan '.$transactions->count().' dari '.$transactions->total().' transaksi' }}
                    </p>
                    <div class="flex items-center gap-2">
                        <a href="{{ $transactions->previousPageUrl() ?: '#' }}" class="text-xs font-medium text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 px-3 py-1.5 rounded-md border border-slate-200 dark:border-slate-800 {{ $transactions->onFirstPage() ? 'pointer-events-none opacity-40' : '' }}">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Previous' : 'Sebelumnya' }}
                        </a>
                        <span class="w-7 h-7 flex items-center justify-center rounded-md bg-slate-950 dark:bg-slate-800 text-white text-xs font-semibold">{{ $transactions->currentPage() }}</span>
                        <a href="{{ $transactions->nextPageUrl() ?: '#' }}" class="text-xs font-medium text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 px-3 py-1.5 rounded-md border border-slate-200 dark:border-slate-800 {{ $transactions->hasMorePages() ? '' : 'pointer-events-none opacity-40' }}">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Next' : 'Selanjutnya' }}
                        </a>
                    </div>
                </div>
            @endif
        </div>

        {{-- PROYEK MATCHES --}}
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6">
            <h3 class="text-md font-bold text-slate-800 dark:text-slate-200 mb-4">
                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Project Matches' : 'Proyek yang Cocok' }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse ($projects as $p)
                    <div class="border border-slate-200 dark:border-slate-700 rounded-xl p-4">
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $p->nama_proyek }}</p>
                        <p class="text-xs text-slate-400 mt-1 mb-3">{{ $p->deskripsi ?: (($appSettings->bahasa ?? 'id') === 'en' ? 'No description available.' : 'Tidak ada deskripsi.') }}</p>
                        <div class="flex items-center justify-between text-xs text-slate-500">
                            <span>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Budget:' : 'Pagu:' }} {{ format_currency($p->pagu_anggaran) }}</span>
                            <span class="text-orange-500 font-semibold">{{ ucfirst($p->kategori_proyek) }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400 col-span-3">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No matching projects found.' : 'Tidak ada proyek yang cocok.' }}
                    </p>
                @endforelse
            </div>

            {{-- PAGINATION PROYEK --}}
            @if ($projects->hasPages())
                <div class="flex items-center justify-between gap-3 pt-4 mt-4 border-t border-slate-100 dark:border-slate-700">
                    <p class="text-xs text-slate-400">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Showing' : 'Menampilkan' }} {{ $projects->count() }} {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'of' : 'dari' }} {{ $projects->total() }} {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'projects' : 'proyek' }}
                    </p>
                    <div class="flex items-center gap-2">
                        <a href="{{ $projects->previousPageUrl() ?: '#' }}" class="text-xs font-medium text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 px-3 py-1.5 rounded-md border border-slate-200 dark:border-slate-800 {{ $projects->onFirstPage() ? 'pointer-events-none opacity-40' : '' }}">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Previous' : 'Sebelumnya' }}
                        </a>
                        <span class="w-7 h-7 flex items-center justify-center rounded-md bg-slate-950 dark:bg-slate-800 text-white text-xs font-semibold">{{ $projects->currentPage() }}</span>
                        <a href="{{ $projects->nextPageUrl() ?: '#' }}" class="text-xs font-medium text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 px-3 py-1.5 rounded-md border border-slate-200 dark:border-slate-800 {{ $projects->hasMorePages() ? '' : 'pointer-events-none opacity-40' }}">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Next' : 'Selanjutnya' }}
                        </a>
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
