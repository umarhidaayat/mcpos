<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\InitialCapital; // Model Utama Modal & Stok
use App\Models\Branch;
use App\Models\Currency;
use Illuminate\Support\Facades\Auth;

class CapitalController extends Controller
{
    public function index(Request $request)
    {
        $branches = Branch::all();
        
        // Urutan Mata Uang Custom
        $customOrder = ['USD', 'AUD', 'EUR', 'GBP', 'CHF', 'JPY', 'SGD', 'CAD', 'MYR', 'NZD', 'HKD', 'CNY', 'BND', 'SAR', 'AED', 'THB', 'PHP', 'SEK', 'NOK', 'DKK', 'KRW', 'TWD'];
        $allCurrencies = Currency::where('is_active', 1)->get();
        $currencies = $allCurrencies->sortBy(function($model) use ($customOrder) {
            $pos = array_search($model->code, $customOrder);
            return $pos === false ? 999 : $pos;
        });

        $selectedDate = $request->input('date', date('Y-m-d'));
        $selectedBranch = $request->input('branch_id');

        $existingCapital = null;
        // [FIX] Inisialisasi collection kosong agar tidak error "Undefined variable"
        $existingStocks = collect([]); 

        if ($selectedBranch) {
            $existingCapital = InitialCapital::where('date', $selectedDate)
                                ->where('branch_id', $selectedBranch)
                                ->first();
            
            // [FIX] Jika ada data modal, ambil stok valasnya
            if ($existingCapital && $existingCapital->forex_stocks) {
                // Kita mapping agar sesuai dengan panggilan di View ($stockData->amount)
                // Database menyimpan 'qty' & 'rate', View memanggil 'amount' & 'average_rate'
                $existingStocks = collect($existingCapital->forex_stocks)->map(function($item) {
                    // Pastikan dikonversi jadi Object agar panah (->) bisa dipakai
                    return (object) [
                        'amount' => $item['qty'] ?? 0,        // Mapping qty -> amount
                        'average_rate' => $item['rate'] ?? 0  // Mapping rate -> average_rate
                    ];
                });
            }
        }

        // [FIX] Jangan lupa kirim 'existingStocks' ke compact
        return view('admin.capital.index', compact('branches', 'currencies', 'selectedDate', 'selectedBranch', 'existingCapital', 'existingStocks'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'branch_id' => 'required|exists:branches,id',
            'amount_idr' => 'required|numeric|min:0',
            'stocks' => 'array',
        ]);

        // Format stok valas menjadi JSON Array
        $formattedStocks = [];
        if ($request->has('stocks')) {
            foreach ($request->stocks as $code => $data) {
                $formattedStocks[$code] = [
                    'qty' => $data['qty'] ?? 0,
                    'rate' => $data['rate'] ?? 0
                ];
            }
        }

        // Simpan ke database (Update jika sudah ada di tanggal & cabang tsb)
        InitialCapital::updateOrCreate(
            [
                'date' => $request->date,
                'branch_id' => $request->branch_id
            ],
            [
                'amount' => $request->amount_idr,
                'forex_stocks' => $formattedStocks, // Simpan JSON
                'description' => 'Setoran Modal Awal Harian',
                'user_id' => Auth::id()
            ]
        );

        return redirect()->route('admin.capital.index', [
            'date' => $request->date, 
            'branch_id' => $request->branch_id
        ])->with('success', 'Modal & Stok Awal Berhasil Disimpan!');
    }
    
    // Fitur Hapus Modal (Opsional)
    public function destroy($id)
    {
        $capital = InitialCapital::findOrFail($id);
        $capital->delete();
        return back()->with('success', 'Data Modal Dihapus.');
    }
}