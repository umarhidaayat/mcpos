@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto p-6 pb-32">
    
    {{-- STYLE KHUSUS CETAK --}}
    <style>
        @media print {
            @page { size: A4 landscape; margin: 10mm; } /* Landscape agar muat 2 kolom lebar */
            body { background: white !important; font-family: 'Times New Roman', serif; color: black !important; -webkit-print-color-adjust: exact; }
            
            /* Sembunyikan elemen navigasi */
            aside, nav, .no-print, header, footer, button, .hidden-print { display: none !important; }
            
            /* Reset Container */
            .max-w-6xl { max-width: 100% !important; padding: 0 !important; margin: 0 !important; }
            .bg-white { box-shadow: none !important; border: none !important; }
            
            /* Header Cetak */
            .print-header { display: block !important; text-align: center; border-bottom: 3px double black; margin-bottom: 20px; padding-bottom: 10px; }
            
            /* Layout Grid 2 Kolom (Aktiva | Pasiva) */
            .report-grid { display: flex !important; gap: 20px; width: 100%; align-items: stretch; }
            .report-col { flex: 1; border: 1px solid black !important; padding: 10px; height: auto; }
            
            /* Styling Teks Laporan */
            h4 { background-color: #ddd !important; color: black !important; border-bottom: 1px solid black; text-align: center; padding: 5px; margin: -10px -10px 10px -10px; font-weight: bold; }
            .bg-blue-50, .bg-red-50, .bg-yellow-50 { background-color: transparent !important; }
            .text-blue-900, .text-red-900, .text-green-700 { color: black !important; }
            
            /* Garis & Total */
            .border-b { border-bottom: 1px dashed black !important; }
            .border-t-2 { border-top: 2px solid black !important; }
        }
        .print-header { display: none; }
    </style>

    {{-- FILTER (TAMPIL DI LAYAR) --}}
    <div class="bg-white p-4 rounded-xl shadow border mb-6 flex justify-between items-center no-print">
        <h1 class="text-xl font-bold text-blue-900 flex items-center gap-2">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            Neraca (Balance Sheet)
        </h1>
        <form action="{{ route('keuangan.neraca') }}" method="GET" class="flex gap-2 items-center">
            <span class="text-sm font-bold text-gray-600">Periode Tahun:</span>
            <select name="year" class="border rounded-lg p-2 text-sm font-bold focus:ring-blue-900" onchange="this.form.submit()">
                @foreach(range(date('Y')-3, date('Y')+1) as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
            <button type="button" onclick="window.print()" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-bold shadow hover:bg-black transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                PRINT
            </button>
        </form>
    </div>

    {{-- KERTAS KERJA --}}
    <div class="bg-white p-8 rounded-xl shadow-lg border border-gray-200" id="printableArea">
        
        {{-- HEADER CETAK --}}
        <div class="print-header">
            <h2 class="text-2xl font-bold uppercase">MC-POS SYSTEM</h2>
            <h3 class="text-xl font-bold mt-2">NERACA KEUANGAN</h3>
            <p class="text-sm">Per 31 Desember {{ $year }}</p>
        </div>

        {{-- HEADER LAYAR --}}
        <div class="text-center mb-8 border-b-2 border-black pb-4 no-print">
            <h2 class="text-2xl font-bold uppercase">MC-POS SYSTEM</h2>
            <h3 class="text-xl font-bold mt-2">NERACA KEUANGAN</h3>
            <p class="text-sm text-gray-500">Posisi Per 31 Desember {{ $year }}</p>
        </div>

        {{-- GRID UTAMA (KIRI: ASET | KANAN: PASIVA) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 font-serif report-grid">
            
            {{-- KOLOM KIRI: AKTIVA (ASET) --}}
            <div class="border rounded p-4 h-full flex flex-col report-col">
                <h4 class="bg-blue-900 text-white text-center font-bold py-2 mb-4 uppercase text-sm tracking-wider">AKTIVA (ASSETS)</h4>
                
                <div class="flex-1 space-y-2">
                    {{-- LOOPING ASET --}}
                    @foreach($assets as $acc)
                        @if($acc->balance != 0)
                        <div class="flex justify-between text-sm border-b border-dashed border-gray-200 pb-1">
                            <span>{{ $acc->code }} - {{ $acc->name }}</span>
                            <span class="font-mono font-bold text-gray-700">Rp {{ number_format($acc->balance) }}</span>
                        </div>
                        @endif
                    @endforeach
                </div>

                {{-- TOTAL ASET --}}
                <div class="mt-6 pt-4 border-t-2 border-black flex justify-between items-center text-lg font-bold bg-blue-50 p-2">
                    <span>TOTAL AKTIVA</span>
                    <span class="text-blue-900 font-mono">Rp {{ number_format($totalAssets) }}</span>
                </div>
            </div>

            {{-- KOLOM KANAN: PASIVA (KEWAJIBAN + MODAL) --}}
            <div class="border rounded p-4 h-full flex flex-col report-col">
                <h4 class="bg-red-800 text-white text-center font-bold py-2 mb-4 uppercase text-sm tracking-wider">PASIVA (LIABILITIES & EQUITY)</h4>
                
                {{-- 1. KEWAJIBAN --}}
                <div class="mb-6">
                    <h5 class="font-bold text-gray-700 border-b border-gray-300 mb-2 text-sm uppercase">I. KEWAJIBAN</h5>
                    @foreach($liabilities as $acc)
                        @if($acc->balance != 0)
                        <div class="flex justify-between text-sm border-b border-dashed border-gray-200 pb-1">
                            <span>{{ $acc->code }} - {{ $acc->name }}</span>
                            <span class="font-mono font-bold text-gray-700">Rp {{ number_format($acc->balance) }}</span>
                        </div>
                        @endif
                    @endforeach
                    <div class="flex justify-between text-sm font-bold mt-2 text-red-600">
                        <span>Total Kewajiban</span>
                        <span>Rp {{ number_format($totalLiabilities) }}</span>
                    </div>
                </div>

                {{-- 2. EKUITAS --}}
                <div class="mb-4">
                    <h5 class="font-bold text-gray-700 border-b border-gray-300 mb-2 text-sm uppercase">II. EKUITAS</h5>
                    @foreach($equities as $acc)
                        @if($acc->balance != 0)
                        <div class="flex justify-between text-sm border-b border-dashed border-gray-200 pb-1">
                            <span>{{ $acc->code }} - {{ $acc->name }}</span>
                            <span class="font-mono font-bold text-gray-700">Rp {{ number_format($acc->balance) }}</span>
                        </div>
                        @endif
                    @endforeach
                    
                    {{-- LABA DITAHAN (AUTO) --}}
                    <div class="flex justify-between text-sm border-b border-dashed border-gray-200 pb-1 bg-yellow-50">
                        <span class="font-bold">Laba Ditahan / Berjalan</span>
                        <span class="font-mono font-bold text-blue-700">Rp {{ number_format($currentEarnings) }}</span>
                    </div>

                    <div class="flex justify-between text-sm font-bold mt-2 text-green-700">
                        <span>Total Ekuitas</span>
                        <span>Rp {{ number_format($totalEquity + $currentEarnings) }}</span>
                    </div>
                </div>

                {{-- TOTAL PASIVA --}}
                <div class="mt-auto pt-4 border-t-2 border-black flex justify-between items-center text-lg font-bold bg-red-50 p-2">
                    <span>TOTAL PASIVA</span>
                    <span class="text-red-900 font-mono">Rp {{ number_format($totalPasiva) }}</span>
                </div>
            </div>

        </div>

        {{-- TANDA TANGAN (HANYA MUNCUL SAAT PRINT) --}}
        <div class="hidden print:flex mt-12 justify-between text-center px-10">
            <div>
                <p class="mb-20">Disiapkan Oleh,</p>
                <p class="border-t border-black pt-1 font-bold w-48 mx-auto">Bagian Keuangan</p>
            </div>
            <div>
                <p class="mb-1">Denpasar, 31 Desember {{ $year }}</p>
                <p class="mb-20">Mengetahui,</p>
                <p class="border-t border-black pt-1 font-bold w-48 mx-auto">Direktur Utama</p>
            </div>
        </div>

    </div>
</div>
@endsection