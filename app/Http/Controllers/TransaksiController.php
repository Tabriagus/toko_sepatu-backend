<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'metode_transaksi' => 'required|in:cash,transfer,cod',
            'items' => 'required|array',
            'items.*.produk_id' => 'required|exists:produk,produk_id',
            'items.*.jumlah' => 'required|integer|min:1'
        ]);

        DB::beginTransaction();

        try {
            $total = 0;
            $details = [];

            foreach ($request->items as $item) {
                $produk = Produk::find($item['produk_id']);
                $subtotal = $produk->harga * $item['jumlah'];
                $total += $subtotal;

                $details[] = [
                    'produk_id' => $item['produk_id'],
                    'harga_satuan' => $produk->harga,
                    'jumlah' => $item['jumlah'],
                    'subtotal' => $subtotal
                ];
            }

            $transaksi = Transaksi::create([
                'user_id' => $request->user_id,
                'total_transaksi' => $total,
                'metode_transaksi' => $request->metode_transaksi,
                'tanggal_transaksi' => now(),
                'status' => 'pending'
            ]);

            foreach ($details as $detail) {
                $detail['transaksi_id'] = $transaksi->transaksi_id;
                DetailTransaksi::create($detail);
            }

            DB::commit();

            return response()->json([
                'message' => 'Transaksi berhasil',
                'transaksi' => $transaksi->load('detailTransaksis.produk')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $transaksi = Transaksi::with('user', 'detailTransaksis.produk')->findOrFail($id);
        return response()->json($transaksi);
    }
}