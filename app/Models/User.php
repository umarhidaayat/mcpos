<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username', // <--- WAJIB DITAMBAHKAN
        'email',
        'password',
        'role',     // <--- WAJIB DITAMBAHKAN
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi ke Cabang (Many-to-Many)
     * Seorang kasir bisa ditugaskan di banyak cabang
     */
    public function branches()
    {
        return $this->belongsToMany(Branch::class, 'branch_user');
    }

    /**
     * Relasi ke Transaksi (One-to-Many)
     * Penambahan ini memperbaiki error: Call to undefined method
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}