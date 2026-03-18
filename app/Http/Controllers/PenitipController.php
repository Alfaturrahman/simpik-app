<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\Penjual;
use App\Models\Penitip;
use App\Models\Pengajuan;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PenitipController extends Controller
{

    public function show(): View
    {
        $produk = Produk::all();

        $produk_types = DB::select("
            SELECT unnest(enum_range(NULL::produk_type)) AS type
        ");

        return view('layouts.penitip.produk', compact('produk','produk_types'));
    }

    public function detail_produk(string $produk_id): View
    {
        $produk_types = DB::select("
            SELECT unnest(enum_range(NULL::produk_type)) AS type
        ");

        return view('layouts.penitip.detail_produk', [
            'detail_produk' => Produk::findOrFail($produk_id),
            'produk_types' => $produk_types
        ]);
    }

    public function daftar_toko(): View
    {
        // Get penitip_id from authenticated user
        $user = Auth::guard('usermanual')->user();
        $penitip = Penitip::where('user_id', $user->user_id)->first();
        
        if (!$penitip) {
            abort(403, 'Data penitip tidak ditemukan');
        }
        
        $penitip_id = $penitip->penitip_id;

        // ambil semua pengajuan + relasi toko
        $pengajuan = Pengajuan::with('penjual')
            ->where('penitip_id', $penitip_id)
            ->orderBy('created_at', 'desc') // penting!
            ->get()
            ->groupBy('penjual_id'); // group per toko

        $toko_saya = collect();
        $penjualIds = [];

        foreach ($pengajuan as $penjual_id => $items) {

            $latest = $items->first(); // ✅ ambil pengajuan terbaru

            if ($latest->penjual) {

                $toko = $latest->penjual;

                // inject attribute tambahan
                $toko->status_pengajuan = $latest->status;
                $toko->reject_reason = $latest->reject_reason;
                $toko->pengajuan_history = $items;

                $toko_saya->push($toko);
                $penjualIds[] = $penjual_id;
            }
        }

        // toko yang belum pernah di-join
        $toko_lainnya = Penjual::whereNotIn('penjual_id', $penjualIds)->get();

        foreach ($toko_lainnya as $toko) {
            $toko->status_pengajuan = 'not_joined';
        }

        return view(
            'layouts.penitip.daftar_toko',
            compact('toko_saya','toko_lainnya')
        );
    }

    public function detail_toko(string $penjual_id): View
    {
        // Get penitip_id from authenticated user
        $user = Auth::guard('usermanual')->user();
        $penitip = Penitip::where('user_id', $user->user_id)->first();
        $penitip_id = $penitip ? $penitip->penitip_id : null;

        $toko = Penjual::findOrFail($penjual_id);

        /* =========================
        PRODUK TOKO APPROVED
        ========================= */
        $produk = Produk::whereHas('approval', function ($query) use ($penjual_id) {
                $query->where('penjual_id', $penjual_id)
                    ->where('status', 'approved');
            })
            ->where('is_active', true)
            ->get();

        /* =========================
        PRODUK MILIK PENITIP
        ========================= */
        $produk_penitip = Produk::where('penitip_id', $penitip_id)
            ->where('is_active', true)
            ->get();

        /* =========================
        HISTORY PENGAJUAN
        ========================= */
        $pengajuan_history = DB::table('tbl_pengajuan')
            ->where('penitip_id', $penitip_id)
            ->where('penjual_id', $penjual_id)
            ->orderByDesc('created_at')
            ->get();

        /* =========================
        STATUS TERAKHIR
        ========================= */
        $latest_pengajuan = $pengajuan_history->first();
        $status_pengajuan = strtolower($latest_pengajuan->status ?? 'not_joined');
        $reject_reason    = $latest_pengajuan->reject_reason ?? null;

        return view(
            'layouts.penitip.detail_toko',
            compact(
                'toko',
                'produk',
                'produk_penitip',
                'status_pengajuan',
                'reject_reason',
                'pengajuan_history',
                'latest_pengajuan' // ✅ INI YANG KURANG
            )
        );
    }
    public function join_penitip(Request $request)
    {

        $request->validate([
            'penitip_id' => 'required',
            'penjual_id' => 'required',
            'produk' => 'required|array'
        ]);

        DB::beginTransaction();

        try{

            $user = Auth::guard('usermanual')->user();
            
            $pengajuan_id = DB::table('tbl_pengajuan')->insertGetId([
                'penitip_id' => $request->penitip_id,
                'penjual_id' => $request->penjual_id,
                'alasan' => $request->alasan,
                'status' => 'pending',
                'created_by' => $user->user_id,
                'created_at' => now()
            ], 'pengajuan_id');

            foreach($request->produk as $produk_id){

                $produk = DB::table('tbl_produk')
                            ->where('produk_id',$produk_id)
                            ->first();

                DB::table('tbl_pengajuan_detail')->insert([

                    'pengajuan_id' => $pengajuan_id,
                    'produk_id' => $produk_id,

                    'harga_modal' => $produk->harga_modal,
                    'harga_jual' => $produk->harga_jual,

                    'status' => 'Pending',

                    'created_by' => $user->user_id,
                    'created_at' => now()

                ]);

            }

            DB::commit();

            return response()->json([
                'message' => 'Pengajuan berhasil dikirim'
            ]);

        }catch(\Exception $e){

        DB::rollback();

        return response()->json([
            'message' => $e->getMessage()
        ],500);

        }
    }

    public function toko_saya($id)
    {
        // Get penitip_id from authenticated user
        $user = Auth::guard('usermanual')->user();
        $penitip = Penitip::where('user_id', $user->user_id)->first();
        $penitip_id = $penitip ? $penitip->penitip_id : null;

        $toko = Penjual::findOrFail($id);

        /*
        |--------------------------------
        | PRODUK MILIK PENITIP
        |--------------------------------
        */
        $produk_toko = Produk::where('penitip_id', $penitip_id)->get();


        /*
        |--------------------------------
        | DASHBOARD DATA
        |--------------------------------
        */
        $dashboard_data = DB::table('tbl_stock_harian as sh')
            ->join('tbl_produk as p', 'sh.produk_id', '=', 'p.produk_id')
            ->where('p.penitip_id', $penitip_id)
            ->where('sh.penjual_id', $id)
            ->whereRaw("DATE_TRUNC('month', sh.date) = DATE_TRUNC('month', CURRENT_DATE)")
            ->selectRaw('
                COALESCE(SUM(sh.stock::int),0) as total_dititip,
                COALESCE(SUM(sh.stock::int - sh.sisa_stock::int),0) as total_terjual,
                COALESCE(SUM(sh.pendapatan::int),0) as total_pendapatan
            ')
            ->first();


        $dashboard = [
            'total_penjualan'   => $dashboard_data->total_terjual,
            'produk_terjual'    => $dashboard_data->total_terjual,
            'komisi'            => 0,
            'pendapatan_bersih' => $dashboard_data->total_pendapatan,
            'bulan'             => now()->format('F Y')
        ];


        /*
        |--------------------------------
        | STATISTIK DASHBOARD
        |--------------------------------
        */
        $statistik = [

            [
                'title' => 'Total Terjual',
                'value' => $dashboard_data->total_terjual,
                'bg_color' => '#CFC7FF'
            ],

            [
                'title' => 'Total Dititip',
                'value' => $dashboard_data->total_dititip ?: $produk_toko->count(),
                'bg_color' => '#CFC7FF'
            ],

            [
                'title' => 'Total Pendapatan',
                'value' => 'Rp ' . number_format($dashboard_data->total_pendapatan),
                'bg_color' => '#CFC7FF'
            ],

        ];


        /*
        |--------------------------------
        | RIWAYAT DASHBOARD (TAB 2)
        |--------------------------------
        */
        $riwayat = DB::table('tbl_stock_harian as sh')
            ->join('tbl_produk as p', 'sh.produk_id', '=', 'p.produk_id')
            ->join('tbl_penjual as pj', 'sh.penjual_id', '=', 'pj.penjual_id')
            ->where('p.penitip_id', $penitip_id)
            ->where('sh.penjual_id', $id)
            ->whereRaw("DATE_TRUNC('month', sh.date) = DATE_TRUNC('month', CURRENT_DATE)")
            ->selectRaw('
                sh.created_at,
                p.produk_name,
                pj.nama_toko,
                sh.stock::int as stock,
                (sh.stock::int - sh.sisa_stock::int) as stock_terjual,
                sh.harga_modal::int as cogs,
                sh.pendapatan::int as pendapatan
            ')
            ->orderBy('sh.created_at', 'desc')
            ->get();


        $riwayat_list = [];
        $no_dashboard = 1;

        foreach ($riwayat as $r) {

            $riwayat_list[] = [

                'no' => $no_dashboard++,
                'submission_date' => date('d M Y', strtotime($r->created_at)),
                'name' => $r->produk_name,
                'nama_toko' => $r->nama_toko,
                'stock' => $r->stock,
                'stock_terjual' => $r->stock_terjual,
                'cogs' => 'Rp ' . number_format($r->cogs),
                'pendapatan' => 'Rp ' . number_format($r->pendapatan)

            ];
        }


        /*
        |--------------------------------
        | RIWAYAT PENJUALAN (TAB 3)
        |--------------------------------
        */
        $riwayat_penjualan = DB::table('tbl_stock_harian as sh')
            ->join('tbl_produk as p', 'sh.produk_id', '=', 'p.produk_id')
            ->where('p.penitip_id', $penitip_id)
            ->where('sh.penjual_id', $id)
            ->selectRaw('
                sh.created_at,
                p.produk_name,
                sh.harga_jual::int as harga_jual,
                sh.harga_modal::int as cogs,
                sh.stock::int as sistem,
                (sh.stock::int - sh.sisa_stock::int) as validasi_stock,
                sh.sisa_stock::int as sisa_stock,
                sh.pendapatan::int as pendapatan,
                sh.validasi_foto,
                sh.sisa_foto
            ')
            ->orderBy('sh.created_at','desc')
            ->get();


        $riwayat_penjualan_list = [];
        $no_riwayat = 1;

        foreach ($riwayat_penjualan as $r) {

            $riwayat_penjualan_list[] = [

                'no' => $no_riwayat++,
                'submission_date' => date('d-m-Y', strtotime($r->created_at)),
                'name_produk' => $r->produk_name,
                'harga_jual' => $r->harga_jual,
                'cogs' => $r->cogs,
                'sistem' => $r->sistem,
                'validasi_stock' => $r->validasi_stock,
                'sisa_stock' => $r->sisa_stock,
                'pendapatan' => $r->pendapatan,
                'validasi_foto' => $r->validasi_foto,
                'sisa_foto' => $r->sisa_foto
            ];
        }


        $total_data = count($riwayat_list);
        $total_data_penjualan = count($riwayat_penjualan_list);

        $per_page = 10;
        $current_page = 1;


        return view(
            'layouts.penitip.toko_saya',
            compact(
                'toko',
                'produk_toko',
                'dashboard',
                'statistik',
                'riwayat_list',
                'riwayat_penjualan_list',
                'total_data',
                'total_data_penjualan',
                'per_page',
                'current_page'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ADD PRODUK
    |--------------------------------------------------------------------------
    */

    public function add_produk(Request $request)
    {
        $request->validate([
            'produk_type'   => 'required',
            'produk_name'   => 'required',
            'produk_description' => 'required',
            'harga_modal'  => 'required|numeric',
            'harga_jual'   => 'required|numeric',
            'upload_foto' => 'nullable|image|max:2048'
        ]);

        $produk = Produk::create([
            'penitip_id' => $request->penitip_id,
            'produk_type' => $request->produk_type,
            'produk_name' => $request->produk_name,
            'produk_description' => $request->produk_description,
            'harga_modal' => $request->harga_modal,
            'harga_jual' => $request->harga_jual,
            'is_active' => true,
            'foto_produk' => $request->file('upload_foto')
                ? $request->file('upload_foto')->store('produk_foto', 'public')
                : null,
            'created_at' => now()
        ]);

        return response()->json([
            'message' => 'Produk berhasil ditambahkan',
            'produk' => $produk
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT PRODUK
    |--------------------------------------------------------------------------
    */

    public function edit_produk(Request $request)
    {
        $request->validate([
            'produk_id' => 'required|exists:tbl_produk,produk_id',
            'produk_type'   => 'required',
            'produk_name'   => 'required',
            'produk_description' => 'required',
            'harga_modal'  => 'required|numeric',
            'harga_jual'   => 'required|numeric',
            'upload_foto' => 'nullable|image|max:2048'
        ]);

        $produk = Produk::findOrFail($request->produk_id);

        $data = [
            'produk_type' => $request->produk_type,
            'produk_name' => $request->produk_name,
            'produk_description' => $request->produk_description,
            'harga_modal' => $request->harga_modal,
            'harga_jual' => $request->harga_jual,
            'is_active' => $request->has('is_active'),
            'updated_at' => now()
        ];

        if ($request->hasFile('upload_foto')) {

            if ($produk->foto_produk) {
                Storage::disk('public')->delete($produk->foto_produk);
            }

            $data['foto_produk'] = $request->file('upload_foto')
                ->store('produk_foto', 'public');
        }

        $produk->update($data);

        return response()->json([
            'message' => 'Produk berhasil diupdate',
            'produk' => $produk
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE PRODUK
    |--------------------------------------------------------------------------
    */

    public function delete_produk($id)
    {
        $produk = Produk::findOrFail($id);

        if ($produk->foto_produk) {
            Storage::disk('public')->delete($produk->foto_produk);
        }

        $produk->delete();

        return response()->json([
            'message' => 'Produk berhasil dihapus'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE STATUS PRODUK (TOGGLE)
    |--------------------------------------------------------------------------
    */

    public function update_status_produk(Request $request)
    {
        $produk = Produk::findOrFail($request->produk_id);

        $produk->is_active = $request->is_active;
        $produk->save();

        return response()->json([
            'message' => 'Status produk berhasil diupdate'
        ]);
    }

    public function add_jumlah_produk(Request $request, $id)
    {
        $request->validate([
            'produk_id' => 'required|exists:tbl_produk,produk_id',
            'jumlah' => 'required|integer|min:1',
            'keterangan' => 'nullable|string'
        ]);

        // Get penitip_id from authenticated user
        $user = Auth::guard('usermanual')->user();
        $penitip = Penitip::where('user_id', $user->user_id)->first();
        $penitip_id = $penitip ? $penitip->penitip_id : null;

        // ambil data produk
        $produk = DB::table('tbl_produk')
            ->where('produk_id', $request->produk_id)
            ->first();

        if (!$produk) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan');
        }

        DB::table('tbl_stock_harian')->insert([

            'produk_id'  => $request->produk_id,
            'penjual_id' => $id,

            // jumlah stok
            'stock_qty'  => $request->jumlah,
            'stock'      => $request->jumlah,

            // harga dari tabel produk
            'harga_modal' => $produk->harga_modal,
            'harga_jual'  => $produk->harga_jual,

            // default pendapatan
            'pendapatan' => 0,

            // tanggal stok
            'date' => now(),

            // audit
            'created_at' => now(),
            'created_by' => 'penitip',

        ]);

        return redirect()
            ->back()
            ->with('success', 'Stok produk berhasil ditambahkan')
            ->with('active_tab','riwayat');
    }
}
