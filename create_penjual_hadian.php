<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Get hadian user_id
$user = DB::table('tbl_user')
    ->where('email', 'hadian@gmail.com')
    ->first();

if (!$user) {
    die("User hadian@gmail.com tidak ditemukan!\n");
}

echo "Creating penjual record for hadian@gmail.com (user_id: {$user->user_id})...\n";

// Insert penjual record for hadian
$penjualId = DB::table('tbl_penjual')->insertGetId([
    'user_id' => $user->user_id,
    'nama_toko' => 'Toko Hadian Bakery',
    'nama_pemilik' => 'Hadian Nelvi',
    'alamat_toko' => 'Jl. Raya Kue No. 123, Bandung',
    'no_hp' => '081234567890',
    'deskripsi_toko' => 'Toko kue dan bakery terpercaya dengan berbagai pilihan produk berkualitas',
    'tanggal_join' => now(),
    'jam_buka' => now()->setTime(8, 0),
    'jam_tutup' => now()->setTime(20, 0),
    'created_at' => now()
], 'penjual_id');

echo "✅ SUCCESS! Penjual created with ID: {$penjualId}\n";
echo "Nama Toko: Toko Hadian Bakery\n";
echo "Nama Pemilik: Hadian Nelvi\n";

// Verify
$penjual = DB::table('tbl_penjual')
    ->where('penjual_id', $penjualId)
    ->first();

if ($penjual) {
    echo "\n=== VERIFICATION ===\n";
    echo "Penjual ID: {$penjual->penjual_id}\n";
    echo "User ID: {$penjual->user_id}\n";
    echo "Nama Toko: {$penjual->nama_toko}\n";
    echo "Nama Pemilik: {$penjual->nama_pemilik}\n";
    echo "\n✅ Sekarang hadian@gmail.com sudah punya toko!\n";
}
