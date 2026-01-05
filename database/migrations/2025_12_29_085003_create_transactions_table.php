<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            
            // Info Dasar
            $table->string('transaction_code'); 
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('cashier_session_id')->constrained();
            
            // Data Keuangan
            $table->enum('type', ['buy', 'sell']); 
            $table->string('currency', 3);
            $table->decimal('amount_foreign', 15, 2); 
            $table->decimal('rate', 15, 2);           
            $table->decimal('total_idr', 15, 2);      
            
            // --- DATA NASABAH (CDD & APU-PPT) ---
            $table->string('no_nota')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_identity_no')->nullable();
            $table->string('customer_id_type')->nullable();  
            $table->string('customer_country')->nullable();  
            $table->string('customer_job')->nullable();      
            $table->string('customer_address')->nullable();  

            // --- KOLOM BARU (WAJIB LTKT) ---
            $table->string('source_of_funds')->nullable(); // Sumber Dana (Gaji, Usaha, dll)
            $table->string('transaction_purpose')->nullable(); // Tujuan (Investasi, Liburan, dll)

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};