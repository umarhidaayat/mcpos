@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto p-6 pb-32">
    
    {{-- STYLE CETAK --}}
    <style>
        @media print {
            @page { size: A4; margin: 20mm; }
            body { background: white !important; font-family: 'Times New Roman', serif; color: black !important; }
            aside, nav, .no-print, header, footer { display: none !important; }
            .shadow-lg, .shadow, .rounded-xl, .border { box-shadow: none !important; border: none !important; border-radius: 0 !important; }
            .bg-blue-50, .bg-red-50, .bg-green-50, .bg-white { background-color: transparent !important; }
            .text-blue-900, .text-red-900, .text-green-700 { color: black !important; }
            .print-header { display: block !important; text-align: center; border-bottom: 2px solid black; margin-bottom: 20px; padding-bottom: 10px; }
            .border-b { border-bottom: 1px solid black !important; }
            .border-t { border-top: 1px solid black !important; }
        }
        .print-header { display: none; }
    </style>

    {{-- FILTER (LAYAR SAJA) --}}
    <div class="bg-white p-4 rounded-xl shadow border mb-6 flex justify-between items-center no-print">
        <h1 class="text-xl font-bold text-blue-900">Laporan Laba Rugi</h1>
        <form action="{{ route('keuangan.labarugi') }}" method="GET" class="flex gap-2">
            @if(Auth::user()->role == 'admin')
            <select name="branch_id" class="border rounded p-1.5 text-sm" onchange="this.form.submit()">
                <option value="">Semua Cabang</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
            @endif
            <select name="month" class="border rounded p-1.5 text-sm" onchange="this.form.submit()">
                @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                @endforeach
            </select>
            <select name="year" class="border rounded p-1.5 text-sm" onchange="this.form.submit()">
                @foreach(range(date('Y')-2, date('Y')+2) as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
            <button type="button" onclick="window.print()" class="bg-gray-800 text-white px-3 py-1.5 rounded text-sm font-bold">Print</button>
        </form>
    </div>

    {{-- KERTAS KERJA LAPORAN --}}
    <div class="bg-white p-8 rounded-xl shadow-lg border border-gray-200" id="printableArea">
        
        <div class="print-header">
            <h2 class="text-2xl font-bold uppercase">MC-POS SYSTEM</h2>
            <h3 class="text-xl font-bold mt-2">LAPORAN LABA RUGI</h3>
            <p class="text-sm">Periode: {{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }}</p>
        </div>

        <div class="text-center mb-8 border-b-2 border-black pb-4 no-print">
            <h2 class="text-2xl font-bold uppercase">MC-POS SYSTEM</h2>
            <h3 class="text-xl font-bold mt-2">LAPORAN LABA RUGI</h3>
            <p class="text-sm">Periode: {{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }}</p>
        </div>

        <div class="space-y-6 font-serif">
            
            {{-- 1. PENDAPATAN --}}
            <div>
                <h4 class="font-bold text-lg uppercase mb-2 border-b border-gray-300">1. PENDAPATAN USAHA</h4>
                <div class="flex justify-between py-1 px-2">
                    <span>Penjualan Valas (Omzet)</span>
                    <span class="font-mono">Rp {{ number_format($totalPenjualan) }}</span>
                </div>
            </div>

            {{-- 2. HPP --}}
            <div>
                <h4 class="font-bold text-lg uppercase mb-2 border-b border-gray-300">2. HARGA POKOK PENJUALAN (HPP)</h4>
                <div class="flex justify-between py-1 px-2 text-sm text-gray-600">
                    <span>Persediaan Awal</span>
                    <span class="font-mono">Rp {{ number_format($valuasiAwalBulan) }}</span>
                </div>
                <div class="flex justify-between py-1 px-2 text-sm text-gray-600">
                    <span>+ Pembelian Valas</span>
                    <span class="font-mono">Rp {{ number_format($totalPembelian) }}</span>
                </div>
                <div class="flex justify-between py-1 px-2 text-sm text-gray-600 border-b border-dashed border-gray-300">
                    <span>- Persediaan Akhir</span>
                    <span class="font-mono">(Rp {{ number_format($nilaiStokAkhir) }})</span>
                </div>
                <div class="flex justify-between py-2 px-2 font-bold text-red-700 bg-red-50">
                    <span>TOTAL HPP</span>
                    <span class="font-mono">(Rp {{ number_format($valuasiAwalBulan + $totalPembelian - $nilaiStokAkhir) }})</span>
                </div>
            </div>

            {{-- 3. LABA KOTOR --}}
            <div class="flex justify-between py-3 px-4 font-bold text-lg bg-blue-50 border border-blue-100">
                <span>LABA KOTOR (GROSS PROFIT)</span>
                <span class="font-mono text-blue-900">Rp {{ number_format($grossProfit) }}</span>
            </div>

            {{-- 4. BEBAN OPERASIONAL --}}
            <div>
                <h4 class="font-bold text-lg uppercase mb-2 border-b border-gray-300">3. BEBAN OPERASIONAL</h4>
                @foreach($expenses as $exp)
                <div class="flex justify-between py-1 px-2 text-sm">
                    <span>Beban {{ $exp->category }}</span>
                    <span class="font-mono">Rp {{ number_format($exp->total) }}</span>
                </div>
                @endforeach
                <div class="flex justify-between py-2 px-2 font-bold text-red-700 bg-red-50 mt-2">
                    <span>TOTAL BEBAN</span>
                    <span class="font-mono">(Rp {{ number_format($totalBeban) }})</span>
                </div>
            </div>

            {{-- 5. LABA BERSIH --}}
            <div class="mt-8 border-t-4 border-black pt-4">
                <div class="flex justify-between items-center text-2xl font-bold">
                    <span>LABA / RUGI BERSIH</span>
                    <span class="{{ $netProfit >= 0 ? 'text-green-800' : 'text-red-700' }} font-mono">
                        Rp {{ number_format($netProfit) }}
                    </span>
                </div>
            </div>

            {{-- TANDA TANGAN (Print Only) --}}
            <div class="hidden print:flex mt-16 justify-between text-center px-10">
                <div>
                    <p class="mb-16">Disiapkan Oleh,</p>
                    <p class="border-t border-black pt-1 font-bold">Admin Keuangan</p>
                </div>
                <div>
                    <p class="mb-16">Disetujui Oleh,</p>
                    <p class="border-t border-black pt-1 font-bold">Pimpinan</p>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection