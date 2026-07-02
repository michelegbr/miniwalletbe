<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    /**
     * Kolom-kolom yang diizinkan untuk diisi secara langsung (mass assignment)
     */
    protected $fillable = [
        'wallet_id',
        'type',
        'amount',
        'description'
    ];

    /**
     * Relasi ke model Wallet (Banyak Transaksi dimiliki oleh 1 Wallet)
     */
    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}