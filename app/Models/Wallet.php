<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    /**
     * Kolom-kolom yang diizinkan untuk diisi secara langsung (mass assignment)
     */
    protected $fillable = [
        'user_id',
        'balance'
    ];

    /**
     * Relasi ke model User (1 Dompet dimiliki oleh 1 User)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke model Transaction (1 Dompet punya banyak Transaksi)
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}