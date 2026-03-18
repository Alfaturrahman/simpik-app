<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Check hadian as penjual
$user = DB::table('tbl_user')
    ->where('email', 'hadian@gmail.com')
    ->first();

echo "=== USER HADIAN ===\n";
if ($user) {
    echo "User ID: {$user->user_id}\n";
    echo "Email: {$user->email}\n";
    echo "Type: {$user->user_type}\n\n";
    
    // Check penjual record
    $penjual = DB::table('tbl_penjual')
        ->where('user_id', $user->user_id)
        ->first();
    
    echo "=== PENJUAL RECORD ===\n";
    if ($penjual) {
        echo "Penjual ID: {$penjual->penjual_id}\n";
        echo "Nama Toko: {$penjual->nama_toko}\n";
        echo "Nama Pemilik: {$penjual->nama_pemilik}\n";
        echo "Alamat: {$penjual->alamat}\n";
        echo "No Telpon: {$penjual->no_telpon}\n";
    } else {
        echo "❌ TIDAK ADA RECORD DI TBL_PENJUAL!\n";
        echo "User hadian belum punya data toko.\n";
    }
} else {
    echo "❌ User hadian@gmail.com tidak ditemukan!\n";
}

echo "\n=== SEMUA PENJUAL DI DATABASE ===\n";
$allPenjual = DB::table('tbl_penjual as p')
    ->join('tbl_user as u', 'p.user_id', '=', 'u.user_id')
    ->select('p.penjual_id', 'p.nama_toko', 'p.nama_pemilik', 'u.email')
    ->get();

if ($allPenjual->count() > 0) {
    foreach ($allPenjual as $p) {
        echo "- ID: {$p->penjual_id}, Toko: {$p->nama_toko}, Pemilik: {$p->nama_pemilik}, Email: {$p->email}\n";
    }
} else {
    echo "❌ Tidak ada penjual sama sekali di database!\n";
}
