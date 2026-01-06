@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto p-6 md:p-8 pb-32">

    <style>
        @media print {
            aside, nav, .no-print, header, footer, .input-section { display: none !important; }
            body { background: white !important; font-family: 'Times New Roman'; color: black !important; }
            .print-header { display: block !important; text-align: center; border-bottom: 2px solid #000; margin-bottom: 20px; }
            .laporan-section { width: 100% !important; border: none !important; box-shadow: none !important; }
            .bg-gray-50, .bg-blue-50, .bg-white { background-color: transparent !important; }
            .text-blue-900, .text-green-600, .text-red-600 { color: black !important; }
            .grid { display: block !important; }
            .lg\:col-span-2 { width: 100% !important; }
        }
        .print-header { display: none; }
    </style>

    <div class="flex flex-wrap justify-between items-center mb-6 gap-4 no-print">
        <div>
            <h1 class="text-2xl font-bold text-blue-900">Perubahan Ekuitas</h1>
            <p class="text-gray-500 text-sm">Statement of Changes in Equity</p>
        </div>
        
        <form action="{{ route('keuangan.ekuitas') }}" method="GET" class="flex items-center gap-2">
            <select name="month" class="border rounded p-2 text-sm font-bold" onchange="this.form.submit()">
                @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                @endforeach
            </select>
            <select name="year" class="border rounded p-2 text-sm font-bold" onchange="this.form.submit()">
                @foreach(range(date('Y')-2, date('Y')+2) as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
            <button type="button" onclick="window.print()" class="bg-gray-800 text-white px-4 py-2 rounded text-sm font-bold hover:bg-black">
                Print
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        {{-- BAGIAN INPUT (KIRI) - Hilang saat print --}}
        <div class="lg:col-span-1 input-section space-y-6 no-print">
            <div class="bg-white p-6 rounded-xl shadow-md border-t-4 border-blue-600">
                <h3 class="font-bold text-gray-800 mb-4 border-b pb-2">Input Mutasi Modal</h3>
                <form action="{{ route('keuangan.ekuitas.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1">TANGGAL</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" class="w-full border p-2 rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1">JENIS TRANSAKSI</label>
                        <select name="type" class="w-full border p-2 rounded text-sm font-bold bg-gray-50">
                            <option value="PRIVE">PRIVE (Ambil Uang)</option>
                            <option value="SETOR_MODAL">SETOR MODAL (Tambah Uang)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1">KETERANGAN</label>
                        <input type="text" name="description" class="w-full border p-2 rounded text-sm uppercase" placeholder="Keperluan Pribadi...">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1">JUMLAH (RP)</label>
                        <input type="number" name="amount" class="w-full border p-2 rounded text-sm font-bold font-mono" placeholder="0">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 rounded hover:bg-blue-700">SIMPAN</button>
                </form>
            </div>

            <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                <div class="bg-gray-50 p-3 border-b text-xs font-bold text-gray-500">RIWAYAT BULAN INI</div>
                <table class="w-full text-xs text-left">
                    <tbody class="divide-y">
                        @forelse($mutations as $m)
                        <tr>
                            <td class="p-3">
                                <span class="font-bold {{ $m->type == 'PRIVE' ? 'text-red-600' : 'text-green-600' }}">{{ $m->type }}</span><br>
                                <span class="text-gray-500">{{ $m->date }}</span>
                            </td>
                            <td class="p-3 text-right font-mono">
                                Rp {{ number_format($m->amount) }}
                            </td>
                            <td class="p-3 text-center">
                                <form action="{{ route('keuangan.ekuitas.destroy', $m->id) }}" method="POST" onsubmit="return confirm('Hapus data ini?');">
                                    @csrf @method('DELETE')
                                    <button class="text-red-400 font-bold hover:text-red-600">x</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="p-4 text-center text-gray-400">Belum ada data mutasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- BAGIAN LAPORAN (KANAN) --}}
        <div class="lg:col-span-2 laporan-section bg-white p-8 rounded-xl shadow-lg border border-gray-200" id="printableArea">
            
            <div class="print-header">
                <h2 class="text-xl font-bold uppercase">MC-POS SYSTEM</h2>
                <div class="border-b-2 border-black my-4 w-full"></div>
                <h1 class="text-2xl font-bold mt-4">LAPORAN PERUBAHAN EKUITAS</h1>
                <p class="text-sm font-bold">Periode: {{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }}</p>
            </div>

            <div class="laporan-text text-gray-800 text-sm md:text-base font-serif">
                
                <div class="mb-6">
                    <div class="flex justify-between items-center py-2 border-b-2 border-gray-100">
                        <span class="font-bold text-gray-700">Modal Awal (1 {{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }})</span>
                        <span class="font-mono font-bold text-lg">Rp {{ number_format($modalAwal) }}</span>
                    </div>
                </div>

                <div class="mb-4 pl-4 border-l-4 border-green-100">
                    <h4 class="font-bold text-green-800 text-sm mb-2 uppercase">Penambahan</h4>
                    <div class="flex justify-between items-center py-1">
                        <span class="text-gray-600">Laba Bersih Tahun Berjalan</span>
                        <span class="font-mono text-gray-800">Rp {{ number_format($labaBersihBulanIni) }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1">
                        <span class="text-gray-600">Setoran Modal (Injeksi)</span>
                        <span class="font-mono text-gray-800">Rp {{ number_format($totalSetor) }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1 mt-2 border-t border-dotted border-gray-300">
                        <span class="font-bold text-gray-700 italic">Total Penambahan</span>
                        <span class="font-mono font-bold text-green-600">Rp {{ number_format($labaBersihBulanIni + $totalSetor) }}</span>
                    </div>
                </div>

                <div class="mb-6 pl-4 border-l-4 border-red-100">
                    <h4 class="font-bold text-red-800 text-sm mb-2 uppercase">Pengurangan</h4>
                    <div class="flex justify-between items-center py-1">
                        <span class="text-gray-600">Prive (Pengambilan Pribadi)</span>
                        <span class="font-mono text-gray-800">(Rp {{ number_format($totalPrive) }})</span>
                    </div>
                    <div class="flex justify-between items-center py-1 mt-2 border-t border-dotted border-gray-300">
                        <span class="font-bold text-gray-700 italic">Total Pengurangan</span>
                        <span class="font-mono font-bold text-red-600">(Rp {{ number_format($totalPrive) }})</span>
                    </div>
                </div>

                <div class="border-t-4 border-black pt-4 mt-8 bg-blue-50 p-4 rounded print:bg-white print:p-0">
                    <div class="flex justify-between items-end">
                        <div>
                            <h3 class="text-xl font-bold uppercase text-black">Modal Akhir</h3>
                            <p class="text-sm italic text-gray-500">Per {{ date('t F Y', mktime(0, 0, 0, $month, 1, $year)) }}</p>
                        </div>
                        <div class="text-right">
                            <span class="block text-3xl font-mono font-extrabold text-blue-900 print:text-black">
                                Rp {{ number_format($modalAkhir) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-16 flex justify-end text-center print:mt-24">
                    <div class="w-64">
                        <p class="mb-1">Denpasar, {{ date('t F Y', mktime(0, 0, 0, $month, 1, $year)) }}</p>
                        <p class="font-bold mb-20">Mengetahui,</p>
                        <p class="font-bold border-b border-black text-black">_______________________</p>
                        <p class="font-bold">Pemilik</p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection