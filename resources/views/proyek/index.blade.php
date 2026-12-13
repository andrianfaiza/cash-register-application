@extends('layouts.app')

@section('title', ($appSettings->bahasa ?? 'id') === 'en' ? 'Projects' : 'Proyek')
@section('page-title', ($appSettings->bahasa ?? 'id') === 'en' ? 'Projects' : 'Proyek')
@section('description', ($appSettings->bahasa ?? 'id') === 'en' ? 'Monitor project budgets, budget realization, and remaining allocations.' : 'Memantau dana khusus proyek, penyerapan anggaran secara berkala, dan sisa alokasi.')
@section('content')

<div class="block lg:hidden mb-6">
<!-- Main dark summary card -->
<div class="bg-slate-900 text-white rounded-2xl p-5 shadow-lg">
    <!-- Main budget ceiling -->
    <div class="mb-5">
        <p class="text-xs uppercase tracking-wider text-slate-400 font-semibold">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TOTAL PROJECT BUDGET CEILING' : 'TOTAL PAGU ANGGARAN PROYEK' }}</p>
        <h2 class="text-2xl  text-slate-400 font-bold mt-1">{{ format_currency($totalBudget) }}</h2>
        <p class="text-[11px] text-slate-400 mt-1">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Budgeted across ' . $projects->where('status', 'aktif')->count() . ' active projects' : 'Dianggarkan dalam ' . $projects->where('status', 'aktif')->count() . ' proyek aktif' }}</p>
    </div>

    <!-- Budget realization and remaining balance -->
    <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-800">
        <!-- Budget realization -->
        <div class="app-card bg-slate-800/60 rounded-xl p-3 border border-slate-700/50">
            <p class="text-[10px] uppercase font-semibold text-slate-400 block">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'BUDGET REALIZATION' : 'REALISASI PENYERAPAN' }}</p>
            <h2 class="text-sm font-bold text-slate-400 mt-0.5 block">{{ format_currency($totalSpent) }}</h2>
            <p class="text-[9px] text-slate-400 block mt-0.5">{{ ($appSettings->bahasa ?? 'id') === 'en' ? $persentaseRealisasi . ' of total ceiling' : $persentaseRealisasi . ' dari total pagu' }}</p>
            @if ($isOverBudget)
                <p class="text-[9px] font-semibold text-rose-400 block mt-1">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Over budget' : 'Melebihi pagu' }}</p>
            @endif
        </div>

        <!-- Remaining project balance -->
        <div class="app-card bg-slate-800/60 rounded-xl p-3 border border-slate-700/50">
            <p class="text-[10px] uppercase font-semibold text-slate-400 block">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'REMAINING PROJECT BALANCE' : 'SISA SALDO PROYEK' }}</p>
            <p class="text-sm font-bold text-rose-400 mt-0.5 block">{{ format_currency($remainingBudget) }}</p>
            <p class="text-[9px] text-slate-400 block mt-0.5">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Available to disburse' : 'Tersedia untuk dicairkan' }}</p>
        </div>
    </div>
</div>
</div>

{{-- SUMMARY CARDS --}}
<div class="hidden md:grid grid-cols-1 md:grid-cols-3 gap-5">
    <div class="bg-slate-900 text-white rounded-2xl p-6 shadow-sm border border-slate-800 flex flex-col justify-between">
         <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TOTAL PROJECT BUDGET CEILING' : 'TOTAL PAGU ANGGARAN PROYEK' }}</p>
        <p class="text-2xl font-bold text-white dark:text-slate-100 mt-3">{{ format_currency($totalBudget) }}</p>
        <p class="text-xs text-slate-400 dark:text-slate-500 mt-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Budgeted across ' . $projects->where('status', 'aktif')->count() . ' active projects' : 'Dianggarkan dalam ' . $projects->where('status', 'aktif')->count() . ' proyek aktif' }}</p>
    </div>

    <!-- Budget realization card -->
    <div class="app-card bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col justify-between">
        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'BUDGET REALIZATION' : 'REALISASI PENYERAPAN' }}</p>
        <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-3">{{ format_currency($totalSpent) }}</p>
        <p class="text-xs text-slate-400 dark:text-slate-500 mt-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? $persentaseRealisasi . ' of total ceiling' : $persentaseRealisasi . ' dari total pagu' }}</p>
        @if ($isOverBudget)
            <p class="text-xs font-semibold text-rose-500 mt-1">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Over budget' : 'Melebihi pagu' }}</p>
        @endif
    </div>

    <!-- Remaining project balance card -->
    <div class="app-card bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col justify-between">
        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'REMAINING PROJECT BALANCE' : 'SISA SALDO PROYEK' }}</p>
        <p class="text-2xl font-bold text-orange-500 dark:text-orange-400 mt-3">{{ format_currency($remainingBudget) }}</p>
        <p class="text-xs text-slate-400 dark:text-slate-500 mt-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Available to disburse' : 'Tersedia untuk dicairkan' }}</p>
    </div>
</div>

{{-- PROJECT LIST --}}
<div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
    <div class="flex items-center justify-between mb-5">
        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Active Projects & Absorption' : 'Daftar Proyek Aktif & Penyerapan' }}</h2>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="toggleHapusMode()"
                id="btnHapusProyek"
                title="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Delete Projects' : 'Hapus Proyek' }}"
                data-label-delete="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Delete' : 'Hapus' }}"
                data-label-delete-selected="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Delete Selected' : 'Hapus Terpilih' }}"
                data-confirm-delete="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Delete :count selected project(s)?' : 'Hapus :count proyek terpilih?' }}"
                class="flex items-center gap-2 bg-white dark:bg-slate-900 hover:bg-red-50 dark:hover:bg-red-950/50 text-red-500 border border-red-200 dark:border-red-900/50 hover:border-red-300 text-sm font-medium px-4 py-2 rounded-lg transition-colors"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Delete' : 'Hapus' }}
            </button>
            <button
                type="button"
                onclick="openProyekModal()"
                class="fixed bottom-20 right-4 sm:right-6 z-50 w-12 h-12 rounded-full flex items-center justify-center bg-blue-600 hover:bg-blue-500 shadow-xl shadow-blue-600/40 border border-blue-400/30 active:scale-95 transition-all sm:static sm:z-auto sm:w-auto sm:h-auto sm:rounded-lg sm:inline-flex sm:gap-2 sm:bg-slate-950 dark:sm:bg-blue-600 sm:hover:bg-slate-800 dark:sm:hover:bg-blue-700 sm:shadow-none sm:border-none sm:px-4 sm:py-2 text-white text-sm font-medium shrink-0"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span class="hidden sm:inline whitespace-nowrap">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Initiate Project' : 'Inisiasi Proyek' }}
                </span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @forelse ($projects as $project)
            <div class="app-card table-row-enter border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40 rounded-xl p-4 relative" style="--motion-delay: {{ min($loop->index * 30, 360) }}ms">
                <div class="hapus-col hidden absolute top-3 left-3">
                    <input type="checkbox" name="proyek_ids[]" value="{{ $project->id }}" class="proyek-checkbox rounded border-slate-300">
                </div>
                <div class="flex justify-between items-center gap-2">
                    <button
                        type="button"
                        onclick="openProyekDetail({{ $project->id }})"
                        title="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'View project details' : 'Lihat detail proyek' }}"
                        aria-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'View details for ' . $project->nama_proyek : 'Lihat detail ' . $project->nama_proyek }}"
                        class="text-sm font-semibold text-slate-800 dark:text-slate-100 text-left truncate cursor-pointer"
                    >{{ $project->nama_proyek }}</button>
                    <button
                        type="button"
                        title="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Edit Project' : 'Edit Proyek' }}"
                        onclick="editProyek({{ $project->id }})"
                        class="w-7 h-7 flex items-center justify-center rounded-md text-slate-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/50 transition-colors shrink-0"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </button>
                </div>
                <p class="text-xs text-slate-400 dark:text-slate-500 mt-1 mb-4 truncate">{{ $project->deskripsi ?: (($appSettings->bahasa ?? 'id') === 'en' ? 'No description.' : 'Tidak ada deskripsi.') }}</p>

                <div class="flex items-center justify-between text-[11px] text-slate-400 mb-1.5">
                    <span>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Absorption' : 'Penyerapan' }}</span>
                    <span class="font-semibold {{ $project->is_over_budget ? 'text-rose-500' : 'text-orange-500' }}">{{ number_format($project->raw_progress, 1, ',', '.') }}%</span>
                </div>
                <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mb-4">
                    <div class="h-full {{ $project->is_over_budget ? 'bg-rose-500' : 'bg-orange-500' }} rounded-full" style="width: {{ $project->progress }}%" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $project->progress }}"></div>
                </div>
                @if ($project->is_over_budget)
                    <p class="text-[10px] font-semibold text-rose-500 mb-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Over budget' : 'Melebihi pagu' }}</p>
                @endif

                <div class="flex items-center justify-between text-xs">
                    <div>
                        <p class="text-slate-400 dark:text-slate-500">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Absorbed' : 'Terserap' }}</p>
                        <p class="font-semibold text-slate-800 dark:text-slate-200">{{ format_currency($project->spent) }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-slate-400 dark:text-slate-500">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Total Ceiling' : 'Total Pagu' }}</p>
                        <p class="font-semibold text-slate-800 dark:text-slate-200">{{ format_currency($project->pagu_anggaran) }}</p>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No projects yet.' : 'Belum ada proyek.' }}</p>
        @endforelse
    </div>
</div>

@include('proyek.create')
@include('proyek.detail')

<form id="deleteProyekForm" method="POST" action="{{ route('proyek.destroy') }}" class="hidden">
    @csrf
    @method('DELETE')
    <div id="deleteProyekIds"></div>
</form>

<script id="proyekData" type="application/json">@json($proyekData)</script>
<script>
    window.proyekRoutes = {
        store: @json(route('proyek.store')),
        update: @json(url('proyek')),
        destroy: @json(route('proyek.destroy')),
    };
</script>
@endsection