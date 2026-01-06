<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cashier_sessions', function (Blueprint $table) {
            $table->id();
            
            // Siapa kasirnya?
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // Di kantor mana?
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            
            // Shift apa?
            // UBAH DISINI: Dari enum menjadi string agar bisa menerima "AUTO"
            $table->string('shift'); 
            
            // Kapan mulai?
            $table->dateTime('start_time');
            
            // Kapan selesai? (Nullable karena saat baru mulai, ini masih kosong)
            $table->dateTime('end_time')->nullable();
            
            // Status: aktif / selesai
            $table->enum('status', ['active', 'closed'])->default('active');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cashier_sessions');
    }
};