<aside class="w-64 bg-primary border-r border-gray-200 hidden md:flex flex-col shadow-2xl z-20 h-screen fixed inset-y-0 left-0 font-sans">
    
    {{-- BAGIAN ATAS: LOGO & PROFIL --}}
    <div class="flex-shrink-0 bg-primary z-10">
        
        {{-- 1. LOGO APLIKASI (SUDAH DIGANTI GAMBAR) --}}
        <div class="h-16 flex items-center justify-center border-b border-white/10 shadow-sm">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 transition-transform hover:scale-105">
                {{-- Memanggil File Logo Gambar --}}
                <img src="{{ asset('img/mcpos.png') }}" class="w-10 h-10 object-contain bg-white/10 rounded-lg p-1" alt="Logo MC">
                
                {{-- Teks Nama Sistem --}}
                <span class="text-white font-bold text-xl tracking-tight drop-shadow-md">
                    SISTEM MC
                </span>
            </a>
        </div>

        {{-- 2. PROFIL USER --}}
        <div class="px-6 py-5 border-b border-white/10 bg-primary/50 backdrop-blur-sm">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-secondary to-yellow-600 text-white flex items-center justify-center font-bold text-lg shadow-lg border-2 border-white/20">
                    {{ substr(Auth::user()->name, 0, 1) }}
                </div>
                <div class="overflow-hidden">
                    <div class="text-sm font-bold text-white truncate">{{ Auth::user()->name }}</div>
                    <div class="text-[10px] text-secondary uppercase tracking-widest font-bold bg-white/10 px-2 py-0.5 rounded-full inline-block mt-1">
                        {{ Auth::user()->role }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- BAGIAN TENGAH: MENU NAVIGASI --}}
    <nav class="flex-1 px-3 mt-4 space-y-1 overflow-y-auto custom-scrollbar">
        
        {{-- 1. DASHBOARD --}}
        @if(Auth::user()->role == 'admin')
        <a href="{{ route('admin.dashboard') }}" 
           class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.dashboard') ? 'bg-secondary text-primary font-bold shadow-lg shadow-yellow-500/20' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
            <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
            Dashboard
        </a>
        @endif

        {{-- 2. INPUT TRANSAKSI (KHUSUS KASIR) --}}
        @if(Auth::user()->role == 'cashier')
        <a href="{{ route('transaction.index') }}" 
           class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('transaction.index') ? 'bg-secondary text-primary font-bold shadow-lg' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
            <svg class="w-5 h-5 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Input Transaksi
        </a>
        @endif

        {{-- LABEL --}}
        <div class="pt-5 pb-2 pl-4 text-[10px] font-bold text-gray-500 uppercase tracking-widest">
            Laporan & Data
        </div>

        {{-- 3. DATA NASABAH --}}
        <div x-data="{ open: {{ request()->routeIs('nasabah.*') ? 'true' : 'false' }} }" class="mb-1">
            <button @click="open = !open" 
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 group focus:outline-none"
                    :class="open ? 'bg-white/10 text-white font-bold' : 'text-gray-300 hover:bg-white/5 hover:text-white'">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span>Data Nasabah</span>
                </div>
                <svg class="w-4 h-4 transition-transform duration-300" :class="open ? 'rotate-180 text-secondary' : 'text-gray-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            
            <div x-show="open" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="pl-12 pr-2 space-y-1 mt-1">
                <a href="{{ route('nasabah.index') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('nasabah.index') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">List Nasabah</a>
                <a href="{{ route('nasabah.kyc') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('nasabah.kyc') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Analisis KYC</a>
            </div>
        </div>

        {{-- 4. MUTASI STOK --}}
        <div x-data="{ open: {{ request()->routeIs('mutasi.*') ? 'true' : 'false' }} }" class="mb-1">
            <button @click="open = !open" 
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 group focus:outline-none"
                    :class="open ? 'bg-white/10 text-white font-bold' : 'text-gray-300 hover:bg-white/5 hover:text-white'">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    <span>Laporan Mutasi</span>
                </div>
                <svg class="w-4 h-4 transition-transform duration-300" :class="open ? 'rotate-180 text-secondary' : 'text-gray-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            
            <div x-show="open" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="pl-12 pr-2 space-y-1 mt-1">
                <a href="{{ route('mutasi.harian') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('mutasi.harian') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Mutasi Harian</a>
                <a href="{{ route('mutasi.bulanan') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('mutasi.bulanan') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Mutasi Bulanan</a>
            </div>
        </div>

        {{-- 5. KEUANGAN --}}
        <div x-data="{ open: {{ request()->routeIs('keuangan.*') ? 'true' : 'false' }} }" class="mb-1">
            <button @click="open = !open" 
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 group focus:outline-none"
                    :class="open ? 'bg-white/10 text-white font-bold' : 'text-gray-300 hover:bg-white/5 hover:text-white'">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Laporan Keuangan</span>
                </div>
                <svg class="w-4 h-4 transition-transform duration-300" :class="open ? 'rotate-180 text-secondary' : 'text-gray-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            
            <div x-show="open" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="pl-12 pr-2 space-y-1 mt-1">
                <a href="{{ route('keuangan.biaya') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('keuangan.biaya') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Biaya Operasional</a>
                
                @if(Auth::user()->role == 'admin')
                    <a href="{{ route('keuangan.labarugi') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('keuangan.labarugi') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Laba / Rugi</a>
                    <a href="{{ route('keuangan.ekuitas') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('keuangan.ekuitas') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Ekuitas</a>
                    <a href="{{ route('keuangan.neraca') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('keuangan.neraca') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Neraca</a>
                @endif
            </div>
        </div>

        {{-- 6. AKUNTANSI (ERP) --}}
        @if(Auth::user()->role == 'admin')
        <div x-data="{ open: {{ request()->routeIs('accounting.*') ? 'true' : 'false' }} }" class="mb-1">
            <button @click="open = !open" 
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 group focus:outline-none"
                    :class="open ? 'bg-white/10 text-white font-bold' : 'text-gray-300 hover:bg-white/5 hover:text-white'">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    <span>Akuntansi (ERP)</span>
                </div>
                <svg class="w-4 h-4 transition-transform duration-300" :class="open ? 'rotate-180 text-secondary' : 'text-gray-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            
            <div x-show="open" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="pl-12 pr-2 space-y-1 mt-1">
                <a href="{{ route('accounting.coa.index') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('accounting.coa.index') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Chart of Accounts</a>
                <a href="{{ route('accounting.assets.index') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('accounting.assets.index') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Aset Tetap</a>
                <a href="{{ route('accounting.journals.index') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('accounting.journals.index') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Jurnal Umum</a>
            </div>
        </div>
        @endif

        {{-- 7. ADMIN ZONE --}}
        @if(Auth::user()->role == 'admin')
        <div class="pt-5 pb-2 pl-4 text-[10px] font-bold text-gray-500 uppercase tracking-widest">
            Pengaturan Sistem
        </div>

        <div x-data="{ open: {{ request()->routeIs('admin.*') ? 'true' : 'false' }} }" class="mb-1">
            <button @click="open = !open" 
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 group focus:outline-none"
                    :class="open ? 'bg-white/10 text-white font-bold' : 'text-gray-300 hover:bg-white/5 hover:text-white'">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span>Admin Zone</span>
                </div>
                <svg class="w-4 h-4 transition-transform duration-300" :class="open ? 'rotate-180 text-secondary' : 'text-gray-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            
            <div x-show="open" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="pl-12 pr-2 space-y-1 mt-1">
                <a href="{{ route('admin.capital.index') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('admin.capital.*') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Set Modal Awal</a>
                <a href="{{ route('admin.branches.index') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('admin.branches.*') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Kantor Cabang</a>
                <a href="{{ route('admin.users.index') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('admin.users.*') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Manajemen Kasir</a>
            </div>
        </div>
        @endif
        
        {{-- 8. APU-PPT (COMPLIANCE) --}}
        @if(Auth::user()->role == 'admin')
        <div x-data="{ open: {{ request()->routeIs('compliance.*') ? 'true' : 'false' }} }" class="mb-1">
            <button @click="open = !open" 
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 group focus:outline-none"
                    :class="open ? 'bg-white/10 text-white font-bold' : 'text-gray-300 hover:bg-white/5 hover:text-white'">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    <span>APU-PPT & DTTOT</span>
                </div>
                <svg class="w-4 h-4 transition-transform duration-300" :class="open ? 'rotate-180 text-secondary' : 'text-gray-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            
            <div x-show="open" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="pl-12 pr-2 space-y-1 mt-1">
                <a href="{{ route('compliance.dttot.index') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('compliance.dttot.*') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Database DTTOT</a>
                <a href="{{ route('compliance.ltkt.index') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('compliance.ltkt.*') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Laporan LTKT (>100jt)</a>
                <a href="{{ route('compliance.ltkm.index') }}" class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs('compliance.ltkm.*') ? 'bg-secondary/20 text-secondary font-bold border-l-2 border-secondary' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Laporan LTKM</a>
            </div>
        </div>
        @endif

        <div class="h-20"></div> 
    </nav>

    {{-- FOOTER --}}
    <div class="flex-shrink-0 p-4 border-t border-white/10 bg-primary z-10 backdrop-blur-sm">
        <a href="{{ route('settings.index') }}" class="flex items-center px-4 py-2 mb-2 text-sm text-gray-400 hover:text-white hover:bg-white/10 rounded-lg transition-all font-bold group">
            <svg class="w-4 h-4 mr-3 transition-transform group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            Ubah Password
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full bg-gradient-to-r from-red-600 to-red-700 hover:from-red-500 hover:to-red-600 text-white py-2.5 rounded-xl text-xs font-bold shadow-lg shadow-red-900/30 tracking-wider uppercase transition-all transform hover:scale-[1.02] active:scale-[0.98]">
                Keluar Aplikasi
            </button>
        </form>
    </div>
</aside>