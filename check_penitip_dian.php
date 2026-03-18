<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Check dian as penitip
$user = DB::table('tbl_user')
    ->where('email', 'dian@gmail.com')
    ->first();

echo "=== USER DIAN ===\n";
if ($user) {
    echo "User ID: {$user->user_id}\n";
    echo "Email: {$user->email}\n";
    echo "Type: {$user->user_type}\n\n";
    
    // Check penitip record
    $penitip = DB::table('tbl_penitip')
        ->where('user_id', $user->user_id)
        ->first();
    
    echo "=== PENITIP RECORD ===\n";
    if ($penitip) {
        echo "✅ Penitip ID: {$penitip->penitip_id}\n";
        echo "Nama: {$penitip->nama}\n";
    } else {
        echo "❌ TIDAK ADA RECORD DI TBL_PENITIP!\n";
    }
    
    // Check if wrongly in penjual table
    $wrongPenjual = DB::table('tbl_penjual')
        ->where('user_id', $user->user_id)
        ->first();
    
    if ($wrongPenjual) {
        echo "\n⚠️ WARNING: Dian juga ada di tbl_penjual (salah!)\n";
        echo "Penjual ID: {$wrongPenjual->penjual_id}\n";
        echo "Nama Toko: {$wrongPenjual->nama_toko}\n";
    }
} else {
    echo "❌ User dian@gmail.com tidak ditemukan!\n";
}

echo "\n=== SEMUA PENJUAL YANG BISA DILIHAT PENITIP ===\n";
$allPenjual = DB::table('tbl_penjual')
    ->select('penjual_id', 'nama_toko', 'nama_pemilik', 'alamat_toko')
    ->get();

foreach ($allPenjual as $p) {
    echo "- ID: {$p->penjual_id}, Toko: {$p->nama_toko}, Pemilik: {$p->nama_pemilik}\n";
}
