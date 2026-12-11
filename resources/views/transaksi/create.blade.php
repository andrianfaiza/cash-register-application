<style>
    .modal-backdrop, .modal-box { transition: opacity .2s ease, transform .2s ease; }
</style>

<div id="formModal" class="fixed inset-0 z-50 flex items-center justify-center hidden px-3 sm:px-4" role="dialog" aria-modal="true">
    {{-- Backdrop --}}
    <div id="modalBackdrop" onclick="closeModal()" class="modal-backdrop fixed inset-0 bg-slate-900/40 backdrop-blur-sm opacity-0"></div>

    {{-- Modal Box --}}
    <div id="modalBox" class="modal-box relative bg-white dark:bg-slate-900 dark:border dark:border-slate-800 rounded-2xl shadow-xl w-full max-w-[600px] z-10 overflow-hidden transform scale-95 opacity-0">

        {{-- Header --}}
        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-950/50">
            <div class="min-w-0">
                <h3 id="modalTitle"  data-title-edit="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Edit Transaction' : 'Edit Transaksi' }}" data-title-add="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Add New Transaction' : 'Tambah Transaksi Baru' }}" class="font-bold text-base sm:text-lg text-slate-800 dark:text-slate-100"></h3>
            </div>
            <button type="button" onclick="closeModal()" aria-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Close' : 'Tutup' }}" class="shrink-0 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Form --}}
        <form id="transaksiForm" method="POST" action="{{ route('transaksi.store') }}" enctype="multipart/form-data" onsubmit="return handleTransaksiSubmit(event)">
            @csrf
            <input type="hidden" name="tipe" id="inputTipe" value="keluar">

            <div class="max-h-[75vh] overflow-y-auto px-4 sm:px-6 py-6 space-y-5">

                {{-- Info banner --}}
                <div class="flex items-start gap-2 bg-slate-50 dark:bg-slate-950/40 border border-slate-100 dark:border-slate-800 rounded-lg px-4 py-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Input transaction details for cash inflow or outflow.' : 'Input detail transaksi kas masuk atau kas keluar.' }}
                    </p>
                </div>

                {{-- Tipe transaksi: Kas Keluar / Kas Masuk --}}
                <div class="grid grid-cols-2 gap-1 bg-slate-100 dark:bg-slate-950 rounded-lg p-1">
                    <button type="button" id="tabKeluar" onclick="setTipe('keluar')"
                        class="flex items-center justify-center gap-2 py-2 rounded-md text-sm font-semibold transition-colors bg-white dark:bg-slate-800 shadow text-slate-800 dark:text-slate-100">
                        <span class="w-2 h-2 rounded-full bg-red-500"></span>
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Cash Outflow' : 'Kas Keluar' }}
                    </button>
                    <button type="button" id="tabMasuk" onclick="setTipe('masuk')"
                        class="flex items-center justify-center gap-2 py-2 rounded-md text-sm font-semibold transition-colors text-slate-400">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Cash Inflow' : 'Kas Masuk' }}
                    </button>
                </div>

                {{-- Nominal & Tanggal --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 [&>div]:min-w-0">
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TRANSACTION AMOUNT' : 'NOMINAL TRANSAKSI' }}
                        </label>
                        <div class="flex items-center min-w-0 bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 focus-within:ring-2 focus-within:ring-blue-500">
                            <span class="text-sm font-semibold text-slate-600 dark:text-slate-400 mr-2">Rp</span>
                            <input type="number" name="nominal" min="0" step="1" placeholder="0"
                                class="w-full min-w-0 bg-transparent text-sm font-medium text-slate-800 dark:text-slate-100 focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TRANSACTION DATE' : 'TANGGAL TRANSAKSI' }}
                        </label>
                        <div class="relative min-w-0">
                            <input type="date" name="tanggal" value="{{ now()->format('Y-m-d') }}"
                                class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg pl-3 pr-9 py-2.5 text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- Kategori, Proyek & Status --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 [&>div]:min-w-0">
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'CATEGORY' : 'KATEGORI' }}
                        </label>
                        <select name="kategori" id="inputKategori" required class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-600 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="" selected disabled class="text-slate-400">{{
                                ($appSettings->bahasa ?? 'id') === 'en' ? 'Select Category' : 'Pilih Kategori'
                            }}</option>
                            <optgroup label="Kategori Kas Keluar" data-tipe="keluar">
                                @foreach ($transactionCategoryOptions['keluar'] ?? [] as $category)
                                    <option value="{{ $category }}">
                                        @switch($category)
                                            @case('operasional')
                                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Operational' : 'Operasional' }}
                                                @break
                                            @case('proyek')
                                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Project' : 'Proyek' }}
                                                @break
                                            @case('gaji')
                                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Salary & Benefits' : 'Gaji & Kompensasi' }}
                                                @break
                                            @case('pajak')
                                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Taxes & Legalities' : 'Pajak & Legalitas' }}
                                                @break
                                        @endswitch
                                    </option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Kategori Kas Masuk" data-tipe="masuk" hidden>
                                @foreach ($transactionCategoryOptions['masuk'] ?? [] as $category)
                                    <option value="{{ $category }}">
                                        @switch($category)
                                            @case('pendapatan')
                                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Income / Sales' : 'Pendapatan / Penjualan' }}
                                                @break
                                            @case('proyek')
                                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Project' : 'Proyek' }}
                                                @break
                                            @case('bunga_bank')
                                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Bank Interest' : 'Bunga Bank' }}
                                                @break
                                            @case('injeksi_modal')
                                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Equity Injection' : 'Injeksi Modal' }}
                                                @break
                                            @case('pinjaman')
                                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Loan' : 'Pinjaman' }}
                                                @break
                                        @endswitch
                                    </option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'PROJECT (OPTIONAL)' : 'PROYEK (OPTIONAL)' }}
                        </label>
                        <select name="proyek_id" class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Non-Proyek</option>
                            @foreach ($projects ?? [] as $project)
                                <option value="{{ $project->id }}">{{ $project->nama_proyek }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'STATUS' : 'STATUS' }}
                        </label>
                        <select name="status" id="inputStatus" required class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="Sukses">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Success' : 'Sukses' }}</option>
                            <option value="Pending" selected>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Pending' : 'Pending' }}</option>
                            <option value="Gagal">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Failed' : 'Gagal' }}</option>
                        </select>
                        <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Pending transactions are not counted in cash totals.' : 'Transaksi Pending belum dihitung dalam total kas.' }}
                        </p>
                    </div>
                </div>

                {{-- Deskripsi --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TRANSACTION DESCRIPTION' : 'DESKRIPSI TRANSAKSI' }}
                    </label>
                    <textarea name="deskripsi" rows="3" placeholder="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Enter transaction description...' : 'Masukkan deskripsi transaksi...' }}"
                        class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 placeholder-slate-400 resize-none focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                {{-- Rekening & Bukti --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start [&>div]:min-w-0">
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'ACCOUNT / CASH SOURCE' : 'REKENING / KAS SUMBER' }}
                        </label>
                        <select name="rekening_id" class="w-full min-w-0 max-w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="kas-besar" selected>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Main Cash' : 'Kas Besar' }} ({{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Cash' : 'Tunai' }})</option>
                            <option value="mandiri">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Mandiri Bank' : 'Bank Mandiri Corp' }}</option>
                            <option value="bca">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'BCA Business' : 'BCA Giral Bisnis' }}</option>
                            <option value="petty-cash">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Petty Cash' : 'Petty Cash Kantor' }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'TRANSACTION EVIDENCE' : 'BUKTI TRANSAKSI' }}
                        </label>
                        <div class="flex items-center gap-2">
                            <label class="flex-1 min-w-0 flex flex-col items-center justify-center gap-1 border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-lg py-3 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-950/50">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 12v9m0-9l-3 3m3-3l3 3M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6" />
                                </svg>
                                <div class="flex flex-col items-center text-center px-2 max-w-full gap-0.5">
                                    <span
                                        id="fileNameLabel"
                                        data-default-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Click to upload' : 'Klik untuk upload' }}"
                                        class="text-xs text-slate-400 max-w-full break-all"
                                    >
                                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Click to upload' : 'Klik untuk upload' }}
                                    </span>
                                    <span class="text-xs text-slate-400 max-w-full break-all">
                                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'JPG, JPEG, PNG, WEBP (max. 2MB)' : 'JPG,JPEG, PNG, WEBP (maks. 2MB)' }}
                                    </span>
                                </div>
                                <input type="file" name="bukti" accept="image/*,.pdf" class="hidden" onchange="updateFileName(this)">
                            </label>
                            <div class="w-11 h-11 shrink-0 flex items-center justify-center border border-slate-200 dark:border-slate-800 rounded-lg bg-slate-50 dark:bg-slate-950/50">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 8h.01M4 4h16a2 2 0 012 2v12a2 2 0 01-2 2H4a2 2 0 01-2-2V6a2 2 0 012-2z" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-4 border-t border-slate-100 dark:border-slate-800">
                <button type="button" onclick="closeModal()" class="text-sm font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Cancel' : 'Batal' }}
                </button>

                <button type="submit" class="flex items-center gap-2 bg-slate-950 dark:bg-blue-600 hover:bg-slate-800 dark:hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2.5 rounded-lg">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Save Transaction' : 'Simpan Transaksi' }}
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </button>
            </div>
        </form>
    </div>
</div>

<script src="{{ asset('js/transaksi-modul.js') }}?v={{ filemtime(public_path('js/transaksi-modul.js')) }}"></script>