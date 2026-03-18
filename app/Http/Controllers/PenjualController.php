<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
use App\Models\StockHarian;
use App\Models\Notification;
use Illuminate\View\View;
// use Illuminate\Support\Facades\DB;

class PenjualController extends Controller
{
    public function show(): View
    {
        $pengajuan = Pengajuan::with('penitip')
            ->withCount('detail')
            ->withCount([
                'detail as approved_count' => function ($query) {
                    $query->where('status', 'Approved');
                }
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('layouts.penjual.list_penitip', compact('pengajuan'));
    }
    public function getDetailPengajuan($id)
    {
        $pengajuan = Pengajuan::with([
            'penitip.user',
            'detail.produk'
        ])->findOrFail($id);

        // Build history
        $history = [];
        
        // Submitted
        $history[] = [
            'date' => $pengajuan->created_at->format('d-m-Y H:i'),
            'status' => 'Submitted',
            'reason' => null
        ];

        // Approved
        if ($pengajuan->approved_at) {
            $history[] = [
                'date' => $pengajuan->approved_at->format('d-m-Y H:i'),
                'status' => 'Approved',
                'reason' => null
            ];
        }

        // Rejected
        if ($pengajuan->rejected_at) {
            $history[] = [
                'date' => $pengajuan->rejected_at->format('d-m-Y H:i'),
                'status' => 'Rejected',
                'reason' => $pengajuan->reject_reason
            ];
        }

        return response()->json([
            'pengajuan_id' => $pengajuan->pengajuan_id,
            'status' => $pengajuan->status,
            'penitip' => $pengajuan->penitip,
            'email' => $pengajuan->penitip->user?->email ?? '-',
            'detail' => $pengajuan->detail,
            'reject_reason' => $pengajuan->reject_reason,
            'history' => $history
        ]);
    }
    public function approve(Request $request)
    {
        $request->validate([
            'pengajuan_id' => 'required',
            'produk_ids' => 'required|array'
        ]);

        // approve produk yg dicentang
        PengajuanDetail::whereIn(
            'pengajuan_detail_id',
            $request->produk_ids
        )->update([
            'status' => 'Approved'
        ]);

        // update status pengajuan utama
        $pengajuan = Pengajuan::findOrFail($request->pengajuan_id);

        $total = $pengajuan->detail()->count();
        $approved = $pengajuan->detail()
            ->where('status', 'Approved')
            ->count();

        if ($approved > 0) {
            $pengajuan->status = 'Approved';
            $pengajuan->approved_at = now();
            $pengajuan->save();

            // Create notification for penitip
            $penitip = $pengajuan->penitip;
            if ($penitip && $penitip->user_id) {
                Notification::create([
                    'user_id' => $penitip->user_id,
                    'title' => 'Pengajuan Disetujui',
                    'message' => 'Selamat! Pengajuan produk Anda telah disetujui oleh penjual.',
                    'type' => 'success',
                    'link' => route('penitip.daftar_toko')
                ]);
            }
        }

        return response()->json([
            'message' => 'Produk berhasil di-approve'
        ]);
    }
    public function reject(Request $request)
    {
        $request->validate([
            'pengajuan_id' => 'required',
            'reason' => 'required|string'
        ]);

        $pengajuan = Pengajuan::findOrFail($request->pengajuan_id);

        // reject semua detail
        $pengajuan->detail()->update([
            'status' => 'Rejected'
        ]);

        $pengajuan->status = 'Rejected';
        $pengajuan->reject_reason = $request->reason;
        $pengajuan->rejected_at = now();
        $pengajuan->save();

        // Create notification for penitip
        $penitip = $pengajuan->penitip;
        if ($penitip && $penitip->user_id) {
            Notification::create([
                'user_id' => $penitip->user_id,
                'title' => 'Pengajuan Ditolak',
                'message' => 'Maaf, pengajuan produk Anda ditolak. Alasan: ' . $request->reason,
                'type' => 'danger',
                'link' => route('penitip.daftar_toko')
            ]);
        }

        return response()->json([
            'message' => 'Pengajuan berhasil ditolak'
        ]);
    }
      public function show_penitip_approved(): View
    {
        $penitip_approved = Pengajuan::where('status', 'Approved')
            ->with('penitip.user')
            ->get();

        return view('layouts.penjual.list_penitip_approved', compact('penitip_approved'));
    }
    public function show_detail_penitip_approved($penjual_id): View
    {
        $detail_penitip_approved = StockHarian::where('penjual_id', $penjual_id)
            ->with('produk')
            ->get();

        // ambil nama dari created_by
        $penitipName = $detail_penitip_approved->first()?->created_by;

        return view(
            'layouts.penjual.detail_penitip_approved',
            compact('detail_penitip_approved', 'penitipName')
        );
    }
    public function updateValidatedStock(Request $request)
    {
        try {
            $request->validate([
                'stock_id' => 'required|exists:tbl_stock_harian,stock_id',
                'validated_stock' => 'required|numeric|min:0',
                'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
            ]);

            $stock = StockHarian::findOrFail($request->stock_id);

            // Update stock dengan nilai validasi
            $stock->stock = $request->validated_stock;

            // Handle file upload
            if ($request->hasFile('foto')) {
                $foto = $request->file('foto');
                $filename = 'validasi_' . time() . '.' . $foto->getClientOriginalExtension();
                $foto->storeAs('public/stok_validasi', $filename);
                $stock->validasi_foto = $filename;
            }

            $stock->save();

            return response()->json([
                'message' => 'Validasi stock berhasil disimpan'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateSisaStock(Request $request)
    {
        try {
            $request->validate([
                'stock_id' => 'required|exists:tbl_stock_harian,stock_id',
                'sisa_stock' => 'required|numeric|min:0',
                'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
            ]);

            $stock = StockHarian::findOrFail($request->stock_id);

            // Update sisa stock
            $stock->sisa_stock = $request->sisa_stock;

            // Hitung dan update pendapatan: (stock - sisa_stock) x harga_modal
            $stock->pendapatan = ($stock->stock - $request->sisa_stock) * $stock->harga_modal;

            // Handle file upload
            if ($request->hasFile('foto')) {
                $foto = $request->file('foto');
                $filename = 'sisa_' . time() . '.' . $foto->getClientOriginalExtension();
                $foto->storeAs('public/stok_sisa', $filename);
                $stock->sisa_foto = $filename;
            }

            $stock->save();

            return response()->json([
                'message' => 'Sisa stock berhasil disimpan',
                'pendapatan' => $stock->pendapatan
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function dashboard(): View
    {
        // TODO: Get penjual_id from auth, for now hardcode
        $penjualId = 2;

        // Data untuk dashboard (semua dari satu penjual)
        $stats = [
            'total_produk' => \DB::table('tbl_produk_penjual')
                ->where('penjual_id', $penjualId)
                ->count(),
            
            'total_terjual' => \DB::table('tbl_stock_harian')
                ->where('penjual_id', $penjualId)
                ->whereNotNull('sisa_stock')
                ->sum(\DB::raw("CAST(stock AS INTEGER) - CAST(COALESCE(NULLIF(sisa_stock, ''), '0') AS INTEGER)")),
            
            'total_pendapatan' => \DB::table('tbl_stock_harian')
                ->where('penjual_id', $penjualId)
                ->whereNotNull('pendapatan')
                ->sum(\DB::raw("CAST(COALESCE(NULLIF(pendapatan, ''), '0') AS INTEGER)")),
            
            'total_omset' => \DB::table('tbl_stock_harian')
                ->where('penjual_id', $penjualId)
                ->whereNotNull('sisa_stock')
                ->sum(\DB::raw("(CAST(stock AS INTEGER) - CAST(COALESCE(NULLIF(sisa_stock, ''), '0') AS INTEGER)) * CAST(harga_jual AS INTEGER)"))
        ];

        // Top 3 produk margin tertinggi
        $topProducts = \DB::table('tbl_stock_harian as sh')
            ->join('tbl_produk as p', 'sh.produk_id', '=', 'p.produk_id')
            ->join('tbl_penitip as pen', 'p.penitip_id', '=', 'pen.penitip_id')
            ->select(
                'p.produk_name',
                'pen.name as penitip_name',
                \DB::raw("SUM(CAST(sh.stock AS INTEGER) - CAST(COALESCE(NULLIF(sh.sisa_stock, ''), '0') AS INTEGER)) as total_terjual"),
                \DB::raw("SUM((CAST(sh.stock AS INTEGER) - CAST(COALESCE(NULLIF(sh.sisa_stock, ''), '0') AS INTEGER)) * CAST(sh.harga_jual AS INTEGER)) as total_omset"),
                \DB::raw("SUM(CAST(COALESCE(NULLIF(sh.pendapatan, ''), '0') AS INTEGER)) as pemasukan")
            )
            ->where('sh.penjual_id', $penjualId)
            ->whereNotNull('sh.sisa_stock')
            ->groupBy('p.produk_id', 'p.produk_name', 'pen.name')
            ->orderByDesc('pemasukan')
            ->limit(3)
            ->get();

        // Data untuk chart per penitip (monthly)
        $monthlyData = \DB::table('tbl_stock_harian as sh')
            ->join('tbl_produk as p', 'sh.produk_id', '=', 'p.produk_id')
            ->join('tbl_penitip as pen', 'p.penitip_id', '=', 'pen.penitip_id')
            ->select(
                'pen.name as penitip_name',
                \DB::raw("SUM(CAST(sh.stock AS INTEGER) - CAST(COALESCE(NULLIF(sh.sisa_stock, ''), '0') AS INTEGER)) as total_terjual")
            )
            ->where('sh.penjual_id', $penjualId)
            ->whereNotNull('sh.sisa_stock')
            ->whereMonth('sh.date', now()->month)
            ->whereYear('sh.date', now()->year)
            ->groupBy('pen.penitip_id', 'pen.name')
            ->orderByDesc('total_terjual')
            ->get();

        // Data untuk chart yearly (per bulan)
        $yearlyDataRaw = \DB::table('tbl_stock_harian as sh')
            ->select(
                \DB::raw('EXTRACT(MONTH FROM sh.date) as bulan'),
                \DB::raw("SUM(CAST(sh.stock AS INTEGER) - CAST(COALESCE(NULLIF(sh.sisa_stock, ''), '0') AS INTEGER)) as total_terjual")
            )
            ->where('sh.penjual_id', $penjualId)
            ->whereNotNull('sh.sisa_stock')
            ->whereYear('sh.date', now()->year)
            ->groupBy(\DB::raw('EXTRACT(MONTH FROM sh.date)'))
            ->orderBy('bulan')
            ->get()
            ->keyBy('bulan');

        // Ensure all 12 months are present
        $yearlyData = collect(range(1, 12))->map(function($month) use ($yearlyDataRaw) {
            return (object)[
                'bulan' => $month,
                'total_terjual' => $yearlyDataRaw->get($month)->total_terjual ?? 0
            ];
        });

        // Data untuk donut chart (jenis kue)
        $jenisKue = \DB::table('tbl_stock_harian as sh')
            ->join('tbl_produk as p', 'sh.produk_id', '=', 'p.produk_id')
            ->select(
                'p.produk_type',
                \DB::raw('COUNT(*) as jumlah')
            )
            ->where('sh.penjual_id', $penjualId)
            ->groupBy('p.produk_type')
            ->get();

        return view('layouts.penjual.dashboard', compact(
            'stats', 
            'topProducts', 
            'monthlyData', 
            'yearlyData', 
            'jenisKue'
        ));
    }
}
