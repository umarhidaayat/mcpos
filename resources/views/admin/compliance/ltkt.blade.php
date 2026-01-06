@extends('layouts.app')

@section('content')
<div class="flex flex-col min-h-screen bg-gray-50 pb-20">

    {{-- HEADER HALAMAN & FILTER --}}
    <div class="bg-white p-4 shadow-sm border-b flex flex-col md:flex-row justify-between items-center gap-4 mb-6 sticky top-0 z-10">
        <div class="flex items-center gap-3">
            <div class="bg-orange-100 p-2.5 rounded-xl text-orange-600 shadow-sm">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <h2 class="font-bold text-gray-800 text-xl tracking-tight">Laporan LTKT</h2>
                <p class="text-xs text-gray-500 font-medium">Transaksi Tunai > Rp 100.000.000 (Wajib Lapor PPATK)</p>
            </div>
        </div>

        <div class="flex gap-2">
            {{-- Form Filter Bulan/Tahun --}}
            <form action="{{ route('compliance.ltkt.index') }}" method="GET" class="flex items-center gap-2 bg-white p-1 rounded-lg border border-gray-200 shadow-sm">
                <select name="month" class="bg-transparent text-sm font-bold text-gray-700 focus:ring-0 border-none cursor-pointer py-1" onchange="this.form.submit()">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                    @endforeach
                </select>
                <div class="h-4 w-px bg-gray-300"></div>
                <select name="year" class="bg-transparent text-sm font-bold text-gray-700 focus:ring-0 border-none cursor-pointer py-1" onchange="this.form.submit()">
                    @foreach(range(date('Y')-2, date('Y')+2) as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
            
            <button onclick="window.print()" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-black transition flex items-center gap-2 shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Cetak Laporan
            </button>
        </div>
    </div>

    {{-- ALERT INFO --}}
    @if(count($singleTrx) > 0 || count($dailyAccumulation) > 0)
    <div class="mx-4 mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r shadow-sm flex items-start gap-3">
        <svg class="w-6 h-6 text-red-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        <div>
            <h3 class="font-bold text-red-800">Perhatian: Ditemukan Transaksi Wajib Lapor!</h3>
            <p class="text-sm text-red-700 mt-1">Terdapat <b>{{ count($singleTrx) + count($dailyAccumulation) }}</b> nasabah/transaksi yang melebihi ambang batas Rp 100.000.000 pada periode ini. Segera lakukan pelaporan ke aplikasi GRIPS PPATK.</p>
        </div>
    </div>
    @else
    <div class="mx-4 mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded-r shadow-sm flex items-center gap-3">
        <svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <div>
            <h3 class="font-bold text-green-800">Aman: Tidak Ada Transaksi LTKT</h3>
            <p class="text-sm text-green-700">Tidak ditemukan transaksi tunai di atas Rp 100 Juta pada periode ini.</p>
        </div>
    </div>
    @endif

    {{-- TABEL UTAMA (GABUNGAN SINGLE & AKUMULASI) --}}
    <div class="mx-4 bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h3 class="font-bold text-gray-800 uppercase text-sm tracking-wider">Daftar Transaksi LTKT</h3>
            <span class="text-xs bg-gray-200 text-gray-600 px-2 py-1 rounded font-bold">Periode: {{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }}</span>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-primary text-white text-xs uppercase font-bold tracking-wider">
                    <tr>
                        <th class="p-4 border-r border-white/10 w-32">Tanggal</th>
                        <th class="p-4 border-r border-white/10">Identitas Nasabah</th>
                        <th class="p-4 border-r border-white/10">Profil & Sumber Dana</th>
                        <th class="p-4 border-r border-white/10 text-center">Jenis Pemicu</th>
                        <th class="p-4 text-right">Total Transaksi (IDR)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    
                    {{-- 1. LOOPING TRANSAKSI TUNGGAL > 100JT --}}
                    @foreach($singleTrx as $trx)
                    <tr class="hover:bg-orange-50 transition group">
                        <td class="p-4 align-top">
                            <span class="font-bold text-gray-700">{{ $trx->created_at->format('d/m/Y') }}</span><br>
                            <span class="text-xs text-gray-400 font-mono">{{ $trx->transaction_code }}</span>
                        </td>
                        <td class="p-4 align-top">
                            <div class="font-bold text-gray-800 uppercase">{{ $trx->customer_name }}</div>
                            <div class="text-xs text-gray-500 font-mono mt-1">ID: {{ $trx->customer_identity_no }}</div>
                            <div class="text-xs text-gray-500 mt-0.5">{{ $trx->customer_address ?? 'Alamat tidak lengkap' }}</div>
                        </td>
                        <td class="p-4 align-top">
                            <div class="text-xs text-gray-600">
                                <span class="font-bold text-gray-500 uppercase text-[10px]">Pekerjaan:</span> {{ $trx->customer_job ?? '-' }}<br>
                                <span class="font-bold text-gray-500 uppercase text-[10px]">Sumber Dana:</span> {{ $trx->source_of_funds ?? '-' }}<br>
                                <span class="font-bold text-gray-500 uppercase text-[10px]">Tujuan:</span> {{ $trx->transaction_purpose ?? '-' }}
                            </div>
                        </td>
                        <td class="p-4 align-top text-center">
                            <span class="bg-orange-100 text-orange-700 px-3 py-1 rounded-full text-xs font-bold border border-orange-200 inline-block mb-1">
                                SINGLE > 100JT
                            </span>
                            <div class="text-[10px] text-gray-400">Sekali Transaksi</div>
                        </td>
                        <td class="p-4 align-top text-right">
                            <div class="font-bold text-lg text-orange-600 font-mono">Rp {{ number_format($trx->total_idr) }}</div>
                            <div class="text-xs text-gray-400 font-mono mt-1">
                                ({{ number_format($trx->amount_foreign) }} {{ $trx->currency }})
                            </div>
                        </td>
                    </tr>
                    @endforeach

                    {{-- 2. LOOPING AKUMULASI HARIAN > 100JT (STRUCTURING) --}}
                    @foreach($dailyAccumulation as $row)
                    <tr class="hover:bg-purple-50 transition group border-l-4 border-purple-500">
                        <td class="p-4 align-top">
                            <span class="font-bold text-gray-700">{{ \Carbon\Carbon::parse($row->trx_date)->format('d/m/Y') }}</span>
                        </td>
                        <td class="p-4 align-top">
                            <div class="font-bold text-purple-900 uppercase">{{ $row->customer_name }}</div>
                            <div class="text-xs text-gray-500 font-mono mt-1">ID: {{ $row->customer_identity_no }}</div>
                            <div class="text-xs text-gray-500 italic mt-1">Akumulasi Harian</div>
                        </td>
                        <td class="p-4 align-top">
                            <div class="text-xs text-gray-600 italic">
                                Data terakumulasi dari beberapa transaksi dalam satu hari yang sama.
                            </div>
                        </td>
                        <td class="p-4 align-top text-center">
                            <span class="bg-purple-100 text-purple-700 px-3 py-1 rounded-full text-xs font-bold border border-purple-200 inline-block mb-1">
                                AKUMULASI ({{ $row->freq }}x)
                            </span>
                            <div class="text-[10px] text-gray-400">Indikasi Structuring</div>
                        </td>
                        <td class="p-4 align-top text-right">
                            <div class="font-bold text-lg text-purple-700 font-mono">Rp {{ number_format($row->total_daily) }}</div>
                        </td>
                    </tr>
                    @endforeach

                    {{-- JIKA KOSONG --}}
                    @if(count($singleTrx) == 0 && count($dailyAccumulation) == 0)
                    <tr>
                        <td colspan="5" class="p-12 text-center">
                            <div class="flex flex-col items-center justify-center opacity-50">
                                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <p class="text-lg font-bold text-gray-600">Tidak Ada Laporan LTKT</p>
                                <p class="text-sm text-gray-500">Semua transaksi bulan ini berada di bawah ambang batas pelaporan.</p>
                            </div>
                        </td>
                    </tr>
                    @endif

                </tbody>
            </table>
        </div>
    </div>

    {{-- KETERANGAN / FOOTER INFO --}}
    <div class="mx-4 mt-6 text-xs text-gray-500 bg-white p-4 rounded-lg border border-gray-200 shadow-sm">
        <h4 class="font-bold text-gray-700 mb-2 uppercase tracking-wide">Catatan Pelaporan PPATK:</h4>
        <ul class="list-disc pl-5 space-y-1">
            <li>Laporan LTKT wajib disampaikan paling lambat 14 hari kerja setelah tanggal transaksi.</li>
            <li>Transaksi yang dipecah-pecah (Structuring) dalam satu hari yang totalnya > 100 Juta tetap wajib lapor.</li>
            <li>Pastikan data identitas nasabah (KTP/Paspor) sudah lengkap sebelum pelaporan.</li>
        </ul>
    </div>

</div>
@endsection