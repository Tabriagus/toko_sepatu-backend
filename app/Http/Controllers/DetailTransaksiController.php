<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DetailTransaksiController extends Controller
{
    /**
     * Display a listing of all detail transaksi.
     */
    public function index()
    {
        $detailTransaksi = DetailTransaksi::with(['transaksi', 'produk'])->get();
        
        return response()->json([
            'success' => true,
            'message' => 'Daftar detail transaksi berhasil diambil',
            'data' => $detailTransaksi
        ], 200);
    }

    /**
     * Display detail transaksi by ID.
     */
    public function show($id)
    {
        $detail = DetailTransaksi::with(['transaksi', 'produk'])->find($id);

        if (!$detail) {
            return response()->json([
                'success' => false,
                'message' => 'Detail transaksi tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail transaksi berhasil diambil',
            'data' => $detail
        ], 200);
    }

    /**
     * Get all detail transaksi by transaksi_id.
     */
    public function getByTransaksiId($transaksi_id)
    {
        $transaksi = Transaksi::find($transaksi_id);

        if (!$transaksi) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan'
            ], 404);
        }

        $details = DetailTransaksi::with('produk')
                    ->where('transaksi_id', $transaksi_id)
                    ->get();

        return response()->json([
            'success' => true,
            'message' => 'Detail transaksi untuk transaksi ID ' . $transaksi_id,
            'data' => $details
        ], 200);
    }

    /**
     * Get all detail transaksi by produk_id.
     */
    public function getByProdukId($produk_id)
    {
        $produk = Produk::find($produk_id);

        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan'
            ], 404);
        }

        $details = DetailTransaksi::with('transaksi')
                    ->where('produk_id', $produk_id)
                    ->get();

        return response()->json([
            'success' => true,
            'message' => 'Detail transaksi untuk produk ' . $produk->nama,
            'data' => $details
        ], 200);
    }

    /**
     * Store a new detail transaksi (manual, not via transaksi).
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'transaksi_id' => 'required|exists:transaksi,transaksi_id',
            'produk_id' => 'required|exists:produk,produk_id',
            'jumlah' => 'required|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {
            $produk = Produk::find($request->produk_id);
            $harga_satuan = $produk->harga;
            $subtotal = $harga_satuan * $request->jumlah;

            $detail = DetailTransaksi::create([
                'transaksi_id' => $request->transaksi_id,
                'produk_id' => $request->produk_id,
                'harga_satuan' => $harga_satuan,
                'jumlah' => $request->jumlah,
                'subtotal' => $subtotal
            ]);

            // Update total transaksi
            $transaksi = Transaksi::find($request->transaksi_id);
            $newTotal = DetailTransaksi::where('transaksi_id', $request->transaksi_id)->sum('subtotal');
            $transaksi->update(['total_transaksi' => $newTotal]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Detail transaksi berhasil ditambahkan',
                'data' => $detail->load(['transaksi', 'produk'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan detail transaksi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update detail transaksi (jumlah only).
     */
    public function update(Request $request, $id)
    {
        $detail = DetailTransaksi::find($id);

        if (!$detail) {
            return response()->json([
                'success' => false,
                'message' => 'Detail transaksi tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'jumlah' => 'required|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Update jumlah dan subtotal
            $subtotal_baru = $detail->harga_satuan * $request->jumlah;
            
            $detail->update([
                'jumlah' => $request->jumlah,
                'subtotal' => $subtotal_baru
            ]);

            // Update total transaksi
            $transaksi = Transaksi::find($detail->transaksi_id);
            $newTotal = DetailTransaksi::where('transaksi_id', $detail->transaksi_id)->sum('subtotal');
            $transaksi->update(['total_transaksi' => $newTotal]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Detail transaksi berhasil diupdate',
                'data' => $detail->fresh(['transaksi', 'produk'])
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate detail transaksi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete detail transaksi.
     */
    public function destroy($id)
    {
        $detail = DetailTransaksi::find($id);

        if (!$detail) {
            return response()->json([
                'success' => false,
                'message' => 'Detail transaksi tidak ditemukan'
            ], 404);
        }

        DB::beginTransaction();

        try {
            $transaksi_id = $detail->transaksi_id;
            
            $detail->delete();

            // Update total transaksi
            $newTotal = DetailTransaksi::where('transaksi_id', $transaksi_id)->sum('subtotal');
            Transaksi::where('transaksi_id', $transaksi_id)->update(['total_transaksi' => $newTotal ?? 0]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Detail transaksi berhasil dihapus'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus detail transaksi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get total penjualan per produk (laporan).
     */
    public function laporanPenjualanPerProduk()
    {
        $laporan = DetailTransaksi::select(
                    'produk_id',
                    DB::raw('SUM(jumlah) as total_terjual'),
                    DB::raw('SUM(subtotal) as total_pendapatan')
                )
                ->with('produk')
                ->groupBy('produk_id')
                ->get();

        return response()->json([
            'success' => true,
            'message' => 'Laporan penjualan per produk',
            'data' => $laporan
        ], 200);
    }

    /**
     * Get summary statistik transaksi.
     */
    public function statistik()
    {
        $totalDetail = DetailTransaksi::count();
        $totalTerjual = DetailTransaksi::sum('jumlah');
        $totalPendapatan = DetailTransaksi::sum('subtotal');
        $rataRataHarga = DetailTransaksi::avg('harga_satuan');

        return response()->json([
            'success' => true,
            'message' => 'Statistik detail transaksi',
            'data' => [
                'total_item_terjual' => $totalTerjual,
                'total_pendapatan' => $totalPendapatan,
                'rata_rata_harga_satuan' => round($rataRataHarga, 2),
                'total_detail_transaksi' => $totalDetail
            ]
        ], 200);
    }
}