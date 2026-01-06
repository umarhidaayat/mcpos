<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\FixedAsset;
use App\Models\AssetDepreciation;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AssetController extends Controller
{
    public function index()
    {
        $assets = FixedAsset::with('depreciations')->orderBy('purchase_date', 'desc')->get();
        $branches = Branch::all();
        return view('admin.accounting.assets.index', compact('assets', 'branches'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:0',
            'useful_life_months' => 'required|integer|min:1',
            'residual_value' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            // 1. Simpan Data Aset
            $asset = FixedAsset::create([
                'name' => strtoupper($request->name),
                'serial_number' => $request->serial_number,
                'purchase_date' => $request->purchase_date,
                'purchase_cost' => $request->purchase_cost,
                'useful_life_months' => $request->useful_life_months,
                'residual_value' => $request->residual_value ?? 0,
                'book_value' => $request->purchase_cost, // Awalnya sama dengan harga beli
                'branch_id' => $request->branch_id,
                'status' => 'ACTIVE'
            ]);

            // 2. Hitung Penyusutan (Metode Garis Lurus / Straight Line)
            // Rumus: (Harga - Residu) / Bulan
            $depreciableAmount = $asset->purchase_cost - $asset->residual_value;
            $monthlyDepreciation = $depreciableAmount / $asset->useful_life_months;

            // 3. Generate Jadwal Penyusutan ke Depan
            for ($i = 1; $i <= $asset->useful_life_months; $i++) {
                // Tanggal penyusutan adalah akhir bulan dari tanggal beli + i bulan
                $depDate = Carbon::parse($asset->purchase_date)->addMonths($i)->endOfMonth();

                AssetDepreciation::create([
                    'fixed_asset_id' => $asset->id,
                    'date' => $depDate,
                    'amount' => $monthlyDepreciation,
                ]);
            }
        });

        return back()->with('success', 'Aset Berhasil Disimpan & Jadwal Penyusutan Terbentuk!');
    }

    public function destroy($id)
    {
        $asset = FixedAsset::findOrFail($id);
        $asset->delete(); // Otomatis hapus history penyusutan (Cascade)
        return back()->with('success', 'Data Aset Dihapus.');
    }
}