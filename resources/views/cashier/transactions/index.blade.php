@extends('layouts.app')

@section('content')
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        blue: { 900: '#1e3a8a', 800: '#1e40af', 50: '#eff6ff' },
                        yellow: { 500: '#eab308', 400: '#facc15', 50: '#fefce8' }
                    }
                }
            }
        }
    </script>

    {{-- ================================================================= --}}
    {{-- SCRIPT DEFINISI FUNGSI --}}
    {{-- ================================================================= --}}
    <script>
        // 1. Script Modal Tutup Shift (BARU)
        function openEndShiftModal() {
            document.getElementById('endShiftModal').classList.remove('hidden');
        }

        function closeEndShiftModal() {
            document.getElementById('endShiftModal').classList.add('hidden');
        }

        // 2. Script Autocomplete Nasabah
        function customerAutocomplete() {
            return {
                search: '',
                open: false,
                customers: {!! json_encode($existingCustomers) !!}, 
                filteredList: [],
                
                formData: {
                    type: 'KTP',
                    identity: '',
                    address: '',
                    job: '',
                    country: 'INDONESIA'
                },

                filterCustomers() {
                    if (!this.search || this.search === '') {
                        this.open = false;
                        return;
                    }
                    
                    this.filteredList = this.customers.filter(customer => {
                        const searchLower = this.search.toLowerCase();
                        const name = customer.customer_name ? customer.customer_name.toLowerCase() : '';
                        const id = customer.customer_identity_no ? customer.customer_identity_no : '';
                        return name.includes(searchLower) || id.includes(this.search);
                    }).slice(0, 5); 

                    this.open = true;
                },

                selectCustomer(customer) {
                    this.search = customer.customer_name;
                    this.formData.type = customer.customer_id_type || 'KTP';
                    this.formData.identity = customer.customer_identity_no || '';
                    this.formData.address = customer.customer_address || '';
                    this.formData.job = customer.customer_job || '';
                    this.formData.country = customer.customer_country || 'INDONESIA';
                    this.open = false;
                }
            }
        }

        // 3. Script Tambah Baris (Row) Valas
        let rowCount = 1;

        function addRow() {
            const tbody = document.getElementById('tableBody');
            const newRow = document.createElement('tr');
            newRow.className = "bg-white border-t border-gray-100";
            
            newRow.innerHTML = `
                <td class="p-2">
                    <select name="items[${rowCount}][type]" class="w-full p-2 border border-gray-300 rounded focus:ring-blue-900 focus:border-blue-900 text-sm font-bold text-gray-700 outline-none">
                        <option value="buy">BELI</option>
                        <option value="sell">JUAL</option>
                    </select>
                </td>
                <td class="p-2">
                     <input list="currencyOptions" 
                           name="items[${rowCount}][currency_code]" 
                           class="w-full p-2 border border-gray-300 rounded font-bold text-blue-900 uppercase text-sm focus:border-blue-900 focus:ring-1 focus:ring-blue-900 outline-none" 
                           placeholder="Cari..." 
                           autocomplete="off" 
                           required>
                </td>
                <td class="p-2">
                    <input type="number" step="0.01" name="items[${rowCount}][amount_foreign]" placeholder="0" class="w-full p-2 border border-gray-300 rounded text-right font-mono text-sm font-bold focus:border-blue-900 focus:ring-1 focus:ring-blue-900 outline-none" oninput="calculateRow(this)" required>
                </td>
                <td class="p-2">
                    <input type="number" step="1" name="items[${rowCount}][rate]" placeholder="0" class="w-full p-2 border border-gray-300 rounded text-right font-mono text-sm focus:border-blue-900 focus:ring-1 focus:ring-blue-900 outline-none" oninput="calculateRow(this)" required>
                </td>
                <td class="p-2">
                    <input type="text" readonly class="w-full bg-gray-50 border border-gray-200 rounded text-right font-bold text-blue-900 total-display text-sm px-2 py-2 font-mono outline-none" value="0">
                </td>
                <td class="p-2 text-center">
                    <button type="button" onclick="removeRow(this)" class="bg-red-50 text-red-500 p-2 rounded hover:bg-red-500 hover:text-white transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </td>
            `;
            tbody.appendChild(newRow);
            rowCount++;
        }

        function removeRow(btn) {
            const row = btn.closest('tr');
            if (document.getElementById('tableBody').rows.length > 1) {
                row.remove();
                calculateGrandTotal();
            } else {
                alert("Minimal harus ada satu baris transaksi!");
            }
        }

        function calculateRow(input) {
            const row = input.closest('tr');
            let amount = parseFloat(row.querySelector('input[name*="[amount_foreign]"]').value) || 0;
            let rate = parseFloat(row.querySelector('input[name*="[rate]"]').value) || 0;
            let total = amount * rate;
            
            row.querySelector('.total-display').value = new Intl.NumberFormat('id-ID').format(total);
            calculateGrandTotal();
        }

        function calculateGrandTotal() {
            let grandTotal = 0;
            document.querySelectorAll('#tableBody tr').forEach(row => {
                let amount = parseFloat(row.querySelector('input[name*="[amount_foreign]"]').value) || 0;
                let rate = parseFloat(row.querySelector('input[name*="[rate]"]').value) || 0;
                grandTotal += (amount * rate);
            });
            document.getElementById('grandTotal').innerText = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(grandTotal);
        }
    </script>

    {{-- ================================================================= --}}
    {{-- BAGIAN 1: POPUP & NOTIFIKASI --}}
    {{-- ================================================================= --}}

    {{-- 1. MODAL KONFIRMASI TUTUP SHIFT (BARU) --}}
    <div id="endShiftModal" class="fixed inset-0 z-[999] bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 text-center transform transition-all scale-100 border-t-8 border-red-600">
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4 shadow-inner">
                <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Konfirmasi Tutup Shift</h2>
            <p class="text-sm text-gray-600 mb-6 px-4">
                Apakah Anda yakin ingin mengakhiri sesi ini? <br>
                <span class="font-bold text-red-600">Pastikan uang fisik sudah dihitung dan sesuai dengan laporan sistem.</span>
            </p>
            <div class="flex gap-3">
                <button type="button" onclick="closeEndShiftModal()" class="flex-1 py-3 rounded-xl border border-gray-300 text-gray-700 font-bold hover:bg-gray-50 transition">
                    BATAL
                </button>
                <button type="button" onclick="document.getElementById('endShiftForm').submit()" class="flex-1 py-3 rounded-xl bg-red-600 text-white font-bold hover:bg-red-700 shadow-lg hover:shadow-red-500/30 transition">
                    YA, TUTUP SHIFT
                </button>
            </div>
        </div>
    </div>

    {{-- 2. DTTOT BLOCK --}}
    @if(session('dttot_block'))
    <div class="fixed inset-0 z-[999] bg-red-900/90 backdrop-blur-sm flex items-center justify-center p-4 animate-pulse">
        <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full overflow-hidden border-4 border-red-600">
            <div class="bg-red-600 p-6 text-center">
                <h1 class="text-3xl font-black text-white uppercase tracking-widest">TRANSAKSI DITOLAK!</h1>
                <p class="text-red-100 font-bold mt-1">SISTEM KEAMANAN MENDETEKSI BAHAYA</p>
            </div>
            <div class="p-8 text-center">
                <p class="text-gray-600 text-lg mb-2">Nasabah Teridentifikasi:</p>
                <h2 class="text-3xl font-black text-red-700 uppercase mb-4">{{ session('dttot_block')['name'] }}</h2>
                <div class="bg-red-50 p-4 rounded text-sm text-red-800 mb-6">
                    Match Database: <strong>{{ session('dttot_block')['match'] }}</strong><br>
                    Sumber: {{ session('dttot_block')['source'] }}
                </div>
                <a href="{{ route('transaction.index') }}" class="block w-full bg-gray-800 hover:bg-gray-900 text-white font-bold py-3 rounded-xl text-center transition">
                    MENGERTI & BATALKAN
                </a>
            </div>
        </div>
    </div>
    @endif

{{-- 3. SUCCESS POPUP (POPUP UNTUK SEMUA KEBERHASILAN) --}}
    {{-- Kita tambahkan logika OR (||) agar menangkap 'success' (Login) ATAU 'transaction_success' (Transaksi) --}}
    @if(session('success') || session('transaction_success'))
    <div class="fixed inset-0 z-[50] bg-black/50 backdrop-blur-sm flex items-center justify-center p-4" id="successPopup">
        <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-6 text-center transform transition-all scale-100 hover:scale-[1.02]">
            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4 ring-4 ring-green-50">
                <svg class="w-10 h-10 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800 mb-2">BERHASIL!</h2>
            
            {{-- Tampilkan Pesan: Jika ada 'success' tampilkan, jika tidak tampilkan 'transaction_success' --}}
            <p class="text-gray-600 mb-6 px-2 font-medium">
                {{ session('success') ?? session('transaction_success') }}
            </p>
            
            <button onclick="document.getElementById('successPopup').remove()" class="w-full bg-green-600 text-white font-bold py-3 rounded-xl hover:bg-green-700 transition shadow-lg hover:shadow-xl focus:ring-4 focus:ring-green-200">
                OKE
            </button>
        </div>
    </div>
    @endif

    {{-- 4. ERROR MESSAGE --}}
    @if($errors->any())
    <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r shadow-sm">
        <div class="flex items-start">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" /></svg>
            </div>
            <div class="ml-3">
                <h3 class="text-sm leading-5 font-bold text-red-800">GAGAL MENYIMPAN:</h3>
                <ul class="list-disc pl-5 mt-1 text-sm text-red-700 font-medium">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif

    {{-- ================================================================= --}}
    {{-- BAGIAN 2: HEADER HALAMAN --}}
    {{-- ================================================================= --}}
    <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-6 pb-4 border-b border-gray-200">
        <h2 class="font-bold text-2xl text-blue-900 leading-tight flex items-center gap-2">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
            Input Transaksi
        </h2>

        <div class="flex flex-wrap items-center gap-3 justify-end">
            <div class="text-right border-r pr-3 border-gray-300 hidden md:block">
                <span class="block text-[10px] text-gray-500 font-bold uppercase tracking-wider">Petugas Login</span>
                <span class="block text-sm font-bold text-blue-900">{{ Auth::user()->name }}</span>
            </div>
            <div class="text-center px-3 py-1 bg-blue-100 border border-blue-200 rounded">
                <span class="block text-[10px] text-blue-600 font-bold uppercase">Cabang & Shift</span>
                <span class="block text-xs font-bold text-blue-900 uppercase">
                    {{ session('cashier_session.branch_name') ?? 'CABANG' }}
                </span>
            </div>
            <div>
                <input type="date" value="{{ date('Y-m-d') }}" class="border border-gray-300 rounded p-1.5 text-sm font-bold text-gray-700 focus:ring-blue-900 focus:border-blue-900 bg-white shadow-sm cursor-pointer hover:bg-gray-50">
            </div>
            
            {{-- TOMBOL END SHIFT (MODIFIED) --}}
            <form action="{{ route('transaction.endShift') }}" method="POST" id="endShiftForm">
                @csrf
                <button type="button" onclick="openEndShiftModal()" class="bg-red-600 text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-red-700 transition shadow-md border border-red-800 flex items-center gap-2" title="Akhiri tugas shift ini">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    TUTUP SHIFT
                </button>
            </form>
        </div>
    </div>

    {{-- ================================================================= --}}
    {{-- BAGIAN 3: FORMULIR UTAMA (TIDAK BERUBAH) --}}
    {{-- ================================================================= --}}
    <form action="{{ route('transaction.store') }}" method="POST" id="transactionForm">
        @csrf
        
        {{-- CARD 1: DATA NASABAH --}}
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 mb-6 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1 h-full bg-yellow-500"></div>
            <h3 class="font-bold text-gray-800 mb-4 border-b pb-2 flex items-center gap-2 text-lg">
                <svg class="w-5 h-5 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                1. Data Nasabah
            </h3>

            {{-- ALPINE JS MULAI BEKERJA DI SINI SETELAH SCRIPT TERBACA --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4" x-data="customerAutocomplete()">
                
                {{-- 1. NO. NOTA (KIRI) --}}
                <div class="md:col-span-1">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">No. Nota (Manual)</label>
                    <input type="text" name="no_nota" value="{{ old('no_nota') }}" class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900 focus:border-blue-900 font-mono" placeholder="Auto jika kosong">
                </div>
                
                {{-- 2. NAMA NASABAH (KANAN) --}}
                <div class="md:col-span-1 relative">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nama Lengkap</label>
                    
                    <input type="text" 
                           name="customer_name" 
                           x-model="search"
                           @input="filterCustomers()"
                           @click.away="open = false"
                           @keydown.escape="open = false"
                           autocomplete="off"
                           class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900 focus:border-blue-900 uppercase font-bold" 
                           placeholder="Ketik Nama..." 
                           required>
            
                    <div x-show="open && filteredList.length > 0" 
                         class="absolute z-50 bg-white w-full border border-gray-200 rounded-lg shadow-xl mt-1 max-h-60 overflow-y-auto"
                         style="display: none;">
                        <ul>
                            <template x-for="cust in filteredList" :key="cust.customer_identity_no">
                                <li @click="selectCustomer(cust)" 
                                    class="p-2 hover:bg-blue-50 cursor-pointer border-b border-gray-100 last:border-0 transition">
                                    <div class="font-bold text-blue-900 text-sm" x-text="cust.customer_name"></div>
                                    <div class="text-xs text-gray-500 flex items-center gap-1">
                                        <span class="bg-gray-200 px-1 rounded text-[10px]" x-text="cust.customer_id_type"></span>
                                        <span x-text="cust.customer_identity_no"></span>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>

                {{-- FORM LAINNYA --}}
                <div class="md:col-span-2 grid grid-cols-3 gap-2">
                    <div class="col-span-1">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Tipe ID</label>
                        <select name="customer_id_type" x-model="formData.type" class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900 focus:border-blue-900">
                            <option value="KTP">KTP</option>
                            <option value="PASPOR">PASPOR</option>
                            <option value="SIM">SIM</option>
                            <option value="KITAS">KITAS</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">No. Identitas</label>
                        <input type="text" name="customer_identity_no" x-model="formData.identity" class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900 focus:border-blue-900 font-mono" placeholder="NIK / No Paspor">
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Alamat Lengkap</label>
                    <input type="text" name="customer_address" x-model="formData.address" class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900 focus:border-blue-900" placeholder="Jalan, Kota, Provinsi">
                </div>
                <div class="md:col-span-1">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Pekerjaan</label>
                    <input type="text" name="customer_job" x-model="formData.job" class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900 focus:border-blue-900">
                </div>
                <div class="md:col-span-1">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Negara Asal</label>
                    <input type="text" name="customer_country" x-model="formData.country" class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900 focus:border-blue-900 uppercase">
                </div>

                <div class="md:col-span-4 bg-yellow-50 border border-yellow-200 rounded-lg p-3 mt-2">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="bg-yellow-200 text-yellow-800 text-[10px] font-bold px-2 py-0.5 rounded uppercase">Info APU-PPT</span>
                        <span class="text-xs text-yellow-700 italic">*Wajib diisi untuk kepatuhan regulasi.</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Sumber Dana</label>
                            <select name="source_of_funds" class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900 focus:border-blue-900 bg-white" required>
                                <option value="">-- Pilih Sumber Dana --</option>
                                <option value="GAJI" {{ old('source_of_funds') == 'GAJI' ? 'selected' : '' }}>Gaji / Upah</option>
                                <option value="HASIL USAHA" {{ old('source_of_funds') == 'HASIL USAHA' ? 'selected' : '' }}>Hasil Usaha</option>
                                <option value="WARISAN" {{ old('source_of_funds') == 'WARISAN' ? 'selected' : '' }}>Warisan</option>
                                <option value="TABUNGAN" {{ old('source_of_funds') == 'TABUNGAN' ? 'selected' : '' }}>Tabungan</option>
                                <option value="JUAL ASET" {{ old('source_of_funds') == 'JUAL ASET' ? 'selected' : '' }}>Penjualan Aset</option>
                                <option value="LAINNYA" {{ old('source_of_funds') == 'LAINNYA' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Tujuan Transaksi</label>
                            <select name="transaction_purpose" class="w-full border-gray-300 rounded p-2 text-sm focus:ring-blue-900 focus:border-blue-900 bg-white" required>
                                <option value="">-- Pilih Tujuan --</option>
                                <option value="LIVING COST" {{ old('transaction_purpose') == 'LIVING COST' ? 'selected' : '' }}>Biaya Hidup</option>
                                <option value="BISNIS" {{ old('transaction_purpose') == 'BISNIS' ? 'selected' : '' }}>Bisnis</option>
                                <option value="WISATA" {{ old('transaction_purpose') == 'WISATA' ? 'selected' : '' }}>Wisata / Travel</option>
                                <option value="PENDIDIKAN" {{ old('transaction_purpose') == 'PENDIDIKAN' ? 'selected' : '' }}>Pendidikan</option>
                                <option value="INVESTASI" {{ old('transaction_purpose') == 'INVESTASI' ? 'selected' : '' }}>Investasi</option>
                                <option value="LAINNYA" {{ old('transaction_purpose') == 'LAINNYA' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- CARD 2: RINCIAN VALAS --}}
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1 h-full bg-blue-900"></div>
            <div class="flex justify-between items-center mb-4 border-b pb-2">
                <h3 class="font-bold text-gray-800 flex items-center gap-2 text-lg">
                    <svg class="w-5 h-5 text-blue-900" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    2. Rincian Valas
                </h3>
                <button type="button" onclick="addRow()" class="bg-blue-900 text-white px-4 py-2 rounded text-sm font-bold hover:bg-blue-800 transition shadow flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    TAMBAH BARIS
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-100 text-gray-700 font-bold uppercase text-xs">
                        <tr>
                            <th class="p-3 rounded-tl-lg">Tipe</th>
                            <th class="p-3">Mata Uang</th>
                            <th class="p-3 text-right">Jml Asing</th>
                            <th class="p-3 text-right">Kurs (IDR)</th>
                            <th class="p-3 text-right">Total (IDR)</th>
                            <th class="p-3 text-center w-16 rounded-tr-lg">Hapus</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody" class="divide-y divide-gray-100">
                        <tr class="bg-white">
                            <td class="p-2">
                                <select name="items[0][type]" class="w-full p-2 border border-gray-300 rounded focus:ring-blue-900 focus:border-blue-900 text-sm font-bold text-gray-700 outline-none">
                                    <option value="buy">BELI</option>
                                    <option value="sell">JUAL</option>
                                </select>
                            </td>
                            <td class="p-2">
                                <input list="currencyOptions" 
                                    name="items[0][currency_code]" 
                                    class="w-full p-2 border border-gray-300 rounded font-bold text-blue-900 uppercase text-sm focus:border-blue-900 focus:ring-1 focus:ring-blue-900 outline-none" 
                                    placeholder="Cari..." 
                                    autocomplete="off" 
                                    required>
                            </td>
                            <td class="p-2">
                                <input type="number" 
                                    step="0.01" 
                                    name="items[0][amount_foreign]" 
                                    placeholder="0" 
                                    class="w-full p-2 border border-gray-300 rounded text-right font-mono text-sm font-bold focus:border-blue-900 focus:ring-1 focus:ring-blue-900 outline-none" 
                                    oninput="calculateRow(this)" 
                                    required>
                            </td>
                            <td class="p-2">
                                <input type="number" 
                                    step="1" 
                                    name="items[0][rate]" 
                                    placeholder="0" 
                                    class="w-full p-2 border border-gray-300 rounded text-right font-mono text-sm focus:border-blue-900 focus:ring-1 focus:ring-blue-900 outline-none" 
                                    oninput="calculateRow(this)" 
                                    required>
                            </td>
                            <td class="p-2">
                                <input type="text" readonly class="w-full bg-gray-50 border border-gray-200 rounded text-right font-bold text-blue-900 total-display text-sm px-2 py-2 font-mono outline-none" value="0">
                            </td>
                            <td class="p-2 text-center">
                                <button type="button" onclick="removeRow(this)" class="bg-red-50 text-red-500 p-2 rounded hover:bg-red-500 hover:text-white transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-blue-50">
                        <tr>
                            <td colspan="4" class="p-4 text-right font-bold text-gray-600 uppercase text-sm">Grand Total (IDR)</td>
                            <td class="p-4 text-right">
                                <span id="grandTotal" class="text-2xl font-bold text-blue-900 font-mono">Rp 0</span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="mt-6">
            <button type="submit" class="w-full bg-blue-900 text-white font-bold py-4 rounded-xl shadow-lg hover:bg-blue-800 transition transform active:scale-[0.99] text-lg flex justify-center items-center gap-2">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                SIMPAN TRANSAKSI
            </button>
        </div>

    </form>
    
    <datalist id="currencyOptions">
        @foreach($currencies as $curr)
            <option value="{{ $curr->code }}">{{ $curr->name }}</option>
        @endforeach
    </datalist>

@endsection