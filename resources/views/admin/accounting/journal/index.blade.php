@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto pb-20">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-blue-900 flex items-center gap-2">
                <svg class="w-8 h-8 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                Buku Besar & Jurnal Umum
            </h1>
            <p class="text-sm text-gray-500">History pencatatan akuntansi (Otomatis & Manual)</p>
        </div>
        <a href="{{ route('accounting.journals.create') }}" class="bg-blue-900 text-white px-5 py-2.5 rounded-lg font-bold hover:bg-blue-800 shadow-lg flex items-center gap-2">
            + BUAT JURNAL MANUAL
        </a>
    </div>

    @if(session('success'))
    <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm">
        {{ session('success') }}
    </div>
    @endif

    <div class="bg-white rounded-xl shadow border border-gray-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-100 text-gray-600 font-bold uppercase text-xs">
                <tr>
                    <th class="p-4">Tanggal / No. Bukti</th>
                    <th class="p-4">Keterangan</th>
                    <th class="p-4">Akun (COA)</th>
                    <th class="p-4 text-right">Debit</th>
                    <th class="p-4 text-right">Kredit</th>
                    <th class="p-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($entries as $entry)
                    {{-- Baris Header Jurnal --}}
                    <tr class="bg-blue-50/30">
                        <td class="p-4 font-bold text-blue-900 align-top border-t">
                            {{ \Carbon\Carbon::parse($entry->date)->format('d M Y') }}
                            <div class="text-xs text-gray-500 font-mono mt-1">{{ $entry->reference_no }}</div>
                        </td>
                        <td class="p-4 font-bold text-gray-700 align-top border-t" colspan="4">
                            {{ $entry->description }}
                        </td>
                        <td class="p-4 text-center border-t align-top">
                            <form action="{{ route('accounting.journals.destroy', $entry->id) }}" method="POST" onsubmit="return confirm('Yakin hapus jurnal ini? Saldo laporan akan berubah.');">
                                @csrf @method('DELETE')
                                <button class="text-red-400 hover:text-red-600 font-bold text-xs">HAPUS</button>
                            </form>
                        </td>
                    </tr>
                    
                    {{-- Baris Detail Item (Debit/Kredit) --}}
                    @foreach($entry->items as $item)
                    <tr class="hover:bg-gray-50">
                        <td></td>
                        <td></td>
                        <td class="px-4 py-1 text-gray-600">
                            {{ $item->chartOfAccount->code }} - {{ $item->chartOfAccount->name }}
                        </td>
                        <td class="px-4 py-1 text-right font-mono {{ $item->debit > 0 ? 'text-black' : 'text-gray-300' }}">
                            {{ $item->debit > 0 ? number_format($item->debit) : '-' }}
                        </td>
                        <td class="px-4 py-1 text-right font-mono {{ $item->credit > 0 ? 'text-black' : 'text-gray-300' }}">
                            {{ $item->credit > 0 ? number_format($item->credit) : '-' }}
                        </td>
                        <td></td>
                    </tr>
                    @endforeach
                @empty
                    <tr><td colspan="6" class="p-8 text-center text-gray-400">Belum ada data jurnal.</td></tr>
                @endforelse
            </tbody>
        </table>
        
        <div class="p-4">
            {{ $entries->links() }}
        </div>
    </div>
</div>
@endsection