<div id="proyekDetailModal" class="fixed inset-0 z-50 flex items-center justify-center hidden px-3 sm:px-4" role="dialog" aria-modal="true" aria-labelledby="proyekDetailModalTitle">
    <div id="proyekDetailModalBackdrop" onclick="closeProyekDetail()" class="modal-backdrop fixed inset-0 bg-slate-900/40 backdrop-blur-sm opacity-0"></div>

    <section id="proyekDetailModalBox" class="modal-box relative flex flex-col bg-white dark:bg-slate-900 dark:border dark:border-slate-800 rounded-2xl shadow-xl w-full max-w-[750px] max-h-[calc(100dvh_-_1.5rem)] z-10 overflow-hidden transform scale-95 opacity-0">
        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-950/50">
            <div class="min-w-0">
                <h3 id="proyekDetailModalTitle" class="font-bold text-base sm:text-lg text-slate-800 dark:text-slate-100">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Project Details' : 'Detail Proyek' }}
                </h3>
                <p id="proyekDetailName" class="text-sm text-slate-500 dark:text-slate-400 truncate"></p>
            </div>
            <button type="button" onclick="closeProyekDetail()" aria-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Close' : 'Tutup' }}" class="shrink-0 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-4 sm:px-6 py-5 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'CATEGORY' : 'KATEGORI' }}</p>
                    <p id="proyekDetailCategory" class="mt-1 text-sm font-medium text-slate-800 dark:text-slate-200 break-words"></p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TARGET SCHEDULE' : 'TARGET WAKTU' }}</p>
                    <p id="proyekDetailSchedule" class="mt-1 text-sm font-medium text-slate-800 dark:text-slate-200 break-words"></p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'PROJECT LEAD' : 'PENANGGUNG JAWAB' }}</p>
                    <p id="proyekDetailLead" class="mt-1 text-sm font-medium text-slate-800 dark:text-slate-200 break-words"></p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'RELATED DEPARTMENTS' : 'DEPARTEMEN TERKAIT' }}</p>
                    <p id="proyekDetailDepartments" class="mt-1 text-sm font-medium text-slate-800 dark:text-slate-200 break-words"></p>
                </div>
                <div class="sm:col-span-2 min-w-0">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'DESCRIPTION' : 'DESKRIPSI' }}</p>
                    <p id="proyekDetailDescription" class="mt-1 text-sm text-slate-700 dark:text-slate-300 whitespace-pre-wrap break-words"></p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/40 p-3">
                    <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'BUDGET CEILING' : 'PAGU ANGGARAN' }}</p>
                    <p id="proyekDetailBudget" class="mt-1 text-sm font-bold text-slate-800 dark:text-slate-100 break-words"></p>
                </div>
                <div class="rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/40 p-3">
                    <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'ABSORBED' : 'TERSERAP' }}</p>
                    <p id="proyekDetailSpent" class="mt-1 text-sm font-bold text-emerald-600 dark:text-emerald-400 break-words"></p>
                </div>
                <div class="rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/40 p-3">
                    <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'REMAINING BUDGET' : 'SISA ANGGARAN' }}</p>
                    <p id="proyekDetailRemaining" class="mt-1 text-sm font-bold text-orange-500 dark:text-orange-400 break-words"></p>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between gap-3 text-xs mb-1.5">
                    <span class="font-medium text-slate-500 dark:text-slate-400">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'BUDGET ABSORPTION' : 'PENYERAPAN ANGGARAN' }}</span>
                    <span id="proyekDetailProgressLabel" class="font-semibold text-orange-500"></span>
                </div>
                <div class="w-full h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div id="proyekDetailProgressBar" class="h-full bg-orange-500 rounded-full transition-all"></div>
                </div>
            </div>

            <div>
                <h4 class="text-sm font-semibold text-slate-800 dark:text-slate-200 mb-3">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'RELATED TRANSACTIONS' : 'TRANSAKSI TERKAIT' }}
                </h4>
                <div id="proyekDetailTransactions" class="space-y-2"></div>
            </div>
        </div>
    </section>
</div>
