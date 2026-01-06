@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto pb-20" x-data="journalHandler()">
    
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-blue-900 flex items-center gap-2">
            <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
            Buat Jurnal Umum
        </h1>
        <a href="{{ route('accounting.journals.index') }}" class="text-gray-600 hover:text-blue-900 font-bold text-sm">Kembali ke Riwayat</a>
    </div>

    @if($errors->any())
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded shadow">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('accounting.journals.store') }}" method="POST" class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
        @csrf
        
        {{-- INFO HEADER --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Tanggal Transaksi</label>
                <input type="date" name="date" value="{{ date('Y-m-d') }}" class="w-full border-gray-300 rounded p-2 focus:ring-blue-900" required>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Keterangan / Deskripsi</label>
                <input type="text" name="description" class="w-full border-gray-300 rounded p-2 focus:ring-blue-900 uppercase" placeholder="Contoh: SETORAN MODAL AWAL" required>
            </div>
        </div>

        {{-- TABEL INPUT DETAIL --}}
        <div class="border rounded-lg overflow-hidden mb-6">
            <table class="w-full text-sm text-left">
                <thead class="bg-blue-900 text-white font-bold uppercase text-xs">
                    <tr>
                        <th class="p-3 w-5/12">Nama Akun (COA)</th>
                        <th class="p-3 text-right">Debit (Rp)</th>
                        <th class="p-3 text-right">Kredit (Rp)</th>
                        <th class="p-3 w-10 text-center">#</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="(row, index) in rows" :key="index">
                        <tr class="hover:bg-gray-50">
                            <td class="p-2">
                                <select :name="'details['+index+'][account_id]'" x-model="row.account_id" class="w-full border border-gray-300 rounded p-2 font-bold text-gray-700 focus:border-blue-900" required>
                                    <option value="">-- Pilih Akun --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-2">
                                <input type="number" :name="'details['+index+'][debit]'" x-model="row.debit" @input="calculateTotals()" class="w-full border border-gray-300 rounded p-2 text-right font-mono focus:border-blue-900" placeholder="0">
                            </td>
                            <td class="p-2">
                                <input type="number" :name="'details['+index+'][credit]'" x-model="row.credit" @input="calculateTotals()" class="w-full border border-gray-300 rounded p-2 text-right font-mono focus:border-blue-900" placeholder="0">
                            </td>
                            <td class="p-2 text-center">
                                <button type="button" @click="removeRow(index)" class="text-red-500 hover:text-red-700 font-bold text-lg" title="Hapus Baris">
                                    &times;
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot class="bg-gray-100 font-bold">
                    <tr>
                        <td class="p-3 text-right text-gray-600">TOTAL:</td>
                        <td class="p-3 text-right font-mono" :class="totalDebit == totalCredit ? 'text-green-700' : 'text-red-600'">
                            <span x-text="formatRupiah(totalDebit)"></span>
                        </td>
                        <td class="p-3 text-right font-mono" :class="totalDebit == totalCredit ? 'text-green-700' : 'text-red-600'">
                            <span x-text="formatRupiah(totalCredit)"></span>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="flex justify-between items-center">
            <button type="button" @click="addRow()" class="bg-gray-200 text-gray-800 px-4 py-2 rounded font-bold hover:bg-gray-300 text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                TAMBAH BARIS
            </button>

            <div class="flex gap-3">
                 {{-- Indikator Balance --}}
                <div x-show="totalDebit > 0 && totalDebit == totalCredit" class="flex items-center text-green-600 font-bold text-sm bg-green-50 px-3 py-1 rounded border border-green-200">
                    <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    BALANCE
                </div>
                <div x-show="totalDebit != totalCredit" class="flex items-center text-red-600 font-bold text-sm bg-red-50 px-3 py-1 rounded border border-red-200">
                    <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    TIDAK BALANCE (Selisih: <span x-text="formatRupiah(Math.abs(totalDebit - totalCredit))"></span>)
                </div>

                <button type="submit" :disabled="totalDebit != totalCredit || totalDebit == 0" class="bg-blue-900 text-white px-6 py-2 rounded font-bold hover:bg-blue-800 disabled:opacity-50 disabled:cursor-not-allowed shadow-lg">
                    SIMPAN JURNAL
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    function journalHandler() {
        return {
            rows: [
                { account_id: '', debit: 0, credit: 0 },
                { account_id: '', debit: 0, credit: 0 }
            ],
            totalDebit: 0,
            totalCredit: 0,

            addRow() {
                this.rows.push({ account_id: '', debit: 0, credit: 0 });
            },
            removeRow(index) {
                if (this.rows.length > 2) {
                    this.rows.splice(index, 1);
                    this.calculateTotals();
                } else {
                    alert("Minimal harus ada 2 baris (Debit & Kredit)!");
                }
            },
            calculateTotals() {
                this.totalDebit = this.rows.reduce((sum, row) => sum + (parseFloat(row.debit) || 0), 0);
                this.totalCredit = this.rows.reduce((sum, row) => sum + (parseFloat(row.credit) || 0), 0);
            },
            formatRupiah(number) {
                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
            }
        }
    }
</script>
@endsection