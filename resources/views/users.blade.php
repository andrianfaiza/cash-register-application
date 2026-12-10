@extends('layouts.app')

@section('title', ($appSettings->bahasa ?? 'id') === 'en' ? 'Manage Accounts' : 'Kelola Akun')
@section('page-title', ($appSettings->bahasa ?? 'id') === 'en' ? 'Manage Accounts' : 'Kelola Akun')

@section('content')
    <div class="flex justify-between items-center gap-3">
        <h2 class="md:hidden text-sm font-semibold text-slate-800 dark:text-slate-200">
            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Manage Accounts' : 'Kelola Akun' }}
        </h2>
        <button
            type="button"
            onclick="openAccountModal()"
            class="fixed bottom-20 right-4 sm:right-6 z-40 w-12 h-12 rounded-full flex items-center justify-center bg-blue-600 hover:bg-blue-500 shadow-xl shadow-blue-600/40 border border-blue-400/30 active:scale-95 transition-all sm:static sm:z-auto sm:w-auto sm:h-auto sm:rounded-lg sm:inline-flex sm:gap-2 sm:bg-slate-950 dark:sm:bg-blue-600 sm:hover:bg-slate-800 dark:sm:hover:bg-blue-700 sm:shadow-none sm:border-none sm:px-4 sm:py-2 text-white text-sm font-medium shrink-0"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 sm:w-4 sm:h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span class="hidden sm:inline">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Add Account' : 'Tambah Akun' }}</span>
        </button>
    </div>

    <div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col">
        <div class="hidden md:block px-6 py-4 border-b border-slate-100 dark:border-slate-800">
            <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Manage Accounts' : 'Kelola Akun' }}</h2>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide bg-slate-50/50 dark:bg-slate-950/50">
                        <th class="px-6 py-3 font-medium w-14">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No' : 'No' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Name' : 'Nama' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Email' : 'Email' }}</th>
                        <th class="px-6 py-3 font-medium">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Created At' : 'Dibuat Pada' }}</th>
                        <th class="px-6 py-3 font-medium text-right">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Actions' : 'Aksi' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($admins ?? [] as $index => $admin)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-6 py-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-6 py-4 font-medium text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                {{ $admin->name }}
                            </td>
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                {{ $admin->email }}
                            </td>
                            <td class="px-6 py-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                {{ $admin->created_at?->format('d M Y') ?? '-' }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-1 justify-end">
                                    <button type="button" onclick="openAccountConfirm('reset', {{ $admin->id }}, @js($admin->name))" title="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Reset Password' : 'Reset Password' }}" class="w-7 h-7 flex items-center justify-center rounded-md text-slate-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/50 transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586l6.257-6.257A6 6 0 0118 9z" />
                                        </svg>
                                    </button>
                                    <button type="button" onclick="openAccountConfirm('delete', {{ $admin->id }}, @js($admin->name))" title="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Delete Account' : 'Hapus Akun' }}" class="w-7 h-7 flex items-center justify-center rounded-md text-slate-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/50 transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-400">
                                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No admin accounts found.' : 'Belum ada data akun admin.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="md:hidden space-y-3 p-3">
            @forelse ($admins ?? [] as $admin)
                <div class="dashboard-card bg-white dark:bg-slate-900 rounded-xl p-4 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-medium text-slate-800 dark:text-slate-200 text-sm truncate">{{ $admin->name }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 break-all">{{ $admin->email }}</p>
                        </div>
                        <span class="text-[11px] text-slate-400 dark:text-slate-500 shrink-0">{{ $admin->created_at?->format('d M Y') ?? '-' }}</span>
                    </div>
                    <div class="flex items-center gap-2 mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" onclick="openAccountConfirm('reset', {{ $admin->id }}, @js($admin->name))" class="flex-1 flex items-center justify-center gap-2 text-xs font-semibold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 rounded-lg px-3 py-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586l6.257-6.257A6 6 0 0118 9z" />
                            </svg>
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Reset Password' : 'Reset Password' }}
                        </button>
                        <button type="button" onclick="openAccountConfirm('delete', {{ $admin->id }}, @js($admin->name))" class="flex-1 flex items-center justify-center gap-2 text-xs font-semibold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/40 rounded-lg px-3 py-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Delete Account' : 'Hapus Akun' }}
                        </button>
                    </div>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-400">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No admin accounts found.' : 'Belum ada data akun admin.' }}
                </div>
            @endforelse
        </div>

        <div class="px-6 py-3.5 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-400">
            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Showing' : 'Menampilkan' }} {{ collect($admins ?? [])->count() }} {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'admin accounts' : 'akun admin' }}
        </div>
    </div>

    {{-- Add account modal --}}
    <div id="accountModal" class="fixed inset-0 z-50 flex items-center justify-center hidden px-3 sm:px-4" role="dialog" aria-modal="true" aria-labelledby="accountModalTitle">
        <div id="accountModalBackdrop" onclick="closeAccountModal()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm opacity-0 transition-opacity duration-200"></div>
        <div id="accountModalBox" class="relative bg-white dark:bg-slate-900 dark:border dark:border-slate-800 rounded-2xl shadow-xl w-full max-w-[520px] z-10 overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-4 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-950/50">
                <h3 id="accountModalTitle" class="font-bold text-base sm:text-lg text-slate-800 dark:text-slate-100">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Add Account' : 'Tambah Akun' }}
                </h3>
                <button type="button" onclick="closeAccountModal()" aria-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Close' : 'Tutup' }}" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="accountForm" method="POST" action="{{ route('dashboard.manage.store') }}">
                @csrf
                <div class="max-h-[75vh] overflow-y-auto px-4 sm:px-6 py-6 space-y-5">
                    @if ($errors->any())
                        <div class="rounded-lg border border-red-200 dark:border-red-900/50 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-sm text-red-700 dark:text-red-300">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Please check the information below.' : 'Periksa kembali data berikut.' }}
                            <ul class="mt-2 list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div>
                        <label for="accountName" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'ACCOUNT NAME' : 'NAMA AKUN' }}
                        </label>
                        <input id="accountName" type="text" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Enter account name' : 'Masukkan nama akun' }}" class="w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="accountEmail" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'EMAIL' : 'EMAIL' }}
                        </label>
                        <input id="accountEmail" type="email" name="email" value="{{ old('email') }}" required maxlength="255" placeholder="nama@winner.co.id" class="w-full bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Email must use the @winner.co.id domain.' : 'Email harus menggunakan domain @winner.co.id.' }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-4 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" onclick="closeAccountModal()" class="text-sm font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Cancel' : 'Batal' }}
                    </button>
                    <button type="submit" class="flex items-center gap-2 bg-slate-950 dark:bg-blue-600 hover:bg-slate-800 dark:hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2.5 rounded-lg">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Create Account' : 'Buat Akun' }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Password result modal --}}
    <div id="accountPasswordModal" class="fixed inset-0 z-[60] flex items-center justify-center hidden px-3 sm:px-4" role="dialog" aria-modal="true" aria-labelledby="accountPasswordTitle">
        <div id="accountPasswordBackdrop" onclick="closeAccountPasswordModal()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm opacity-0 transition-opacity duration-200"></div>
        <div id="accountPasswordBox" class="relative bg-white dark:bg-slate-900 dark:border dark:border-slate-800 rounded-2xl shadow-xl w-full max-w-[520px] z-10 overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-4 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-950/50">
                <h3 id="accountPasswordTitle" class="font-bold text-base sm:text-lg text-slate-800 dark:text-slate-100"></h3>
                <button type="button" onclick="closeAccountPasswordModal()" aria-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Close' : 'Tutup' }}" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="px-4 sm:px-6 py-6 space-y-4">
                <p id="accountPasswordDescription" class="text-sm text-slate-500 dark:text-slate-400"></p>
                <div class="rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-3">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Name' : 'Nama' }}</p>
                    <p id="accountPasswordName" class="mt-1 text-sm font-medium text-slate-800 dark:text-slate-200"></p>
                    <p class="mt-3 text-xs font-semibold text-slate-400 uppercase tracking-wide">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Email' : 'Email' }}</p>
                    <p id="accountPasswordEmail" class="mt-1 text-sm text-slate-600 dark:text-slate-300 break-all"></p>
                </div>
                <div>
                    <label for="accountPasswordValue" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 tracking-wide mb-1.5">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'PASSWORD' : 'PASSWORD' }}
                    </label>
                    <div class="flex gap-2">
                        <input id="accountPasswordValue" type="text" readonly class="flex-1 min-w-0 bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2.5 text-sm font-mono font-bold text-slate-800 dark:text-slate-100">
                        <button id="copyAccountPassword" type="button" data-copy-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Copy' : 'Salin' }}" data-copied-label="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Copied' : 'Disalin' }}" onclick="copyAccountPassword()" class="shrink-0 bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold px-4 py-2.5 rounded-lg">
                            {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Copy' : 'Salin' }}
                        </button>
                    </div>
                </div>
            </div>
            <div class="flex justify-end px-4 sm:px-6 py-4 border-t border-slate-100 dark:border-slate-800">
                <button type="button" onclick="closeAccountPasswordModal()" class="text-sm font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Close' : 'Tutup' }}
                </button>
            </div>
        </div>
    </div>

    {{-- Confirm modal --}}
    <div id="accountConfirmModal" class="fixed inset-0 z-[70] flex items-center justify-center hidden px-3 sm:px-4" role="dialog" aria-modal="true" aria-labelledby="accountConfirmTitle">
        <div id="accountConfirmBackdrop" onclick="closeAccountConfirm()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm opacity-0 transition-opacity duration-200"></div>
        <div id="accountConfirmBox" class="relative bg-white dark:bg-slate-900 dark:border dark:border-slate-800 rounded-2xl shadow-xl w-full max-w-[440px] z-10 overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-4 sm:px-6 py-5">
                <h3 id="accountConfirmTitle" class="font-bold text-base sm:text-lg text-slate-800 dark:text-slate-100"></h3>
                <p id="accountConfirmMessage" class="mt-2 text-sm text-slate-500 dark:text-slate-400"></p>
            </div>
            <form id="accountConfirmForm" method="POST" action="" class="flex justify-end gap-2 px-4 sm:px-6 py-4 border-t border-slate-100 dark:border-slate-800">
                @csrf
                <input type="hidden" name="_method" value="">
                <button type="button" onclick="closeAccountConfirm()" class="text-sm font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 px-4 py-2">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No' : 'Tidak' }}
                </button>
                <button id="accountConfirmSubmit" type="submit" class="bg-red-600 hover:bg-red-500 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Yes' : 'Ya' }}
                </button>
            </form>
        </div>
    </div>

    <script>
        window.accountRoutes = {
            base: @json(url('dashboard/manage')),
        };
        window.accountPasswordResult = @json(session('account_created') ?? session('password_reset'));
        window.accountPasswordResultType = @json(session()->has('password_reset') ? 'reset' : 'created');
        window.accountOpenCreateModal = @json($errors->any());
        window.accountModalLabels = {
            createdTitle: @json(($appSettings->bahasa ?? 'id') === 'en' ? 'Account Created' : 'Akun Berhasil Dibuat'),
            createdDescription: @json(($appSettings->bahasa ?? 'id') === 'en' ? 'Save this password. It will not be shown again.' : 'Simpan password ini. Password tidak akan ditampilkan lagi.'),
            resetTitle: @json(($appSettings->bahasa ?? 'id') === 'en' ? 'Password Reset' : 'Password Berhasil Direset'),
            resetDescription: @json(($appSettings->bahasa ?? 'id') === 'en' ? 'The account password has been reset. Save the new password.' : 'Password akun sudah direset. Simpan password baru ini.'),
            resetConfirmTitle: @json(($appSettings->bahasa ?? 'id') === 'en' ? 'Reset Password?' : 'Reset Password?'),
            resetConfirmMessage: @json(($appSettings->bahasa ?? 'id') === 'en' ? 'Reset the password for :name?' : 'Yakin mereset password akun :name?'),
            deleteConfirmTitle: @json(($appSettings->bahasa ?? 'id') === 'en' ? 'Delete Account?' : 'Hapus Akun?'),
            deleteConfirmMessage: @json(($appSettings->bahasa ?? 'id') === 'en' ? 'Delete the account for :name?' : 'Yakin menghapus akun :name?'),
        };
    </script>
    <script src="{{ asset('js/users-modul.js') }}"></script>
@endsection