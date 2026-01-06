@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto pb-20" x-data="{ 
    modalOpen: false, 
    isEdit: false, 
    form: { id: '', code: '', name: '', type: 'ASSET', normal_balance: 'DEBIT', is_locked: 0 } 
}">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-blue-900 flex items-center gap-2">
                <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                Daftar Akun (COA)
            </h1>
            <p class="text-gray-500 text-sm">Master data akun untuk keperluan Jurnal & Laporan Keuangan.</p>
        </div>
        
        <button @click="modalOpen = true; isEdit = false; form = { id:'', code:'', name:'', type:'ASSET', normal_balance:'DEBIT' }" 
                class="bg-blue-900 text-white px-5 py-2.5 rounded-lg font-bold hover:bg-blue-800 shadow-lg transition flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            TAMBAH AKUN
        </button>
    </div>

    {{-- ALERT SUKSES --}}
    @if(session('success'))
    <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm flex justify-between">
        <span>{{ session('success') }}</span>
        <button onclick="this.parentElement.remove()">x</button>
    </div>
    @endif

    {{-- LOOPING KATEGORI AKUN --}}
    @php
        $types = [
            'ASSET' => ['label' => 'HARTA (ASSETS)', 'color' => 'bg-blue-50 border-blue-200 text-blue-800'],
            'LIABILITY' => ['label' => 'KEWAJIBAN (LIABILITIES)', 'color' => 'bg-red-50 border-red-200 text-red-800'],
            'EQUITY' => ['label' => 'MODAL (EQUITY)', 'color' => 'bg-purple-50 border-purple-200 text-purple-800'],
            'REVENUE' => ['label' => 'PENDAPATAN (REVENUE)', 'color' => 'bg-green-50 border-green-200 text-green-800'],
            'EXPENSE' => ['label' => 'BEBAN (EXPENSES)', 'color' => 'bg-yellow-50 border-yellow-200 text-yellow-800'],
        ];
    @endphp

    <div class="space-y-8">
        @foreach($types as $typeKey => $style)
        <div class="bg-white rounded-xl shadow border border-gray-200 overflow-hidden">
            <div class="px-6 py-3 {{ $style['color'] }} border-b font-bold flex justify-between items-center">
                <span>{{ $style['label'] }}</span>
                <span class="text-xs bg-white px-2 py-1 rounded border opacity-75">Tipe: {{ $typeKey }}</span>
            </div>
            
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-500 font-bold text-xs uppercase">
                    <tr>
                        <th class="p-4 w-32">Kode Akun</th>
                        <th class="p-4">Nama Akun</th>
                        <th class="p-4 w-32 text-center">Saldo Normal</th>
                        <th class="p-4 w-24 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($accounts[$typeKey] ?? [] as $acc)
                    <tr class="hover:bg-gray-50 group transition">
                        <td class="p-4 font-mono font-bold text-gray-600">{{ $acc->code }}</td>
                        <td class="p-4 font-bold text-gray-800">
                            {{ $acc->name }}
                            @if($acc->is_locked)
                                <span class="ml-2 text-[10px] bg-gray-200 text-gray-600 px-1.5 py-0.5 rounded border border-gray-300" title="Akun Bawaan Sistem">LOCK</span>
                            @endif
                        </td>
                        <td class="p-4 text-center">
                            <span class="text-xs font-bold px-2 py-1 rounded {{ $acc->normal_balance == 'DEBIT' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                {{ $acc->normal_balance }}
                            </span>
                        </td>
                        <td class="p-4 text-center flex justify-center gap-2">
                            {{-- TOMBOL EDIT --}}
                            <button @click="modalOpen = true; isEdit = true; form = { id: '{{ $acc->id }}', code: '{{ $acc->code }}', name: '{{ $acc->name }}', type: '{{ $acc->type }}', normal_balance: '{{ $acc->normal_balance }}', is_locked: {{ $acc->is_locked }} }" 
                                    class="text-blue-600 hover:text-blue-800 bg-blue-50 p-1.5 rounded hover:bg-blue-100">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            </button>

                            {{-- TOMBOL HAPUS (Hanya jika tidak dikunci) --}}
                            @if(!$acc->is_locked)
                            <form action="{{ route('accounting.coa.destroy', $acc->id) }}" method="POST" onsubmit="return confirm('Hapus akun ini?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800 bg-red-50 p-1.5 rounded hover:bg-red-100">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="p-4 text-center text-gray-400 italic text-sm">Belum ada akun di kategori ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endforeach
    </div>

    {{-- MODAL FORM (ALPINE JS) --}}
    <div x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" style="display: none;">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md p-6 transform transition-all" @click.away="modalOpen = false">
            
            <h3 class="text-xl font-bold text-gray-800 mb-4" x-text="isEdit ? 'Edit Akun' : 'Tambah Akun Baru'"></h3>

            <form :action="isEdit ? '{{ url('admin/accounting/coa') }}/' + form.id : '{{ route('accounting.coa.store') }}'" method="POST">
                @csrf
                <input type="hidden" name="_method" :value="isEdit ? 'PUT' : 'POST'">

                <div class="space-y-4">
                    {{-- KODE AKUN --}}
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Kode Akun</label>
                        <input type="text" name="code" x-model="form.code" class="w-full border-gray-300 rounded p-2 text-sm font-mono font-bold uppercase focus:ring-blue-900" placeholder="Cth: 1-1001" :readonly="form.is_locked == 1">
                        <p x-show="form.is_locked == 1" class="text-[10px] text-red-500 mt-1">Kode terkunci karena akun sistem.</p>
                    </div>

                    {{-- NAMA AKUN --}}
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Nama Akun</label>
                        <input type="text" name="name" x-model="form.name" class="w-full border-gray-300 rounded p-2 text-sm font-bold uppercase focus:ring-blue-900" placeholder="Cth: KAS KECIL" required>
                    </div>

                    {{-- TIPE AKUN --}}
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Tipe Kategori</label>
                        <select name="type" x-model="form.type" class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900" :disabled="form.is_locked == 1">
                            @foreach($types as $key => $val)
                                <option value="{{ $key }}">{{ $val['label'] }}</option>
                            @endforeach
                        </select>
                        {{-- Hidden input jika disabled agar nilai tetap terkirim --}}
                        <input type="hidden" name="type" x-model="form.type" x-if="form.is_locked == 1">
                    </div>

                    {{-- SALDO NORMAL --}}
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Saldo Normal</label>
                        <select name="normal_balance" x-model="form.normal_balance" class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900" :disabled="form.is_locked == 1">
                            <option value="DEBIT">DEBIT (Bertambah di Debit)</option>
                            <option value="CREDIT">CREDIT (Bertambah di Kredit)</option>
                        </select>
                         <input type="hidden" name="normal_balance" x-model="form.normal_balance" x-if="form.is_locked == 1">
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 bg-gray-100 text-gray-700 rounded font-bold hover:bg-gray-200">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-900 text-white rounded font-bold hover:bg-blue-800">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection