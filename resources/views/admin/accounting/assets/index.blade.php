@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto pb-20" x-data="{ modalOpen: false }">

    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-blue-900 flex items-center gap-2">
                <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                Aset Tetap & Inventaris
            </h1>
            <p class="text-gray-500 text-sm">Kelola aset perusahaan dan penyusutan otomatis.</p>
        </div>
        
        <button @click="modalOpen = true" class="bg-blue-900 text-white px-5 py-2.5 rounded-lg font-bold hover:bg-blue-800 shadow-lg transition flex items-center gap-2">
            + TAMBAH ASET
        </button>
    </div>

    @if(session('success'))
    <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm">
        {{ session('success') }}
    </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-600 font-bold text-xs uppercase">
                <tr>
                    <th class="p-4">Nama Aset</th>
                    <th class="p-4">Tgl Beli</th>
                    <th class="p-4 text-right">Harga Perolehan</th>
                    <th class="p-4 text-center">Umur (Bulan)</th>
                    <th class="p-4 text-right">Penyusutan/Bulan</th>
                    <th class="p-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($assets as $asset)
                <tr class="hover:bg-blue-50 transition">
                    <td class="p-4">
                        <div class="font-bold text-gray-800">{{ $asset->name }}</div>
                        <div class="text-xs text-gray-500">{{ $asset->serial_number ?? '-' }}</div>
                        <span class="text-[10px] bg-blue-100 text-blue-800 px-1 rounded">{{ $asset->branch->name ?? 'PUSAT' }}</span>
                    </td>
                    <td class="p-4 text-gray-600">{{ \Carbon\Carbon::parse($asset->purchase_date)->format('d M Y') }}</td>
                    <td class="p-4 text-right font-mono font-bold">Rp {{ number_format($asset->purchase_cost) }}</td>
                    <td class="p-4 text-center">{{ $asset->useful_life_months }}</td>
                    <td class="p-4 text-right font-mono text-red-600">
                        @php
                            $dep = ($asset->purchase_cost - $asset->residual_value) / $asset->useful_life_months;
                        @endphp
                        Rp {{ number_format($dep) }}
                    </td>
                    <td class="p-4 text-center">
                        <form action="{{ route('accounting.assets.destroy', $asset->id) }}" method="POST" onsubmit="return confirm('Hapus aset ini? History penyusutan juga akan terhapus.');">
                            @csrf @method('DELETE')
                            <button class="text-red-500 hover:text-red-700 font-bold text-xs">HAPUS</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="p-6 text-center text-gray-400">Belum ada data aset.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- MODAL TAMBAH ASET --}}
    <div x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" style="display: none;">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg p-6" @click.away="modalOpen = false">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Catat Aset Baru</h3>
            
            <form action="{{ route('accounting.assets.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Nama Aset</label>
                    <input type="text" name="name" class="w-full border-gray-300 rounded p-2 text-sm uppercase font-bold" placeholder="Cth: MOTOR HONDA BEAT" required>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Tanggal Beli</label>
                        <input type="date" name="purchase_date" class="w-full border-gray-300 rounded p-2 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Lokasi Aset</label>
                        <select name="branch_id" class="w-full border-gray-300 rounded p-2 text-sm">
                            <option value="">KANTOR PUSAT</option>
                            @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Harga Beli (Rp)</label>
                        <input type="number" name="purchase_cost" class="w-full border-gray-300 rounded p-2 text-sm font-mono text-right" placeholder="0" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Umur (Bulan)</label>
                        <input type="number" name="useful_life_months" class="w-full border-gray-300 rounded p-2 text-sm text-center" placeholder="Cth: 48" required>
                        <p class="text-[10px] text-gray-500 mt-1">4 Thn = 48 Bulan</p>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-blue-900 text-white font-bold py-3 rounded hover:bg-blue-800">SIMPAN & HITUNG PENYUSUTAN</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection