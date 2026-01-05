@extends('layouts.app')

@section('content')
<div class="flex flex-col h-full bg-gray-50">

    {{-- HEADER HALAMAN (STANDAR BARU) --}}
    <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-6 pb-4 border-b border-gray-200">
        
        {{-- JUDUL --}}
        <h2 class="font-bold text-2xl text-blue-900 leading-tight flex items-center gap-2">
            {{-- Icon Warning Shield --}}
            <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            Laporan LTKM
        </h2>

        {{-- TOMBOL BUAT MANUAL (OPSIONAL) --}}
        <div>
            <button onclick="document.getElementById('modalLTKM').classList.remove('hidden')" class="bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow hover:bg-red-700 transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Buat Laporan Baru
            </button>
        </div>
    </div>

    {{-- INFO SINGKAT --}}
    <div class="mb-6 bg-blue-50 border-l-4 border-blue-900 p-4 rounded shadow-sm flex items-start gap-3">
        <svg class="w-6 h-6 text-blue-900 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <div>
            <h4 class="font-bold text-blue-900 text-sm">Bagaimana cara kerja LTKM?</h4>
            <p class="text-xs text-blue-800 mt-1">
                Laporan ini berisi daftar nasabah yang ditandai <strong>"Mencurigakan"</strong>. <br>
                Anda bisa menambahkan laporan ini melalui menu <strong>Data Transaksi Nasabah</strong> (Klik tombol bendera kuning pada baris transaksi) atau melalui tombol "Buat Laporan Baru" di atas.
            </p>
        </div>
    </div>

    {{-- DAFTAR LAPORAN (GRID CARD) --}}
    <div class="grid grid-cols-1 gap-4">
        @forelse($reports as $report)
        <div class="bg-white rounded-xl shadow-sm border-l-4 border-red-500 p-5 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 hover:shadow-md transition">
            
            {{-- Bagian Kiri: Info Utama --}}
            <div class="flex-1">
                <div class="flex items-center gap-3 mb-2">
                    <h3 class="font-bold text-gray-800 text-lg uppercase">{{ $report->customer_name }}</h3>
                    <span class="bg-red-100 text-red-600 text-[10px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wide border border-red-200">Suspicious</span>
                </div>
                
                <div class="flex items-center gap-4 text-sm text-gray-600 mb-3">
                    <span class="flex items-center gap-1 bg-gray-100 px-2 py-1 rounded border border-gray-200 font-mono text-xs">
                        <svg class="w-3 h-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path></svg>
                        ID: {{ $report->identity_no }}
                    </span>
                    <span class="text-xs text-gray-400">|</span>
                    <span class="text-xs text-gray-500">
                        Dilaporkan oleh: <strong>{{ $report->user->name ?? 'System' }}</strong>
                    </span>
                </div>

                <div class="bg-yellow-50 p-3 rounded-lg text-sm text-gray-800 border border-yellow-100 italic relative">
                    <svg class="w-4 h-4 text-yellow-500 absolute top-3 left-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <span class="pl-6 block">"{{ $report->suspicious_reason }}"</span>
                </div>
            </div>
            
            {{-- Bagian Kanan: Status & Tanggal --}}
            <div class="text-right flex flex-col items-end min-w-[150px] border-l pl-4 border-gray-100">
                <span class="text-[10px] font-bold text-gray-400 uppercase mb-1">Waktu Laporan</span>
                <span class="text-xs text-gray-600 font-mono mb-4">{{ \Carbon\Carbon::parse($report->created_at)->format('d M Y, H:i') }}</span>
                
                @if($report->status == 'PENDING')
                    <span class="bg-yellow-100 text-yellow-700 px-3 py-1.5 rounded-lg text-xs font-bold border border-yellow-200 flex items-center gap-1">
                        <span class="w-2 h-2 bg-yellow-500 rounded-full animate-pulse"></span> Menunggu Review
                    </span>
                @else
                    <span class="bg-green-100 text-green-700 px-3 py-1.5 rounded-lg text-xs font-bold border border-green-200 flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        Sudah Dilaporkan
                    </span>
                @endif
            </div>

        </div>
        @empty
        {{-- State Kosong --}}
        <div class="bg-white rounded-xl shadow p-12 text-center border border-gray-200">
            <div class="inline-block p-4 rounded-full bg-green-50 text-green-500 mb-4">
                <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <h3 class="font-bold text-gray-800 text-xl mb-1">Aman Terkendali</h3>
            <p class="text-gray-500 text-sm">Tidak ada laporan transaksi mencurigakan saat ini.</p>
        </div>
        @endforelse
    </div>

    {{-- MODAL FORM (UNTUK LAPOR MANUAL DARI HALAMAN INI) --}}
    <div id="modalLTKM" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center backdrop-blur-sm transition-opacity">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg mx-4 overflow-hidden transform transition-all scale-100">
            
            {{-- Header Modal --}}
            <div class="bg-red-600 p-4 flex justify-between items-center">
                <h3 class="font-bold text-white text-lg flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    Input Laporan Manual
                </h3>
                <button onclick="document.getElementById('modalLTKM').classList.add('hidden')" class="text-white/70 hover:text-white transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            {{-- Form --}}
            <form action="{{ route('compliance.ltkm.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Nama Nasabah / Terduga <span class="text-red-500">*</span></label>
                    <input type="text" name="customer_name" required class="w-full border-gray-300 rounded-lg focus:ring-red-600 focus:border-red-600 uppercase font-bold" placeholder="NAMA LENGKAP">
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">No. Identitas (Opsional)</label>
                    <input type="text" name="identity_no" class="w-full border-gray-300 rounded-lg focus:ring-red-600 focus:border-red-600 font-mono" placeholder="No KTP / Paspor">
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Indikasi Mencurigakan <span class="text-red-500">*</span></label>
                    <textarea name="suspicious_reason" rows="4" required class="w-full border-gray-300 rounded-lg focus:ring-red-600 focus:border-red-600" placeholder="Jelaskan detail perilaku mencurigakan..."></textarea>
                </div>

                <div class="bg-yellow-50 p-3 rounded-lg border border-yellow-200 text-xs text-yellow-800 flex items-start gap-2">
                    <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <p><span class="font-bold">Privasi:</span> Laporan ini bersifat rahasia. Jangan memberitahu nasabah bahwa mereka sedang dilaporkan.</p>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-red-600 text-white font-bold py-3 rounded-lg hover:bg-red-700 shadow-lg transition transform active:scale-[0.98]">
                        SIMPAN LAPORAN
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection