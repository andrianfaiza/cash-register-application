<style>
    .modal-backdrop, .modal-box { transition: opacity .2s ease, transform .2s ease; }
</style>

<div id="proyekModal" class="fixed inset-0 z-50 flex items-center justify-center hidden px-3 sm:px-4" role="dialog" aria-modal="true">
    {{-- Backdrop --}}
    <div id="proyekModalBackdrop" onclick="closeProyekModal()" class="modal-backdrop fixed inset-0 bg-slate-900/40 backdrop-blur-sm opacity-0"></div>

    {{-- Modal Box --}}
    <div id="proyekModalBox" class="modal-box relative flex flex-col bg-white dark:bg-slate-900 dark:border dark:border-slate-800 rounded-2xl shadow-xl w-full max-w-[750px] max-h-[calc(100dvh_-_1.5rem)] z-10 overflow-hidden transform scale-95 opacity-0">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-950/50">
            <h3 id="proyekModalTitle" data-title-add="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Add New Project' : 'Tambah Proyek Baru' }}" data-title-edit="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Edit Project' : 'Edit Proyek' }}" class="font-bold text-base sm:text-lg text-slate-800 dark:text-slate-100"></h3>
            <button type="button" onclick="closeProyekModal()" aria-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Close' : 'Tutup' }}" class="shrink-0 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="proyekForm" method="POST" action="{{ route('proyek.store') }}" data-open-on-errors="{{ $errors->any() ? 'true' : 'false' }}" onsubmit="return handleProyekSubmit(event)" class="flex min-h-0 flex-1 flex-col">
            @csrf

            <div class="min-h-0 flex-1 overflow-y-auto px-4 sm:px-6 py-6 space-y-6">
                @if ($errors->any())
                    <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300" role="alert">
                        <p class="font-semibold">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Please check the following fields:' : 'Periksa kembali data berikut:' }}</p>
                        <ul class="mt-1 list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- PROJECT IDENTITY --}}
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-6 h-6 flex items-center justify-center rounded bg-amber-100 dark:bg-amber-950/80 text-amber-600 dark:text-amber-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h3.586a1 1 0 01.707.293l1.414 1.414a1 1 0 00.707.293H19a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                            </svg>
                        </span>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 tracking-wide">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'PROJECT IDENTITY' : 'IDENTITAS PROYEK' }}
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4 [&>div]:min-w-0">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'PROJECT NAME' : 'NAMA PROYEK' }}
                            </label>
                            <input type="text" name="nama_proyek" value="{{ old('nama_proyek') }}" required placeholder="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Enter project name...' : 'Masukkan nama proyek...' }}"
                                class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'PROJECT CATEGORY' : 'KATEGORI PROYEK' }}
                            </label>
                            <select name="kategori_proyek" required class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-600 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="" disabled @selected(! old('kategori_proyek'))>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Select category...' : 'Pilih kategori...' }}</option>
                                <option value="infrastruktur" @selected(old('kategori_proyek') === 'infrastruktur')>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Infrastructure' : 'Infrastruktur' }}</option>
                                <option value="teknologi" @selected(old('kategori_proyek') === 'teknologi')>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Technology & Systems' : 'Teknologi & Sistem' }}</option>
                                <option value="renovasi" @selected(old('kategori_proyek') === 'renovasi')>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Renovation' : 'Renovasi' }}</option>
                                <option value="k3" @selected(old('kategori_proyek') === 'k3')>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Health & Environment' : 'K3 & Lingkungan' }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'SHORT DESCRIPTION' : 'DESKRIPSI SINGKAT' }}
                        </label>
                        <textarea name="deskripsi" rows="3" placeholder="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Explain the project scope and goals...' : 'Jelaskan cakupan proyek dan tujuan yang ingin dicapai...' }}"
                            class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 placeholder-slate-400 resize-none focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('deskripsi') }}</textarea>
                    </div>
                </div>

                <hr class="border-slate-100 dark:border-slate-800">

                {{-- BUDGET & SCHEDULE --}}
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-6 h-6 flex items-center justify-center rounded bg-amber-100 dark:bg-amber-950/80 text-amber-600 dark:text-amber-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </span>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 tracking-wide">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'BUDGET & SCHEDULE' : 'ANGGARAN & JADWAL' }}
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 [&>div]:min-w-0">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'BUDGET ALLOCATION' : 'PAGU ANGGARAN' }}
                            </label>
                            <div class="flex items-center min-w-0 bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 focus-within:ring-2 focus-within:ring-blue-500">
                                <span class="text-sm font-semibold text-slate-600 dark:text-slate-400 mr-2">Rp</span>
                                <input type="number" name="pagu_anggaran" value="{{ old('pagu_anggaran') }}" min="0" step="1" required placeholder="0"
                                    class="w-full min-w-0 bg-transparent text-sm font-medium text-slate-800 dark:text-slate-100 focus:outline-none">
                            </div>
                            <p class="text-xs text-orange-500 font-medium mt-1.5">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Remaining Balance:' : 'Sisa Saldo Tersedia:' }} Rp {{ number_format($remainingBudget ?? 0, 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TARGET TIME' : 'TARGET WAKTU' }}
                            </label>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 min-w-0">
                                <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}"
                                    class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <span class="hidden sm:inline text-slate-300 dark:text-slate-600 shrink-0">-</span>
                                <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}"
                                    class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="border-slate-100 dark:border-slate-800">

                {{-- PROJECT RESPONSIBLE --}}
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-6 h-6 flex items-center justify-center rounded bg-amber-100 dark:bg-amber-950/80 text-amber-600 dark:text-amber-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </span>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 tracking-wide">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'PROJECT RESPONSIBLE' : 'PENANGGUNG JAWAB' }}
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 [&>div]:min-w-0">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'PROJECT LEAD' : 'PEMBIMBING PROYEK' }}
                            </label>
                            <button type="button" onclick="document.getElementById('projectLeadSelect').classList.toggle('hidden')"
                                class="w-full min-w-0 max-w-full flex items-center gap-2 bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-400 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                                <span class="w-5 h-5 shrink-0 flex items-center justify-center rounded-full bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-slate-300 text-xs">+</span>
                                <span class="truncate">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Select Personnel...' : 'Pilih personil...' }}</span>
                            </button>
                            <select id="projectLeadSelect" name="project_lead_id" class="{{ old('project_lead_id') ? '' : 'hidden' }} mt-2 w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Select personnel...' : 'Pilih personil...' }}</option>
                                @foreach ($users as $user)
                                    @unless ($user->hasRole('superadmin'))
                                        <option value="{{ $user->id }}" @selected((string) old('project_lead_id') === (string) $user->id)>{{ $user->name }}</option>
                                    @endunless
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'RELATED DEPARTMENTS' : 'DEPARTEMEN TERKAIT' }}
                            </label>
                            <div id="departemenTags" class="flex flex-wrap items-center gap-2">
                                @php($projectDepartments = old('departemen', ['Logistik', 'Operasional']))
                                @if (is_array($projectDepartments))
                                    @foreach ($projectDepartments as $department)
                                        <span class="flex items-center gap-1 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-medium px-3 py-1.5 rounded-full">
                                            {{ $department }}
                                            <input type="hidden" name="departemen[]" value="{{ $department }}">
                                            <button type="button" onclick="this.closest('span').remove()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">&times;</button>
                                        </span>
                                    @endforeach
                                @endif
                                <button type="button" onclick="addDepartemen()"
                                    class="w-6 h-6 flex items-center justify-center rounded-full border border-slate-200 dark:border-slate-700 text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800">
                                    +
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-4 border-t border-slate-100 dark:border-slate-800">
                <button type="button" onclick="closeProyekModal()" class="text-sm font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Cancel' : 'Batal' }}
                </button>

                <button type="submit" class="flex items-center gap-2 bg-slate-950 dark:bg-blue-600 hover:bg-slate-800 dark:hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2.5 rounded-lg">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Create Project' : 'Buat Proyek' }}
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </button>
            </div>
        </form>
    </div>
</div>

<script src="{{ asset('js/proyek-modul.js') }}"></script>