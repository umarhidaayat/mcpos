@extends('layouts.app')

@section('content')
<div class="max-w-[95%] mx-auto pb-20"> 
    
    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-primary flex items-center gap-2">
                <svg class="w-8 h-8 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                Analisis KYC (APU PPT)
            </h1>
            <p class="text-sm text-gray-500">Akumulasi transaksi per nasabah bulan ini untuk pemantauan risiko.</p>
        </div>
        
        <form action="{{ route('nasabah.kyc') }}" method="GET" class="flex items-center gap-2 bg-white p-2 rounded-lg shadow-sm border">
            <select name="month" class="border-none text-sm font-bold focus:ring-0 cursor-pointer bg-transparent" onchange="this.form.submit()">
                @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                @endforeach
            </select>
            <select name="year" class="border-none text-sm font-bold focus:ring-0 cursor-pointer bg-transparent border-l" onchange="this.form.submit()">
                @foreach(range(date('Y')-2, date('Y')+2) as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- SUMMARY CARD --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded shadow-sm">
            <h3 class="text-green-800 font-bold text-xs uppercase tracking-wider">Risiko Rendah</h3>
            <p class="text-2xl font-bold text-green-700 mt-1">{{ $kycData->where('risk_level', 'LOW')->count() }} <span class="text-xs font-normal text-gray-500">Nasabah</span></p>
        </div>
        <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded shadow-sm">
            <h3 class="text-yellow-800 font-bold text-xs uppercase tracking-wider">Risiko Menengah</h3>
            <p class="text-2xl font-bold text-yellow-700 mt-1">{{ $kycData->where('risk_level', 'MEDIUM')->count() }} <span class="text-xs font-normal text-gray-500">Nasabah</span></p>
        </div>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded shadow-sm">
            <h3 class="text-red-800 font-bold text-xs uppercase tracking-wider">Risiko Tinggi</h3>
            <p class="text-2xl font-bold text-red-700 mt-1">{{ $kycData->where('risk_level', 'HIGH')->count() }} <span class="text-xs font-normal text-gray-500">Nasabah</span></p>
        </div>
    </div>

    {{-- TABEL DATA NASABAH --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead class="bg-primary text-white text-xs uppercase font-bold tracking-wider">
                    <tr>
                        <th class="p-4 border-r border-white/10">Nama Nasabah</th>
                        <th class="p-4 border-r border-white/10">No. ID / Paspor</th>
                        <th class="p-4 border-r border-white/10">Warga Negara</th>
                        <th class="p-4 border-r border-white/10">Alamat</th>
                        <th class="p-4 border-r border-white/10">Pekerjaan</th>
                        <th class="p-4 border-r border-white/10 text-center">Freq (x)</th>
                        <th class="p-4 border-r border-white/10 text-right">Total Volume (IDR)</th>
                        <th class="p-4 text-center">Status Risiko</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs text-gray-700">
                    @forelse($kycData as $row)
                    <tr class="hover:bg-blue-50 transition {{ $row->risk_level == 'HIGH' ? 'bg-red-50' : '' }}">
                        
                        {{-- 1. Nama --}}
                        <td class="p-4 font-bold uppercase text-blue-900">
                            {{ $row->customer_name }}
                        </td>

                        {{-- 2. No ID --}}
                        <td class="p-4 font-mono text-gray-500">
                            {{ $row->customer_identity_no }}
                        </td>

                        {{-- 3. Warga Negara --}}
                        <td class="p-4 text-center">
                            {{ $row->customer_country ?? '-' }}
                        </td>

                        {{-- 4. Alamat --}}
                        <td class="p-4 max-w-[200px] truncate" title="{{ $row->customer_address }}">
                            {{ $row->customer_address ?? '-' }}
                        </td>

                        {{-- 5. Pekerjaan --}}
                        <td class="p-4">
                            {{ $row->customer_job ?? '-' }}
                        </td>

                        {{-- 6. Frekuensi (Akumulasi) --}}
                        <td class="p-4 text-center font-bold">
                            {{ $row->freq }}x
                        </td>

                        {{-- 7. Volume (Akumulasi) --}}
                        <td class="p-4 text-right font-mono font-bold text-base">
                            Rp {{ number_format($row->total_volume) }}
                        </td>

                        {{-- 8. Status Risiko --}}
                        <td class="p-4 text-center">
                            @if($row->risk_level == 'HIGH')
                                <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full font-bold border border-red-200 block mb-1">
                                    HIGH RISK
                                </span>
                                <span class="text-[10px] text-red-600 font-bold">{{ $row->action }}</span>
                            @elseif($row->risk_level == 'MEDIUM')
                                <span class="bg-yellow-100 text-yellow-700 px-3 py-1 rounded-full font-bold border border-yellow-200 block mb-1">
                                    MEDIUM
                                </span>
                                <span class="text-[10px] text-yellow-600">{{ $row->action }}</span>
                            @else
                                <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full font-bold border border-green-200 block">
                                    LOW RISK
                                </span>
                            @endif
                        </td>

                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="p-10 text-center text-gray-400 italic">
                            Belum ada data transaksi bulan ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection