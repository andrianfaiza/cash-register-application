@extends('layouts.app')

@section('title', ($appSettings->bahasa ?? 'id') === 'en' ? 'Settings' : 'Pengaturan')
@section('page-title', ($appSettings->bahasa ?? 'id') === 'en' ? 'Settings' : 'Pengaturan')
@section('description', ($appSettings->bahasa ?? 'id') === 'en' ? 'Manage language preferences, display mode, and application notifications.' : 'Kelola preferensi bahasa, mode tampilan, dan notifikasi aplikasi.')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- ALERT SUKSES / ERROR --}}
    @if (session('success'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-800 dark:text-emerald-300 text-sm animate-fadeIn">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-red-800 dark:text-red-300 text-sm">
            <p class="font-semibold mb-1">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'There were some errors:' : 'Terjadi beberapa kesalahan:' }}</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Pengaturan -->
    <form method="POST" action="{{ route('settings.update') }}" class="space-y-6"> 
        @csrf
        @method('PUT')

        {{-- Bahasa & Lokalisasi --}}
        <div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-6 shadow-sm">
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-xs font-bold text-slate-800 dark:text-slate-200 tracking-wider uppercase">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Language & Localization' : 'Bahasa & Lokalisasi' }}
                </h2>
                <span class="text-xs text-slate-400">
                    {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'System Settings' : 'Pengaturan Sistem' }}
                </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8 items-start">
                {{-- Pilihan Bahasa --}}
                <div>
                    <label for="selectBahasa" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 tracking-wide mb-2">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'LANGUAGE' : 'BAHASA' }}
                    </label>
                    <select name="bahasa" id="selectBahasa" onchange="updatePreview()" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg px-3.5 py-2.5 text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                        <option value="id" {{ old('bahasa', $settings->bahasa ?? 'id') == 'id' ? 'selected' : '' }}>Bahasa Indonesia (ID)</option>
                        <option value="en" {{ old('bahasa', $settings->bahasa ?? 'id') == 'en' ? 'selected' : '' }}>English (US)</option>
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1.5">
                        {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Language for greetings, labels, and interface texts.' : 'Bahasa untuk salam, label, dan teks antarmuka.' }}
                    </p>
                </div>


            </div>
        </div>

        {{-- Mode Tampilan --}}
        <div class="app-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-6 shadow-sm">
            <h2 class="text-xs font-bold text-slate-800 dark:text-slate-200 tracking-wider uppercase mb-5">
                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Theme Mode' : 'Mode Tampilan' }}
            </h2>

            <div class="grid grid-cols-2 gap-4 max-w-md">
                <!-- Light Mode -->
                <label class="cursor-pointer">
                    <input type="radio" name="mode_tampilan" value="light" class="peer hidden" 
                        {{ old('mode_tampilan', $settings->mode_tampilan ?? 'light') == 'light' ? 'checked' : '' }}>
                    <div class="border-2 border-slate-200 dark:border-slate-700 peer-checked:border-slate-900 dark:peer-checked:border-blue-500 rounded-xl p-4 bg-white dark:bg-slate-950 transition hover:border-slate-300 dark:hover:border-slate-600">
                        <div class="h-16 rounded-lg bg-slate-50 border border-slate-200 mb-3 flex items-center justify-center">
                            <span class="text-xs font-semibold text-slate-500">Light Mode</span>
                        </div>
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 text-center">Light Mode</p>
                    </div>
                </label>

                <!-- Dark Mode -->
                <label class="cursor-pointer">
                    <input type="radio" name="mode_tampilan" value="dark" class="peer hidden" 
                        {{ old('mode_tampilan', $settings->mode_tampilan ?? 'light') == 'dark' ? 'checked' : '' }}>
                    <div class="border-2 border-slate-200 dark:border-slate-700 peer-checked:border-slate-900 dark:peer-checked:border-blue-500 rounded-xl p-4 bg-white dark:bg-slate-950 transition hover:border-slate-300 dark:hover:border-slate-600">
                        <div class="h-16 rounded-lg bg-slate-900 border border-slate-800 mb-3 flex items-center justify-center">
                            <span class="text-xs font-semibold text-slate-400">Dark Mode</span>
                        </div>
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 text-center">Dark Mode</p>
                    </div>
                </label>
            </div>
        </div>

        {{-- Pengaturan Notifikasi --}}
        @php
            $isEmailNotif = (bool) old('notif_email', $settings->notif_email ?? true);
            $isSistemNotif = (bool) old('notif_sistem', $settings->notif_sistem ?? true);
        @endphp

        <!-- Submit Button -->
        <div class="flex justify-end pt-2">
            <button type="submit" class="bg-slate-900 dark:bg-blue-600 hover:bg-slate-800 dark:hover:bg-blue-700 text-white text-sm font-semibold px-6 py-2.5 rounded-lg transition shadow-sm">
                {{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Save Preferences' : 'Simpan Preferensi' }}
            </button>
        </div>
    </form>
</div>

<!-- Script Switch Toggle & Live Preview -->
<script>
    function toggleSwitch(btnId, inputId) {
        const btn = document.getElementById(btnId);
        const input = document.getElementById(inputId);
        const knob = btn.querySelector('.knob');

        if (input.value === "1") {
            input.value = "0";
            btn.classList.remove('bg-emerald-500');
            btn.classList.add('bg-slate-300', 'dark:bg-slate-700');
            knob.classList.remove('translate-x-5');
            knob.classList.add('translate-x-0');
        } else {
            input.value = "1";
            btn.classList.remove('bg-slate-300', 'dark:bg-slate-700');
            btn.classList.add('bg-emerald-500');
            knob.classList.remove('translate-x-0');
            knob.classList.add('translate-x-5');
        }
    }

    function updatePreview() {
        const select = document.getElementById('selectBahasa');
        if (!select) return;

        const isEnglish = select.value === 'en';

        // Update the preview labels so they follow the selected language.
        ['previewGreetingLabel', 'previewDateLabel'].forEach(function (id) {
            const label = document.getElementById(id);
            if (label) {
                label.textContent = isEnglish ? label.dataset.en : label.dataset.id;
            }
        });

        // Date preview with a full month name (7 December 2026 / 7 Desember 2026).
        const previewDate = document.getElementById('previewDate');
        const now = new Date();
        if (previewDate) {
            previewDate.textContent = now.toLocaleDateString(isEnglish ? 'en-GB' : 'id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        }

        // Greeting preview.
        const previewGreeting = document.getElementById('previewGreeting');
        if (previewGreeting) {
            const hour = now.getHours();
            let greeting;
            if (isEnglish) {
                if (hour >= 3 && hour < 12) {
                    greeting = 'Good Morning';
                } else if (hour >= 12 && hour < 17) {
                    greeting = 'Good Afternoon';
                } else if (hour >= 17 && hour < 21) {
                    greeting = 'Good Evening';
                } else {
                    greeting = 'Good Night';
                }
            } else {
                if (hour >= 3 && hour < 11) {
                    greeting = 'Selamat Pagi';
                } else if (hour >= 11 && hour < 15) {
                    greeting = 'Selamat Siang';
                } else if (hour >= 15 && hour < 18) {
                    greeting = 'Selamat Sore';
                } else {
                    greeting = 'Selamat Malam';
                }
            }
            previewGreeting.textContent = greeting + ', Admin';
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', updatePreview);
    } else {
        updatePreview();
    }

    document.addEventListener('livewire:navigated', updatePreview);
</script>
@endsection