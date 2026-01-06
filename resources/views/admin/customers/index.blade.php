@extends('layouts.app')

@section('content')
{{-- 
  KITA TAMBAHKAN x-data DISINI 
  Ini state global untuk halaman ini:
  1. deleteModalOpen: kontrol buka/tutup popup hapus
  2. deleteUrl: menyimpan link hapus dinamis sesuai baris yg dipencet
--}}
<div x-data="{ 
    deleteModalOpen: false, 
    deleteUrl: '' 
}" class="flex flex-col min-h-screen bg-gray-50 pb-20">

    {{-- HEADER & FILTER --}}
    <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-6 pb-4 border-b border-gray-200">
        <h2 class="font-bold text-2xl text-blue-900 leading-tight flex items-center gap-2">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            Data Transaksi Nasabah
        </h2>

        <form action="{{ route('nasabah.index') }}" method="GET" class="flex flex-wrap items-center gap-3 justify-end">
            {{-- 1. INFO LOGIN --}}
            <div class="text-right border-r pr-3 border-gray-300 hidden md:block">
                <span class="block text-[10px] text-gray-500 font-bold uppercase tracking-wider">Petugas Login</span>
                <span class="block text-sm font-bold text-blue-900">{{ Auth::user()->name }}</span>
            </div>

            {{-- 2. FILTER CABANG (Admin Only) --}}
            @if(Auth::user()->role == 'admin')
                <div>
                    <select name="branch_id" class="border border-gray-300 rounded p-1.5 text-sm font-bold text-gray-700 focus:ring-blue-900 focus:border-blue-900 bg-white cursor-pointer" onchange="this.form.submit()">
                        <option value="">-- SEMUA CABANG --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ $branchId == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if(isset($activeCashiers) && count($activeCashiers) > 0)
                <div>
                    <select name="user_id" class="border border-blue-300 bg-blue-50 text-blue-900 rounded p-1.5 text-sm font-bold focus:ring-blue-900 focus:border-blue-900 cursor-pointer" onchange="this.form.submit()">
                        <option value="">-- SEMUA KASIR --</option>
                        @foreach($activeCashiers as $cashier)
                            <option value="{{ $cashier->id }}" {{ $userId == $cashier->id ? 'selected' : '' }}>
                                {{ strtoupper($cashier->name) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
            @endif

            {{-- 3. FILTER TANGGAL --}}
            <div>
                <input type="date" name="date" value="{{ $filterDate }}" 
                       class="border border-gray-300 rounded p-1.5 text-sm font-bold text-gray-700 focus:ring-blue-900 focus:border-blue-900 bg-white shadow-sm cursor-pointer hover:bg-gray-50" 
                       onchange="this.form.submit()">
            </div>
            
            <div class="ml-2">
                <span class="bg-yellow-100 text-yellow-800 text-[10px] font-bold px-2 py-1 rounded-full border border-yellow-200">
                    {{ count($transactions) }} Data
                </span>
            </div>
        </form>
    </div>

    {{-- ========================================== --}}
    {{-- POPUP SUKSES (Menggantikan Alert Hijau) --}}
    {{-- ========================================== --}}
    @if(session('success'))
    <div x-data="{ showSuccess: true }" x-show="showSuccess" 
         class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 backdrop-blur-sm"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-90"
         x-transition:enter-end="opacity-100 scale-100">
        
        <div class="bg-white rounded-xl shadow-2xl p-6 max-w-sm w-full text-center border-t-4 border-green-500">
            <div class="w-16 h-16 bg-green-100 text-green-500 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-2">Berhasil!</h3>
            <p class="text-gray-600 mb-6">{{ session('success') }}</p>
            <button @click="showSuccess = false" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg transition transform active:scale-95">
                OKE, MENGERTI
            </button>
        </div>
    </div>
    @endif

    {{-- TABEL DATA --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead class="bg-primary text-white text-xs uppercase font-bold">
                    <tr>
                        <th class="p-3 border-r border-white/10">No. Nota</th>
                        <th class="p-3 border-r border-white/10">Nama Lengkap</th>
                        <th class="p-3 border-r border-white/10">Identitas</th>
                        <th class="p-3 border-r border-white/10">Alamat</th>
                        <th class="p-3 border-r border-white/10 text-center">Valas</th>
                        <th class="p-3 border-r border-white/10 text-right">Nominal</th>
                        <th class="p-3 border-r border-white/10 text-right bg-secondary text-primary">Total (IDR)</th>
                        <th class="p-3 text-center">Aksi (APU-PPT)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs">
                    {{-- LOOPING GROUP (Berdasarkan No Nota) --}}
                    @forelse($transactions as $noNota => $groupItems)
                        @php
                            // Ambil data nasabah dari item pertama di group ini
                            // (Karena Nama, Alamat, dll pasti sama dalam 1 nota)
                            $header = $groupItems->first();
                            
                            // Hitung Total IDR gabungan semua item
                            $grandTotalIDR = $groupItems->sum('total_idr');
                        @endphp

                    <tr class="hover:bg-blue-50 transition group align-top">
                        {{-- 1. No Nota --}}
                        <td class="p-3 font-mono font-bold text-primary border-r align-top">
                            {{ $noNota ?: 'TANPA-NOTA' }}
                            <div class="text-[9px] text-gray-400 mt-1 font-normal">
                                {{ $header->created_at->format('H:i') }} WIB
                            </div>
                        </td>

                        {{-- 2. Nama Lengkap --}}
                        <td class="p-3 font-bold text-gray-700 border-r align-top">
                            {{ $header->customer_name ?? '-' }}
                        </td>

                        {{-- 3. Identitas --}}
                        <td class="p-3 border-r align-top">
                            @if($header->customer_identity_no)
                                <span class="bg-gray-100 text-gray-600 px-1.5 py-0.5 rounded border border-gray-300 text-[10px]">{{ $header->customer_id_type }}</span>
                                <span class="block mt-1 font-mono text-gray-500">{{ $header->customer_identity_no }}</span>
                            @else
                                <span class="text-gray-300">-</span>
                            @endif
                        </td>

                        {{-- 4. Alamat --}}
                        <td class="p-3 text-gray-500 truncate max-w-[150px] border-r align-top" title="{{ $header->customer_address }}">
                            {{ $header->customer_address ?? '-' }}
                        </td>

                        {{-- 5. Valas & Nominal (Melakukan Looping Item di dalam Kolom) --}}
                        <td class="p-3 border-r align-top" colspan="2">
                            <div class="flex flex-col gap-1">
                                @foreach($groupItems as $item)
                                <div class="flex justify-between items-center border-b border-gray-100 pb-1 last:border-0 last:pb-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold px-1.5 py-0.5 rounded text-[10px] {{ $item->type == 'buy' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                            {{ $item->currency }}
                                        </span>
                                        <span class="text-[9px] uppercase text-gray-400">{{ $item->type == 'buy' ? 'Beli' : 'Jual' }}</span>
                                    </div>
                                    <div class="font-mono font-bold text-gray-600">
                                        {{ number_format($item->amount_foreign) }}
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </td>

                        {{-- 6. Total (IDR) --}}
                        <td class="p-3 text-right font-mono font-bold text-gray-800 border-r bg-yellow-50/50 align-top">
                            Rp {{ number_format($grandTotalIDR) }}
                            @if($groupItems->count() > 1)
                                <div class="text-[9px] text-gray-400 mt-1 font-normal italic">
                                    ({{ $groupItems->count() }} item valas)
                                </div>
                            @endif
                        </td>
                        
                        {{-- 7. Aksi --}}
                        <td class="p-3 text-center align-top">
                            <div class="flex justify-center items-center gap-2">
                                {{-- TOMBOL LTKM --}}
                                <button onclick="openLTKMModal('{{ $header->customer_name }}', '{{ $header->customer_identity_no }}')" 
                                        class="bg-yellow-100 text-yellow-600 p-1.5 rounded hover:bg-yellow-500 hover:text-white transition" 
                                        title="Lapor LTKM">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                </button>

                                {{-- TOMBOL HAPUS (MENGGUNAKAN ID SALAH SATU ITEM, TAPI DI CONTROLLER AKAN DIHAPUS SEMUA) --}}
                                @if(Auth::user()->role == 'admin')
                                <button 
                                    @click="deleteModalOpen = true; deleteUrl = '{{ route('keuangan.nasabah.destroy', $header->id) }}'"
                                    class="bg-red-100 text-red-600 p-1.5 rounded hover:bg-red-600 hover:text-white transition" 
                                    title="Hapus Seluruh Nota Ini">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="p-8 text-center text-gray-400">
                            <p>Tidak ada transaksi nasabah pada tanggal ini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ========================================== --}}
    {{-- MODAL KONFIRMASI HAPUS (Popup)            --}}
    {{-- ========================================== --}}
    <div x-show="deleteModalOpen" 
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm"
         style="display: none;"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100">
        
        <div class="bg-white rounded-xl shadow-2xl p-6 max-w-sm w-full transform transition-all"
             @click.away="deleteModalOpen = false"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-90"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                    <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <h3 class="text-lg leading-6 font-bold text-gray-900" id="modal-title">Hapus Data Transaksi?</h3>
                <div class="mt-2">
                    <p class="text-sm text-gray-500">
                        Data yang dihapus tidak dapat dikembalikan. Laporan keuangan terkait mungkin akan berubah.
                    </p>
                </div>
            </div>

            {{-- FORM DELETE DINAMIS --}}
            <div class="mt-5 sm:mt-6 flex gap-3">
                <button @click="deleteModalOpen = false" type="button" class="w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:text-sm font-bold">
                    Batal
                </button>
                
                {{-- Form ini action-nya berubah sesuai tombol yg ditekan --}}
                <form :action="deleteUrl" method="POST" class="w-full">
                    @csrf @method('DELETE')
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none sm:text-sm font-bold">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL FORM LTKM (POPUP LAMA) --}}
    <div id="modalLTKM" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center backdrop-blur-sm">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg mx-4 overflow-hidden transform transition-all scale-100">
            <div class="bg-red-600 p-4 flex justify-between items-center">
                <h3 class="font-bold text-white text-lg flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    Lapor LTKM (Mencurigakan)
                </h3>
                <button onclick="document.getElementById('modalLTKM').classList.add('hidden')" class="text-white/70 hover:text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            <form action="{{ route('compliance.ltkm.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Nama Nasabah / Terduga</label>
                    <input type="text" id="ltkm_name" name="customer_name" required readonly class="w-full bg-gray-100 border-gray-300 rounded-lg focus:ring-red-600 focus:border-red-600 font-bold uppercase cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">No. Identitas</label>
                    <input type="text" id="ltkm_identity" name="identity_no" readonly class="w-full bg-gray-100 border-gray-300 rounded-lg focus:ring-red-600 focus:border-red-600 font-mono text-gray-500 cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Indikasi Mencurigakan <span class="text-red-500">*</span></label>
                    <textarea name="suspicious_reason" rows="4" required class="w-full border-gray-300 rounded-lg focus:ring-red-600 focus:border-red-600" placeholder="Jelaskan..."></textarea>
                </div>
                <div class="pt-2">
                    <button type="submit" class="w-full bg-red-600 text-white font-bold py-3 rounded-lg hover:bg-red-700 shadow-lg transition transform active:scale-95">
                        KIRIM LAPORAN KE KEPATUHAN
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openLTKMModal(name, identity) {
        document.getElementById('ltkm_name').value = name;
        document.getElementById('ltkm_identity').value = identity || '-';
        document.getElementById('modalLTKM').classList.remove('hidden');
    }
</script>
@endsection