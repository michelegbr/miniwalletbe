<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    // GET /api/wallet
    public function getWallet(Request $request) 
    {
        return response()->json([
            'balance' => $request->user()->wallet->balance
        ], 200);
    }

    // GET /api/transactions
    public function getTransactions(Request $request) 
    {
        // Hanya melihat mutasi milik user itu sendiri (Security Requirement)
        $transactions = $request->user()->wallet->transactions()->latest()->get();
        
        return response()->json([
            'transactions' => $transactions
        ], 200);
    }

    // POST /api/topup
    public function topup(Request $request) 
    {
        // Validasi ketat untuk Top Up
        $request->validate([
            'amount' => 'required|integer|min:1|max:999999999'
        ], [
            'amount.required' => 'Nominal tidak boleh kosong.',
            'amount.integer'  => 'Nominal harus berupa angka.',
            'amount.min'      => 'Top-up tidak boleh angka negatif.',
            'amount.max'      => 'Nominal melebihi batas maksimum transaksi.'
        ]);

        $wallet = $request->user()->wallet;
        $wallet->balance += $request->amount;
        $wallet->save();

        Transaction::create([
            'wallet_id'   => $wallet->id,
            'type'        => 'in',
            'amount'      => $request->amount,
            'description' => 'Top Up Saldo'
        ]);

        return response()->json([
            'message' => 'Top up berhasil', 
            'balance' => $wallet->balance
        ], 200);
    }

    // POST /api/transfer
    public function transfer(Request $request) 
    {
        // Validasi ketat untuk Transfer
        $request->validate([
            'email'  => 'required|email|exists:users,email',
            'amount' => 'required|integer|min:1|max:999999999'
        ], [
            'email.required'  => 'Email tujuan tidak boleh kosong.',
            'email.email'     => 'Format email tidak valid.',
            'email.exists'    => 'Email tujuan tidak ditemukan.',
            'amount.required' => 'Nominal tidak boleh kosong.',
            'amount.integer'  => 'Nominal harus berupa angka.',
            'amount.min'      => 'Nominal tidak boleh angka negatif.',
            'amount.max'      => 'Nominal melebihi batas maksimum transaksi.'
        ]);

        $sender = $request->user();
        $receiver = User::where('email', $request->email)->first();

        // Cek agar tidak transfer ke diri sendiri
        if ($sender->id === $receiver->id) {
            return response()->json([
                'message' => 'Tidak bisa transfer ke akun sendiri.'
            ], 400); 
        }

        $senderWallet = $sender->wallet;
        $receiverWallet = $receiver->wallet;

        // Requirement: Saldo tidak boleh minus / Saldo tidak cukup
        if ($senderWallet->balance < $request->amount) {
            return response()->json([
                'message' => 'Saldo tidak cukup'
            ], 400); 
        }

        // --- REQUIREMENT: DATABASE TRANSACTION ---
        DB::beginTransaction();
        try {
            // 1. Kurangi saldo pengirim
            $senderWallet->balance -= $request->amount;
            $senderWallet->save();
            
            Transaction::create([
                'wallet_id'   => $senderWallet->id,
                'type'        => 'out',
                'amount'      => $request->amount,
                'description' => 'Transfer ke ' . $receiver->email
            ]);

            // 2. Tambah saldo penerima
            $receiverWallet->balance += $request->amount;
            $receiverWallet->save();
            
            Transaction::create([
                'wallet_id'   => $receiverWallet->id,
                'type'        => 'in',
                'amount'      => $request->amount,
                'description' => 'Terima dari ' . $sender->email
            ]);

            // Commit jika semua proses di atas sukses
            DB::commit();
            return response()->json([
                'message' => 'Transfer berhasil'
            ], 200);

        } catch (\Exception $e) {
            // Rollback jika terjadi kegagalan (uang kembali ke asal)
            DB::rollBack();
            return response()->json([
                'message' => 'Sistem error, transaksi dibatalkan.'
            ], 500);
        }
    }
}