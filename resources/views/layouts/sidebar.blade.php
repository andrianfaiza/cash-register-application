<div class="w-full">
                {{-- Logo --}}
                <div class="flex justify-center px-2 py-6">
                    <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1" />
                            <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4" />
                        </svg>
                    </div>
                </div>

                {{-- Nav --}}
                <nav class="mt-3 flex-1 px-1.5 space-y-2">

                    <a wire:navigate href="{{ route('dashboard')}}" title="Dashboard" class="flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 rounded-lg text-sm font-medium 
                        {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-900 hover:text-white' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                                <span class="text-center text-[9px] leading-3">Dashboard</span>
                    </a>
                    @role('superadmin')
                        <a wire:navigate href="{{ Route('dashboard.manage')}}" title="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Settings' : 'Pengaturan' }}" class="flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 rounded-lg 
                        {{ request()->routeIs('settings') ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-900 hover:text-white' }} text-sm font-medium transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543-.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543-.826-3.31z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="text-center text-[9px] leading-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Settings' : 'Pengaturan' }}</span>
                        </a>
                    @endrole
                    @role('admin')
                        <a wire:navigate href="{{ route('proyek')}}" title="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Projects' : 'Proyek' }}" class="flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 rounded-lg 
                        {{ request()->routeIs('proyek') ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-900 hover:text-white' }} text-sm font-medium transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                            <span class="text-center text-[9px] leading-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Manage' : 'Kelola' }}</span>
                        </a>
                    @endrole
                    @role('admin')
                   <a wire:navigate href="{{ route('transaksi')}}" 
                        title="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Transactions' : 'Transaksi' }}" 
                        class="flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 rounded-lg {{ request()->routeIs('transaksi') ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-900 hover:text-white' }} text-sm font-medium transition-colors">
                            
                            <!-- Cukup 1 SVG Ikon Transaksi saja -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4M16 17H4m0 0l4 4m-4-4l4-4" />
                            </svg>
                            <span class="text-center text-[9px] leading-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Transactions' : 'Transaksi' }}</span>
                        </a>
                    @endrole
                    @role('admin')
                        <a wire:navigate href="{{ route('laporan')}}" title="{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Reports' : 'Laporan' }}" class="flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 rounded-lg 
                        {{ request()->routeIs('laporan') ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-900 hover:text-white' }} text-sm font-medium transition-colors">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9A9.002 9.002 0 0015 3.512V9h5.488z" />
                            </svg>
                            <span class="text-center text-[9px] leading-3">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Reports' : 'Laporan' }}</span>
                        </a>
                    @endrole
                </nav>
            </div>

            {{-- User footer --}}
            <div class="flex items-center justify-center border-t border-slate-800 px-1 py-3">
                @include('layouts.profile')
            </div>