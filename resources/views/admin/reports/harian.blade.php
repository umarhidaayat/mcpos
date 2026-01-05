@extends('layouts.app')

@section('content')
<div class="flex flex-col h-full bg-gray-50">
    
    {{-- STYLE KHUSUS PRINT --}}
    <style>
        @media print {
            aside, nav, .no-print { display: none !important; }
            body, .bg-gray-50 { background: white !important; margin: 0; padding: 0; }
            .print-header { display: block !important; text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
            table { width: 100% !important; border-collapse: collapse; font-size: 11px; }
            th, td { border: 1px solid #000 !important; padding: 4px !important; }
            .card-box { border: 1px solid #000 !important; box-shadow: none !important; }
        }
        .print-header { display: none; }
    </style>

    {{-- HEADER & FILTER --}}
    <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-6 pb-4 border-b border-gray-200 no-print">
        
        <h2 class="font-bold text-2xl text-blue-900 leading-tight flex items-center gap-2">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            Laporan Mutasi Harian
        </h2>

        <form action="{{ route('mutasi.harian') }}" method="GET" class="flex flex-wrap items-center gap-3 justify-end">
            
            <div class="text-right border-r pr-3 border-gray-300 hidden md:block">
                <span class="block text-[10px] text-gray-500 font-bold uppercase tracking-wider">User Login</span>
                <span class="block text-sm font-bold text-blue-900">{{ Auth::user()->name }}</span>
            </div>

            @if(Auth::user()->role == 'admin')
                <div>
                    <select name="branch_id" class="border border-gray-300 rounded p-1.5 text-sm font-bold text-gray-700 focus:ring-blue-900 focus:border-blue-900 bg-white cursor-pointer" onchange="this.form.submit()">
                        <option value="">-- SEMUA CABANG --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ (isset($branchId) && $branchId == $branch->id) ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if(isset($activeCashiers) && count($activeCashiers) > 0)
                <div>
                    <select name="user_id" class="border border-blue-300 bg-blue-50 text-blue-900 rounded p-1.5 text-sm font-bold focus:ring-blue-900 focus:border-blue-900 cursor-pointer" onchange="this.form.submit()">
                        <option value="">-- REKAP HARIAN (GLOBAL) --</option>
                        @foreach($activeCashiers as $cashier)
                            <option value="{{ $cashier->id }}" {{ (isset($userId) && $userId == $cashier->id) ? 'selected' : '' }}>
                                LAPORAN: {{ strtoupper($cashier->name) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
            @endif

            <div>
                <input type="date" name="date" value="{{ $filterDate }}" 
                       class="border border-gray-300 rounded p-1.5 text-sm font-bold text-gray-700 focus:ring-blue-900 focus:border-blue-900 bg-white shadow-sm cursor-pointer hover:bg-gray-50" 
                       onchange="this.form.submit()">
            </div>

            <div class="ml-2">
                <button type="button" onclick="window.print()" class="bg-blue-900 text-white p-2 rounded hover:bg-blue-800 transition shadow border border-blue-900" title="Cetak Laporan">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                </button>
            </div>

        </form>
    </div>

    {{-- KONTEN UTAMA --}}
    <div class="space-y-6" id="printableArea">
        
        <div class="print-header">
            <h1 class="text-2xl font-bold uppercase">PT. MC-POS</h1>
            <p class="text-sm">Authorized Money Changer</p>
            <hr class="my-2 border-black">
            <h2 class="text-xl font-bold mt-2">LAPORAN MUTASI HARIAN</h2>
            <p class="text-sm">
                Tanggal: {{ \Carbon\Carbon::parse($filterDate)->isoFormat('dddd, D MMMM Y') }}
                @if(isset($userId) && $userId) | User: {{ strtoupper(\App\Models\User::find($userId)->name ?? '-') }} @endif
            </p>
        </div>

        {{-- BAGIAN 1: ARUS KAS TUNAI & POSISI ASET --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden card-box mb-6">
            <div class="bg-primary px-4 py-3 border-b flex justify-between items-center">
                <h3 class="font-bold text-white text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    ARUS KAS TUNAI & POSISI ASET
                </h3>
            </div>
            
            <div class="p-6">
                <div class="flex flex-col md:flex-row items-center justify-between gap-4 text-center">
                    
                    {{-- 1. MODAL KAS (IDR) --}}
                    <div class="flex-1 w-full bg-blue-50 p-4 rounded-xl border border-blue-100 card-box relative group">
                        <p class="text-[10px] text-blue-500 font-bold mb-1 uppercase tracking-wider">MODAL KAS (IDR)</p>
                        <span class="font-mono font-bold text-blue-800 text-lg">Rp {{ number_format($brankas['start']) }}</span>
                        {{-- Tooltip Info Aset Awal --}}
                        <div class="hidden group-hover:block absolute top-full left-0 w-full bg-gray-800 text-white text-[10px] p-2 rounded mt-1 z-20 shadow-lg">
                            Total Aset Awal (Kas + Valas): Rp {{ number_format($brankas['start_asset']) }}
                        </div>
                    </div>

                    <div class="text-gray-300 font-bold text-xl no-print">+</div>
                    
                    {{-- 2. PENJUALAN --}}
                    <div class="flex-1 w-full bg-green-50 p-4 rounded-xl border border-green-100 card-box">
                        <p class="text-[10px] text-green-600 font-bold mb-1 uppercase tracking-wider">PENJUALAN (IN)</p>
                        <span class="font-mono font-bold text-green-700 text-lg">Rp {{ number_format($brankas['in']) }}</span>
                    </div>

                    <div class="text-gray-300 font-bold text-xl no-print">-</div>
                    
                    {{-- 3. PEMBELIAN --}}
                    <div class="flex-1 w-full bg-red-50 p-4 rounded-xl border border-red-100 card-box">
                        <p class="text-[10px] text-red-600 font-bold mb-1 uppercase tracking-wider">PEMBELIAN (OUT)</p>
                        <span class="font-mono font-bold text-red-700 text-lg">Rp {{ number_format($brankas['out']) }}</span>
                    </div>

                    <div class="text-gray-300 font-bold text-xl no-print">-</div>

                    {{-- 4. BIAYA --}}
                    <div class="flex-1 w-full bg-orange-50 p-4 rounded-xl border border-orange-100 card-box">
                        <p class="text-[10px] text-orange-600 font-bold mb-1 uppercase tracking-wider">BIAYA OPS</p>
                        <span class="font-mono font-bold text-orange-700 text-lg">Rp {{ number_format($brankas['expense']) }}</span>
                    </div>

                    <div class="text-gray-300 font-bold text-xl no-print">=</div>
                    
                    {{-- 5. SISA FISIK (IDR) --}}
                    <div class="flex-1 w-full bg-white border-2 border-dashed border-blue-300 p-4 rounded-xl card-box">
                        <p class="text-[10px] text-gray-500 font-bold mb-1 uppercase tracking-wider">SISA FISIK (IDR)</p>
                        <span class="font-mono font-bold text-xl text-gray-700">Rp {{ number_format($brankas['end']) }}</span>
                    </div>

                    {{-- PEMISAH VISUAL --}}
                    <div class="hidden md:block w-px h-16 bg-gray-300 mx-2"></div>

                    {{-- 6. TOTAL ASET AKHIR (HIGHLIGHT UTAMA) --}}
                    <div class="flex-1 w-full bg-primary p-4 rounded-xl border border-primary text-white shadow-xl card-box transform md:scale-105">
                        <div class="flex items-center justify-center gap-1 mb-1">
                            <p class="text-[10px] text-secondary font-bold uppercase tracking-wider">TOTAL ASET AKHIR</p>
                            <svg class="w-3 h-3 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <span class="font-mono font-bold text-lg md:text-xl text-white">
                            Rp {{ number_format($brankas['end_asset']) }}
                        </span>
                        {{-- Rincian Kecil --}}
                        <div class="mt-2 pt-2 border-t border-white/20 text-[9px] text-blue-100 flex flex-col gap-0.5 text-left px-2">
                            <div class="flex justify-between"><span>Tunai:</span> <span>{{ number_format($brankas['end']) }}</span></div>
                            <div class="flex justify-between"><span>+ Valas:</span> <span class="text-secondary font-bold">{{ number_format($brankas['end_valas']) }}</span></div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- BAGIAN 2: TABEL VALAS --}}
        <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden card-box">
             <div class="p-3 bg-gray-50 border-b">
                 <h3 class="font-bold text-primary text-sm flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    REKAPITULASI STOK VALUTA ASING
                 </h3>
             </div>
             
             <div class="overflow-x-auto">
                <table class="w-full text-sm border-collapse">
                   <thead>
                       {{-- HEADER: Ukuran font diseragamkan ke text-xs --}}
                       <tr class="bg-primary text-white text-xs uppercase font-bold text-center">
                           <th class="p-2 border-r border-white/20 text-left sticky left-0 z-10 bg-primary">MATA UANG</th>
                           <th class="p-2 border-r border-white/20 bg-primary/90" colspan="2">STOK AWAL</th>
                           <th class="p-2 border-r border-white/20 bg-green-700" colspan="2">BELI (MASUK)</th>
                           <th class="p-2 border-r border-white/20 bg-red-700" colspan="2">JUAL (KELUAR)</th>
                           <th class="p-2" colspan="3">STOK AKHIR</th>
                       </tr>
                       <tr class="bg-gray-100 text-gray-600 text-xs font-bold text-center border-b shadow-sm">
                           <th class="p-2 border-r bg-white text-left sticky left-0 z-10 border-b">Kode</th>
                           
                           <th class="p-2 border-r border-b">Qty</th>
                           <th class="p-2 border-r border-b">Total IDR</th>
                           
                           <th class="p-2 border-r bg-green-50 text-green-700 border-b">Qty</th><th class="p-2 border-r bg-green-50 text-green-700 border-b">Total IDR</th>
                           
                           <th class="p-2 border-r bg-red-50 text-red-700 border-b">Qty</th><th class="p-2 border-r bg-red-50 text-red-700 border-b">Total IDR</th>
                           
                           <th class="p-2 border-r bg-blue-50 text-primary border-b">Qty Akhir</th><th class="p-2 border-r bg-blue-50 text-primary border-b">Avg Rate</th><th class="p-2 bg-blue-50 text-primary border-b">Valuasi</th>
                       </tr>
                   </thead>
                   <tbody class="divide-y divide-gray-100">
                       @foreach($currencyReport as $row)
                       {{-- BODY: Ukuran font diseragamkan ke text-xs --}}
                       <tr class="text-center font-mono text-xs hover:bg-yellow-50 transition-colors">
                           <td class="p-2 border-r font-bold text-left bg-white sticky left-0 z-10 text-primary">{{ $row['currency'] }}</td>
                           
                           <td class="p-2 border-r text-gray-500">{{ number_format($row['awal']['qty']) }}</td>
                           <td class="p-2 border-r text-gray-600 font-medium">{{ number_format($row['awal']['total']) }}</td>

                           <td class="p-2 border-r text-green-600 font-bold bg-green-50/20">{{ $row['beli']['qty'] > 0 ? number_format($row['beli']['qty']) : '-' }}</td>
                           <td class="p-2 border-r text-green-600 bg-green-50/20">{{ $row['beli']['total'] > 0 ? number_format($row['beli']['total']) : '-' }}</td>

                           <td class="p-2 border-r text-red-600 font-bold bg-red-50/20">{{ $row['jual']['qty'] > 0 ? number_format($row['jual']['qty']) : '-' }}</td>
                           <td class="p-2 border-r text-red-600 bg-red-50/20">{{ $row['jual']['total'] > 0 ? number_format($row['jual']['total']) : '-' }}</td>

                           <td class="p-2 border-r font-bold text-primary bg-blue-50/30">{{ number_format($row['akhir']['qty']) }}</td>
                           
                           {{-- Font size konsisten (tidak lagi text-[9px]), desimal aktif --}}
                           <td class="p-2 border-r text-primary bg-blue-50/30">{{ number_format($row['akhir']['avgRate'], 2) }}</td>
                           
                           <td class="p-2 font-bold text-primary bg-blue-50/30">{{ number_format($row['akhir']['valuation']) }}</td>
                       </tr>
                       @endforeach
                   </tbody>
                   <tfoot class="bg-primary text-white text-xs font-bold border-t-2 border-primary">
                       <tr>
                            <td colspan="9" class="p-2 text-right uppercase">Total Valuasi Aset Valas Akhir:</td>
                            <td class="p-2 text-center text-secondary">Rp {{ number_format($valuation['end']) }}</td>
                       </tr>
                   </tfoot>
                </table>
             </div>
        </div>
    </div>
</div>
@endsection