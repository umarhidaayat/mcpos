@extends('layouts.app')

@section('content')
<div class="flex flex-col min-h-screen bg-gray-50 pb-20">

    {{-- STYLE KHUSUS PRINT --}}
    <style>
        @media print {
            @page { size: A4; margin: 20mm; }
            body { background: white !important; font-family: 'Times New Roman', serif; color: black !important; }
            aside, nav, .no-print, header, footer, button, .hidden-print { display: none !important; }
            .bg-white { box-shadow: none !important; border: none !important; }
            .text-blue-900, .text-red-600, .text-gray-500 { color: black !important; }
            .print-header { display: block !important; text-align: center; margin-bottom: 20px; border-bottom: 2px solid black; padding-bottom: 10px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid black !important; padding: 8px !important; }
            thead { background-color: #f0f0f0 !important; font-weight: bold; }
        }
        .print-header { display: none; }
    </style>

    {{-- HEADER HALAMAN --}}
    <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-6 pb-4 border-b border-gray-200 px-4 pt-4 md:px-0 md:pt-0 no-print">
        <h2 class="font-bold text-2xl text-blue-900 leading-tight flex items-center gap-2">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            Biaya Operasional
        </h2>
        <div class="flex gap-2">
            <button onclick="window.print()" class="bg-gray-800 text-white px-4 py-2.5 rounded-xl text-sm font-bold shadow hover:bg-black transition flex items-center gap-2">
                PRINT
            </button>
            <button onclick="document.getElementById('modalBiaya').classList.remove('hidden')" 
                    class="bg-blue-900 text-yellow-500 px-5 py-2.5 rounded-xl text-sm font-bold shadow-lg hover:bg-blue-800 transition transform hover:scale-105 flex items-center gap-2">
                + TAMBAH BIAYA
            </button>
        </div>
    </div>

    {{-- HEADER CETAK --}}
    <div class="print-header">
        <h1 class="text-xl font-bold uppercase">MC-POS SYSTEM</h1>
        <h2 class="text-lg">LAPORAN BIAYA OPERASIONAL</h2>
        <p class="text-sm">Periode: {{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }}</p>
    </div>

    {{-- FILTER & TOTAL --}}
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 mb-6 mx-4 md:mx-0 no-print">
        <form action="{{ route('keuangan.biaya') }}" method="GET" class="flex flex-wrap items-end gap-4">
            @if(Auth::user()->role == 'admin')
            <div class="w-full md:w-auto min-w-[200px]">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Filter Kantor</label>
                <select name="branch_id" class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-blue-900 font-bold uppercase cursor-pointer" onchange="this.form.submit()">
                    <option value="">-- SEMUA CABANG --</option>
                    @foreach(\App\Models\Branch::all() as $branch)
                        <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="w-1/3 md:w-auto">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Bulan</label>
                <select name="month" class="w-full border border-gray-300 rounded-lg p-2 text-sm font-bold cursor-pointer" onchange="this.form.submit()">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-1/4 md:w-auto">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Tahun</label>
                <select name="year" class="w-full border border-gray-300 rounded-lg p-2 text-sm font-bold cursor-pointer" onchange="this.form.submit()">
                    @foreach(range(date('Y')-2, date('Y')+2) as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            <div class="ml-auto bg-red-50 px-4 py-2 rounded-lg border border-red-100 text-right min-w-[200px]">
                <span class="text-[10px] text-red-500 font-bold block uppercase tracking-wider">TOTAL PENGELUARAN</span>
                <span class="text-xl font-mono font-bold text-red-700">Rp {{ number_format($total ?? 0) }}</span>
            </div>
        </form>
    </div>

    {{-- TABEL DATA --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden mx-4 md:mx-0">
        <table class="w-full text-sm text-left">
            <thead class="bg-blue-900 text-white font-bold uppercase text-xs">
                <tr>
                    <th class="p-4">Tanggal</th>
                    <th class="p-4">Nama Pengeluaran</th>
                    <th class="p-4">Kategori</th>
                    <th class="p-4">Keterangan</th>
                    @if(Auth::user()->role == 'admin')
                    <th class="p-4">Cabang</th>
                    @endif
                    <th class="p-4 text-right">Jumlah (IDR)</th>
                    <th class="p-4 text-center w-20 no-print">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($expenses as $cost)
                <tr class="hover:bg-blue-50 transition">
                    <td class="p-4 whitespace-nowrap text-gray-500 font-mono text-xs">
                        {{ \Carbon\Carbon::parse($cost->date)->format('d/m/Y') }}
                    </td>
                    <td class="p-4 font-bold text-gray-800">{{ $cost->name }}</td>
                    <td class="p-4">
                        <span class="bg-blue-100 text-blue-700 px-2 py-1 rounded text-[10px] font-bold uppercase border border-blue-200 no-print-bg">
                            {{ $cost->category }}
                        </span>
                        <span class="hidden print:inline font-bold">{{ $cost->category }}</span>
                    </td>
                    <td class="p-4 text-gray-500 italic text-xs">{{ $cost->description ?? '-' }}</td>
                    @if(Auth::user()->role == 'admin')
                    <td class="p-4 text-gray-500 text-xs font-bold">{{ $cost->branch->name ?? 'PUSAT' }}</td>
                    @endif
                    <td class="p-4 text-right font-mono font-bold text-red-600">
                        Rp {{ number_format($cost->amount) }}
                    </td>
                    <td class="p-4 text-center no-print">
                        <div class="flex items-center justify-center gap-2">
                            {{-- TOMBOL EDIT --}}
                            <button type="button" onclick="editBiaya(
                                '{{ $cost->id }}', 
                                '{{ $cost->date }}', 
                                '{{ addslashes($cost->name) }}', 
                                '{{ $cost->category }}', 
                                '{{ $cost->amount }}', 
                                '{{ addslashes($cost->description) }}'
                            )" class="text-yellow-500 hover:text-yellow-600 transition" title="Edit">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            </button>

                            {{-- TOMBOL HAPUS --}}
                            <form action="{{ route('biaya.destroy', $cost->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus biaya ini?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-red-600 transition" title="Hapus">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="p-8 text-center text-gray-400">Belum ada data pengeluaran.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot class="bg-gray-100 font-bold border-t-2 border-black">
                <tr>
                    <td colspan="{{ Auth::user()->role == 'admin' ? '5' : '4' }}" class="p-4 text-right uppercase">Total Periode Ini</td>
                    <td class="p-4 text-right font-mono text-red-700">Rp {{ number_format($total ?? 0) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- MODAL INPUT --}}
    <div id="modalBiaya" class="fixed inset-0 bg-black/50 z-[999] hidden flex items-center justify-center backdrop-blur-sm no-print">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
            <div class="bg-blue-900 p-4 flex justify-between items-center">
                <h3 class="font-bold text-white text-lg">Input Biaya Baru</h3>
                <button onclick="document.getElementById('modalBiaya').classList.add('hidden')" class="text-white">x</button>
            </div>
            <form action="{{ route('biaya.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                @if(Auth::user()->role == 'admin')
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1">Cabang</label>
                    <select name="branch_id" class="w-full border rounded p-2 text-sm">
                        <option value="">KANTOR PUSAT</option>
                        @foreach(\App\Models\Branch::all() as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1">Tanggal</label>
                    <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="w-full border rounded p-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1">Nama Pengeluaran</label>
                    <input type="text" name="name" required class="w-full border rounded p-2 text-sm uppercase">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1">Kategori</label>
                        <select name="category" required class="w-full border rounded p-2 text-sm">
                            {{-- Opsional: Gunakan optgroup sesuai standar akuntansi jika mau --}}
                            <option value="OPERASIONAL">OPERASIONAL</option>
                            <option value="GAJI">GAJI</option>
                            <option value="ATK">ATK</option>
                            <option value="SEWA">SEWA</option>
                            <option value="LAINNYA">LAINNYA</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1">Jumlah (Rp)</label>
                        <input type="number" name="amount" required class="w-full border rounded p-2 text-sm text-right">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1">Keterangan</label>
                    <textarea name="description" rows="2" class="w-full border rounded p-2 text-sm"></textarea>
                </div>
                <button type="submit" class="w-full bg-blue-900 text-white font-bold py-2 rounded">SIMPAN</button>
            </form>
        </div>
    </div>

</div>
{{-- MODAL EDIT --}}
<div id="modalEditBiaya" class="fixed inset-0 bg-black/50 z-[999] hidden flex items-center justify-center backdrop-blur-sm no-print">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="bg-yellow-500 p-4 flex justify-between items-center">
            <h3 class="font-bold text-white text-lg">Edit Biaya</h3>
            <button type="button" onclick="document.getElementById('modalEditBiaya').classList.add('hidden')" class="text-white font-bold text-xl">&times;</button>
        </div>
        
        <form id="formEditBiaya" action="" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT') 
            
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1">Tanggal</label>
                <input type="date" id="edit_date" name="date" required class="w-full border rounded p-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1">Nama Pengeluaran</label>
                <input type="text" id="edit_name" name="name" required class="w-full border rounded p-2 text-sm uppercase">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1">Kategori</label>
                    <select id="edit_category" name="category" required class="w-full border rounded p-2 text-sm">
                        <option value="OPERASIONAL">OPERASIONAL</option>
                        <option value="GAJI">GAJI</option>
                        <option value="ATK">ATK</option>
                        <option value="SEWA">SEWA</option>
                        <option value="LAINNYA">LAINNYA</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1">Jumlah (Rp)</label>
                    <input type="number" id="edit_amount" name="amount" required class="w-full border rounded p-2 text-sm text-right">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1">Keterangan</label>
                <textarea id="edit_description" name="description" rows="2" class="w-full border rounded p-2 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full bg-yellow-500 text-white font-bold py-2 rounded hover:bg-yellow-600 transition">UPDATE PERUBAHAN</button>
        </form>
    </div>
</div>

<script>
    function editBiaya(id, date, name, category, amount, description) {
        // 1. Buka Modal
        document.getElementById('modalEditBiaya').classList.remove('hidden');
        
        // 2. Set URL Action Form
        // Pastikan Route 'biaya.update' sudah ada di web.php
        let url = "{{ route('biaya.update', ':id') }}";
        url = url.replace(':id', id);
        document.getElementById('formEditBiaya').action = url;

        // 3. Isi Inputan
        document.getElementById('edit_date').value = date;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_category').value = category;
        document.getElementById('edit_amount').value = amount;
        document.getElementById('edit_description').value = description;
    }
</script>
@endsection