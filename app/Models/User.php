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
        'username', 
        'email',
        'password',
        'role',     
        'branch_id', // Tambahkan ini sekalian jaga-jaga kalau ada update profil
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

    // --- TAMBAHAN PENTING (YANG BIKIN ERROR) ---
    
    /**
     * Relasi ke Transaksi
     * Agar Admin bisa memfilter transaksi berdasarkan User
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}