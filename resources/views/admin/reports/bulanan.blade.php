@extends('layouts.app')

@section('content')
<style>
    /* ========================================== */
    /* 1. LAYAR BIASA (TETAP BAGUS & BERWARNA)    */
    /* ========================================== */
    :root { --navy: #0A2647; --navy-light: #144272; --gold: #D4AF37; }
    
    @media screen {
        .table-responsive { overflow-x: auto; }
        .print-only { display: none !important; }
    }

    /* ========================================== */
    /* 2. MODE PRINT (PERBAIKAN TOTAL)            */
    /* ========================================== */
    @media print {
        @page { 
            margin: 1cm;
            size: auto; 
        }
        
        /* RESET TOTAL AGAR HALAMAN BISA LANJUT (PAGINATION) */
        html, body {
            background: white !important;
            color: black !important;
            height: auto !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: visible !important; /* KUNCI: Agar tidak terpotong */
        }

        /* MATIKAN FLEXBOX & SCROLL PADA CONTAINER UTAMA */
        .no-print, nav, header, footer, .sidebar, .btn-action, form, button, .screen-only { 
            display: none !important; 
        }

        /* PAKSA SEMUA CONTAINER JADI BLOK BIASA */
        .main-container, 
        #laporan-bulanan, 
        .table-responsive,
        .flex, 
        .flex-col, 
        .min-h-screen { 
            display: block !important; 
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            overflow: visible !important;
            position: static !important;
            box-shadow: none !important;
            border: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        /* ELEMENT KHUSUS PRINT MUNCUL */
        .print-only { display: block !important; }

        /* HEADER LAPORAN */
        .print-header { 
            display: block !important; 
            text-align: center; 
            margin-bottom: 20px; 
            border-bottom: 3px solid black !important; 
            padding-bottom: 10px; 
        }
        .print-header h1 { font-size: 24px !important; font-weight: bold !important; margin: 0; }
        .print-header p { font-size: 14px !important; margin: 2px 0; }

        /* TABEL RINGKASAN (SEDERHANA) */
        .simple-summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 12px !important; 
        }
        .simple-summary-table td, .simple-summary-table th {
            border: 1px solid black;
            padding: 6px;
            vertical-align: top;
        }
        .simple-summary-table th {
            background-color: #f0f0f0 !important;
            font-weight: bold;
            text-align: left;
        }

        /* TABEL MUTASI (SUPAYA HEADER MUNCUL DI HALAMAN 2) */
        table.mutasi-table { 
            width: 100% !important; 
            border-collapse: collapse; 
            font-size: 11px !important; 
            page-break-inside: auto; 
        }
        
        table.mutasi-table thead { 
            display: table-header-group; 
        }
        
        table.mutasi-table tr { 
            page-break-inside: avoid; 
            page-break-after: auto; 
        }
        
        table.mutasi-table td, table.mutasi-table th { 
            border: 1px solid black !important; 
            padding: 5px; 
            color: black !important;
        }
        
        /* HEADER TABEL ABU-ABU (HEMAT TINTA) */
        table.mutasi-table th {
            background-color: #e0e0e0 !important; 
            color: black !important;
        }

        /* TANDA TANGAN */
        .signature-section { 
            page-break-inside: avoid; 
            margin-top: 40px; 
            display: flex !important; 
            justify-content: flex-end;
        }
    }
    
    .print-header { display: none; }
</style>

{{-- CONTAINER UTAMA --}}
<div class="flex flex-col min-h-screen bg-gray-50 pb-20 font-sans main-container">

    {{-- HEADER & FILTER (LAYAR SAJA) --}}
    <div class="bg-white p-5 shadow-md border-b-2 border-[#D4AF37] mb-6 z-20 no-print">
        <div class="flex flex-col md:flex-row justify-between items-center gap-4">
            <div class="flex items-center gap-4">
                <div class="bg-[#0A2647] p-3 rounded-xl text-[#D4AF37] shadow-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
                <div>
                    <h2 class="font-bold text-[#0A2647] text-2xl">Mutasi Bulanan</h2>
                    <p class="text-sm text-gray-500 font-bold uppercase">Periode: {{ date('F Y', mktime(0, 0, 0, $filterMonth, 1, $filterYear)) }}</p>
                </div>
            </div>
            <div class="flex gap-2">
                <button onclick="window.print()" class="bg-red-600 text-white px-5 py-2 rounded-lg font-bold text-xs hover:bg-red-700 transition shadow flex items-center gap-2">
                    EXPORT PDF / PRINT
                </button>
                <button onclick="exportTableToExcel('laporan-bulanan')" class="bg-green-600 text-white px-5 py-2 rounded-lg font-bold text-xs hover:bg-green-700 transition shadow flex items-center gap-2">
                    EXPORT EXCEL
                </button>
            </div>
        </div>

        {{-- FILTER FORM --}}
        <div class="mt-6 pt-4 border-t border-gray-100">
            <form action="{{ route('mutasi.bulanan') }}" method="GET" class="flex flex-wrap items-center gap-3">
                @if(Auth::user()->role == 'admin')
                    <select name="branch_id" class="border border-gray-300 rounded-lg p-2 text-sm font-bold text-[#0A2647] uppercase cursor-pointer" onchange="this.form.submit()">
                        <option value="">-- SEMUA CABANG --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="month" class="border border-gray-300 rounded-lg p-2 text-sm font-bold text-gray-700 cursor-pointer" onchange="this.form.submit()">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}" {{ $filterMonth == $m ? 'selected' : '' }}>{{ date('F', mktime(0,0,0,$m, 1)) }}</option>
                    @endforeach
                </select>
                <select name="year" class="border border-gray-300 rounded-lg p-2 text-sm font-bold text-gray-700 cursor-pointer" onchange="this.form.submit()">
                    @foreach(range(date('Y')-2, date('Y')+2) as $y)
                        <option value="{{ $y }}" {{ $filterYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- AREA KONTEN LAPORAN --}}
    {{-- ===================================================================== --}}
    <div id="laporan-bulanan" class="bg-white mx-auto w-full max-w-[95%] p-6 md:p-8 rounded-none md:rounded-2xl shadow-none md:shadow-xl border border-gray-200">
        
        {{-- KOP SURAT (HANYA MUNCUL SAAT PRINT) --}}
        <div class="print-header">
            <p class="text-sm">LAPORAN MUTASI BULANAN</p>
            <p class="text-sm">Periode: {{ date('F Y', mktime(0, 0, 0, $filterMonth, 1, $filterYear)) }}</p>
        </div>

        {{-- PERHITUNGAN PHP --}}
        @php
            $hpp = $valuation['start'] + $brankas['out'] - $valuation['end'];
            $labaKotor = $brankas['in'] - $hpp;
            $biayaOps = $brankas['expense'];
            $labaBersih = $labaKotor - $biayaOps;
        @endphp

        {{-- =================================================== --}}
        {{-- A. TAMPILAN LAYAR (KARTU WARNA-WARNI) --}}
        {{-- =================================================== --}}
        <div class="screen-only">
            {{-- SUMMARY CARDS --}}
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
                <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg">
                    <span class="text-[10px] text-blue-600 font-bold uppercase block">MODAL AWAL (TGL 1)</span>
                    <span class="text-sm font-mono font-bold text-blue-800">Rp {{ number_format($brankas['start']) }}</span>
                </div>
                <div class="p-3 bg-green-50 border border-green-200 rounded-lg">
                    <span class="text-[10px] text-green-700 font-bold uppercase block">PENJUALAN (IN)</span>
                    <span class="text-sm font-mono font-bold text-green-700">Rp {{ number_format($brankas['in']) }}</span>
                </div>
                <div class="p-3 bg-red-50 border border-red-200 rounded-lg">
                    <span class="text-[10px] text-red-600 font-bold uppercase block">PEMBELIAN (OUT)</span>
                    <span class="text-sm font-mono font-bold text-red-600">Rp {{ number_format($brankas['out']) }}</span>
                </div>
                <div class="p-3 bg-orange-50 border border-orange-200 rounded-lg">
                    <span class="text-[10px] text-orange-600 font-bold uppercase block">BIAYA OPS</span>
                    <span class="text-sm font-mono font-bold text-orange-600">Rp {{ number_format($brankas['expense']) }}</span>
                </div>
                <div class="p-3 bg-[#0A2647] text-white rounded-lg border border-[#D4AF37]">
                    <span class="text-[10px] text-[#D4AF37] font-bold uppercase block">SALDO AKHIR (IDR)</span>
                    <span class="text-lg font-mono font-bold">Rp {{ number_format($brankas['end']) }}</span>
                </div>
            </div>

            {{-- ANALISA KEUANGAN (HPP & LABA RUGI) --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                {{-- KARTU HPP --}}
                <div class="border border-gray-200 rounded-lg overflow-hidden">
                    <div class="bg-gray-100 px-4 py-2 border-b border-gray-200 font-bold text-gray-700 text-sm">
                        1. HARGA POKOK PENJUALAN (HPP)
                    </div>
                    <div class="p-4 bg-white text-xs space-y-2">
                        <div class="flex justify-between"><span class="text-gray-600">Persediaan Awal Valas</span><span class="font-mono font-bold">{{ number_format($valuation['start']) }}</span></div>
                        <div class="flex justify-between"><span class="text-gray-600">Pembelian Valas (+)</span><span class="font-mono font-bold text-red-600">{{ number_format($brankas['out']) }}</span></div>
                        <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-600">Persediaan Akhir Valas (-)</span><span class="font-mono font-bold text-blue-600">({{ number_format($valuation['end']) }})</span></div>
                        <div class="flex justify-between pt-1 font-bold bg-gray-50 p-2 rounded"><span class="text-gray-800">TOTAL HPP</span><span class="font-mono text-gray-900">{{ number_format($hpp) }}</span></div>
                    </div>
                </div>
                {{-- KARTU LABA RUGI --}}
                <div class="border border-[#D4AF37] rounded-lg overflow-hidden">
                    <div class="bg-[#0A2647] px-4 py-2 border-b border-[#D4AF37] font-bold text-white text-sm">
                        2. LABA / RUGI BERSIH
                    </div>
                    <div class="p-4 bg-white text-xs space-y-2">
                        <div class="flex justify-between"><span class="text-gray-600">Penjualan Valas</span><span class="font-mono font-bold text-green-600">{{ number_format($brankas['in']) }}</span></div>
                        <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-600">HPP (-)</span><span class="font-mono font-bold text-red-500">({{ number_format($hpp) }})</span></div>
                        <div class="flex justify-between font-bold"><span class="text-gray-700">Laba Kotor</span><span class="font-mono">{{ number_format($labaKotor) }}</span></div>
                        <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-600">Biaya Ops (-)</span><span class="font-mono font-bold text-orange-600">({{ number_format($biayaOps) }})</span></div>
                        <div class="flex justify-between pt-1 p-2 rounded {{ $labaBersih >= 0 ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800' }}">
                            <span class="font-bold uppercase">LABA BERSIH</span><span class="font-mono font-black text-sm">Rp {{ number_format($labaBersih) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        {{-- =================================================== --}}
        {{-- B. TAMPILAN PRINT (TABEL RINGKASAN SEDERHANA) --}}
        {{-- =================================================== --}}
        <div class="print-only">
            
            {{-- TABEL 1: RINGKASAN ARUS KAS & HPP --}}
            <table class="simple-summary-table">
                <tr>
                    <th colspan="2" style="background-color: #ddd;">I. RINGKASAN ARUS KAS (CASH FLOW)</th>
                    <th colspan="2" style="background-color: #ddd;">II. HARGA POKOK PENJUALAN (HPP)</th>
                </tr>
                <tr>
                    <td>MODAL AWAL (TGL 1)</td>
                    <td style="text-align: right;">Rp {{ number_format($brankas['start']) }}</td>
                    
                    <td>Persediaan Awal Valas</td>
                    <td style="text-align: right;">{{ number_format($valuation['start']) }}</td>
                </tr>
                <tr>
                    <td>PENJUALAN (IN)</td>
                    <td style="text-align: right;">Rp {{ number_format($brankas['in']) }}</td>
                    
                    <td>Pembelian Valas (+)</td>
                    <td style="text-align: right;">{{ number_format($brankas['out']) }}</td>
                </tr>
                <tr>
                    <td>PEMBELIAN (OUT)</td>
                    <td style="text-align: right;">Rp {{ number_format($brankas['out']) }}</td>
                    
                    <td>Persediaan Akhir Valas (-)</td>
                    <td style="text-align: right;">({{ number_format($valuation['end']) }})</td>
                </tr>
                <tr>
                    <td>BIAYA OPS</td>
                    <td style="text-align: right;">Rp {{ number_format($brankas['expense']) }}</td>
                    
                    <td style="font-weight: bold;">TOTAL HPP</td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format($hpp) }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">SALDO AKHIR (IDR)</td>
                    <td style="text-align: right; font-weight: bold;">Rp {{ number_format($brankas['end']) }}</td>
                    <td colspan="2"></td>
                </tr>
            </table>

            {{-- TABEL 2: LABA RUGI SEDERHANA --}}
            <table class="simple-summary-table" style="width: 60%;">
                <tr>
                    <th colspan="2" style="background-color: #ddd;">III. LABA / RUGI BERSIH</th>
                </tr>
                <tr>
                    <td>Penjualan Valas</td>
                    <td style="text-align: right;">{{ number_format($brankas['in']) }}</td>
                </tr>
                <tr>
                    <td>HPP (-)</td>
                    <td style="text-align: right;">({{ number_format($hpp) }})</td>
                </tr>
                <tr style="background-color: #f9f9f9;">
                    <td><strong>Laba Kotor</strong></td>
                    <td style="text-align: right;"><strong>{{ number_format($labaKotor) }}</strong></td>
                </tr>
                <tr>
                    <td>Biaya Ops (-)</td>
                    <td style="text-align: right;">({{ number_format($biayaOps) }})</td>
                </tr>
                <tr>
                    <td style="font-weight: bold; border-top: 2px solid black;">LABA BERSIH</td>
                    <td style="text-align: right; font-weight: bold; border-top: 2px solid black;">Rp {{ number_format($labaBersih) }}</td>
                </tr>
            </table>
            <br>
        </div>


        {{-- =================================================== --}}
        {{-- C. TABEL RINCIAN MUTASI (AUTO PAGINATION) --}}
        {{-- =================================================== --}}
        <h3 class="font-bold text-[#0A2647] text-sm uppercase mb-2 border-l-4 border-[#D4AF37] pl-3 no-print">Rincian Mutasi Per Mata Uang</h3>
        <h3 class="print-only" style="font-weight: bold; margin-bottom: 10px; font-size: 14px;">IV. RINCIAN MUTASI PER MATA UANG</h3>
        
        <div class="table-responsive">
            {{-- [PERBAIKAN UTAMA] Menambahkan 'w-full text-sm ...' agar tabel tidak mengecil di layar --}}
            <table class="mutasi-table w-full text-sm text-left border border-gray-200">
                <thead class="bg-[#0A2647] text-[#D4AF37] text-xs uppercase font-bold">
                    <tr>
                        <th class="p-2 text-center align-middle" rowspan="2">MATA UANG</th>
                        <th class="p-2 text-center border-l border-blue-800" colspan="2">STOK AWAL</th>
                        <th class="p-2 text-center border-l border-blue-800 bg-green-900/30" colspan="2">BELI (MASUK)</th>
                        <th class="p-2 text-center border-l border-blue-800 bg-red-900/30" colspan="2">JUAL (KELUAR)</th>
                        <th class="p-2 text-center border-l border-blue-800" colspan="3">STOK AKHIR</th>
                    </tr>
                    <tr>
                        <th class="p-1 text-center border-t border-blue-800 border-l text-white/70">Qty</th>
                        <th class="p-1 text-center border-t border-blue-800 border-l text-white/70">Total</th>

                        <th class="p-1 text-center border-t border-blue-800 border-l bg-green-900/30 text-green-200">Qty</th>
                        <th class="p-1 text-center border-t border-blue-800 border-l bg-green-900/30 text-green-200">Total</th>

                        <th class="p-1 text-center border-t border-blue-800 border-l bg-red-900/30 text-red-200">Qty</th>
                        <th class="p-1 text-center border-t border-blue-800 border-l bg-red-900/30 text-red-200">Total</th>

                        <th class="p-1 text-center border-t border-blue-800 border-l text-white/70">Qty</th>
                        <th class="p-1 text-center border-t border-blue-800 border-l text-white/70">Avg Rate</th>
                        <th class="p-1 text-center border-t border-blue-800 border-l text-white/70">Valuasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($currencyReport as $index => $row)
                    <tr class="{{ $index % 2 == 0 ? 'bg-white' : 'bg-gray-50' }} hover:bg-blue-50 font-mono text-xs md:text-sm">
                        <td class="p-2 font-bold text-center text-[#0A2647] border-r">{{ $row['currency'] ?? $row['code'] }}</td>
                        
                        <td class="p-2 text-right text-gray-500">{{ number_format($row['awal']['qty']) }}</td>
                        <td class="p-2 text-right text-gray-600 font-medium border-r">{{ number_format($row['awal']['total']) }}</td>

                        <td class="p-2 text-right text-green-600 font-bold bg-green-50/50">{{ $row['beli']['qty'] > 0 ? number_format($row['beli']['qty']) : '-' }}</td>
                        <td class="p-2 text-right text-green-600 bg-green-50/50 border-r">{{ $row['beli']['total'] > 0 ? number_format($row['beli']['total']) : '-' }}</td>

                        <td class="p-2 text-right text-red-600 font-bold bg-red-50/50">{{ $row['jual']['qty'] > 0 ? number_format($row['jual']['qty']) : '-' }}</td>
                        <td class="p-2 text-right text-red-600 bg-red-50/50 border-r">{{ $row['jual']['total'] > 0 ? number_format($row['jual']['total']) : '-' }}</td>

                        <td class="p-2 text-right font-bold text-[#0A2647] bg-blue-50/50">{{ number_format($row['akhir']['qty']) }}</td>
                        <td class="p-2 text-right text-[#0A2647] bg-blue-50/50 text-[10px] md:text-xs">{{ number_format($row['akhir']['avgRate'], 2) }}</td>
                        <td class="p-2 text-right font-bold text-[#0A2647] bg-blue-50/50">{{ number_format($row['akhir']['valuation']) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                {{-- FOOTER TABEL --}}
                <tfoot class="bg-[#0A2647] text-white text-xs font-bold border-t-2 border-[#D4AF37]">
                   <tr>
                        <td colspan="9" class="p-2 text-right uppercase tracking-wider">Total Valuasi Aset Valas Akhir:</td>
                        <td class="p-2 text-right text-[#D4AF37]">Rp {{ number_format($valuation['end']) }}</td>
                   </tr>
               </tfoot>
            </table>
        </div>

        {{-- TANDA TANGAN --}}
        <div class="signature-section mt-8 pt-4 flex justify-end">
            <div class="text-center w-64">
                <p class="text-sm font-medium text-gray-800">Denpasar, {{ date('d F Y') }}</p>
                <p class="text-sm font-bold text-[#0A2647] mt-1">Mengetahui,</p>
                <p class="text-xs text-gray-500 mb-16">Direktur / Branch Manager</p>
                <div class="border-b border-gray-800 w-full mb-2"></div>
                <p class="text-xs text-gray-400 font-italic">( ...................................................... )</p>
            </div>
        </div>
    </div>
</div>

{{-- SCRIPT EXCEL EXPORT --}}
<script>
    function exportTableToExcel(containerId){
        var tableHTML = document.getElementById(containerId).outerHTML.replace(/ /g, '%20');
        var filename = 'Mutasi_Bulanan_{{ $filterMonth }}_{{ $filterYear }}.xls';
        var downloadLink = document.createElement("a");
        document.body.appendChild(downloadLink);
        
        if(navigator.msSaveOrOpenBlob){
            var blob = new Blob(['\ufeff', tableHTML], { type: 'application/vnd.ms-excel' });
            navigator.msSaveOrOpenBlob( blob, filename);
        }else{
            downloadLink.href = 'data:application/vnd.ms-excel,' + tableHTML;
            downloadLink.download = filename;
            downloadLink.click();
        }
    }
</script>
@endsection