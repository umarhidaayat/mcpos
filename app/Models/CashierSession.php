<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashierSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'branch_id',
        'shift',      
        'start_time', 
        'end_time',
        'start_cash', // [BARU] Modal Awal (Estafet)
        'end_cash',   // [BARU] Saldo Akhir (Disimpan saat tutup)
        'status',     
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}