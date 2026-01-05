<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    use HasFactory;

    protected $guarded = [];

    // Relasi ke Item Detail
    public function items()
    {
        return $this->hasMany(JournalItem::class);
    }
}