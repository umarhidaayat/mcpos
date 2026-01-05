@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    
    <div class="bg-gradient-to-r from-primary to-blue-900 rounded-2xl p-8 text-white shadow-lg mb-8 relative overflow-hidden">
        <div class="relative z-10">
            <h1 class="text-3xl font-bold mb-2">Selamat Datang, {{ Auth::user()->name }}!</h1>
            <p class="text-blue-200">Sistem Manajemen Money Changer PT. MC-POS siap digunakan.</p>
            <div class="mt-6 flex gap-3">
                <a href="{{ route('admin.capital.index') }}" class="bg-secondary text-primary px-4 py-2 rounded-lg font-bold hover:brightness-110 transition">
                    + Set Modal Awal
                </a>
                <a href="{{ route('mutasi.harian') }}" class="bg-white/10 text-white px-4 py-2 rounded-lg font-bold hover:bg-white/20 transition">
                    Lihat Laporan Hari Ini
                </a>
            </div>
        </div>
        <div class="absolute right-0 top-0 h-full w-1/3 bg-white/5 skew-x-12 transform translate-x-12"></div>
    </div>

    <h3 class="font-bold text-gray-700 mb-4 flex items-center gap-2">
        <span class="w-2 h-6 bg-secondary rounded-full"></span>
        RINGKASAN HARI INI ({{ date('d M Y') }})
    </h3>

    @php
        $today = date('Y-m-d');
        // Hitung Transaksi Real
        $trxHariIni = \App\Models\Transaction::whereDate('created_at', $today)->count();
        $volValas = \App\Models\Transaction::whereDate('created_at', $today)->sum('amount_foreign');
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="p-3 bg-blue-50 text-blue-600 rounded-lg">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-bold">Total Transaksi</p>
                <h3 class="text-2xl font-bold text-gray-800">{{ $trxHariIni }} <span class="text-sm text-gray-400">Nota</span></h3>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="p-3 bg-green-50 text-green-600 rounded-lg">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-bold">Volume Valas</p>
                <h3 class="text-2xl font-bold text-gray-800">{{ number_format($volValas) }}</h3>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500 font-bold mb-3">Aksi Cepat</p>
            <div class="flex gap-2 text-xs font-bold text-center">
                
                {{-- PERBAIKAN DI SINI: route('laporan.biaya') diganti jadi route('keuangan.biaya') --}}
                <a href="{{ route('keuangan.biaya') }}" class="flex-1 bg-gray-50 py-2 rounded hover:bg-gray-100 text-gray-600">
                    Input Biaya
                </a>
                
                <a href="{{ route('mutasi.harian') }}" class="flex-1 bg-gray-50 py-2 rounded hover:bg-gray-100 text-gray-600">
                    Cek Mutasi
                </a>
            </div>
        </div>
    </div>

    <div class="bg-blue-50 border border-blue-100 rounded-xl p-6">
        <h4 class="font-bold text-blue-800 mb-2">Panduan Sistem</h4>
        <ul class="list-disc list-inside text-sm text-blue-700 space-y-1">
            <li>Gunakan menu <strong>Admin Manager > Set Modal Awal</strong> sebelum toko buka.</li>
            <li>Gunakan menu <strong>Admin Manager > Kantor Cabang</strong> untuk tambah cabang baru.</li>
            <li>Laporan Mutasi Harian & Bulanan akan terisi otomatis setelah Kasir input transaksi.</li>
        </ul>
    </div>

</div>
@endsection