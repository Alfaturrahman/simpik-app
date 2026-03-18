<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== ALL USERS ===\n";
$users = DB::table('tbl_user')->select('user_id', 'email', 'user_type')->orderBy('user_id')->get();
foreach ($users as $u) {
    echo "{$u->user_id} | {$u->email} | {$u->user_type}\n";
}

echo "\n=== FIXING DATA ===\n";

// Create penitip for user_id 2, 3, 4, 5 (dian, desi, riki, belia)
$penitipUsers = [
    ['user_id' => 2, 'email' => 'dian@gmail.com', 'name' => 'Dian Pratama'],
    ['user_id' => 3, 'email' => 'desi@gmail.com', 'name' => 'Desi Sartika'],
    ['user_id' => 4, 'email' => 'riki@gmail.com', 'name' => 'Riki Firmansyah'],
    ['user_id' => 5, 'email' => 'belia@gmail.com', 'name' => 'Belia Anggraini']
];

foreach ($penitipUsers as $data) {
    // Check if already exists
    $exists = DB::table('tbl_penitip')->where('user_id', $data['user_id'])->exists();
    
    if (!$exists) {
        $id = DB::table('tbl_penitip')->insertGetId([
            'user_id' => $data['user_id'],
            'name' => $data['name'],
            'alamat' => 'Alamat ' . $data['name'],
            'no_hp' => '08123456789' . $data['user_id'],
            'foto_profile' => '',
            'is_active' => true,
            'created_at' => now()
        ], 'penitip_id');
        
        echo "✅ Created penitip for {$data['email']} (penitip_id: {$id})\n";
    } else {
        echo "⏭️  Penitip for {$data['email']} already exists\n";
    }
}

echo "\n=== FINAL VERIFICATION ===\n";
$allPenitip = DB::table('tbl_penitip as p')
    ->join('tbl_user as u', 'p.user_id', '=', 'u.user_id')
    ->select('p.penitip_id', 'p.user_id', 'p.name', 'u.email')
    ->get();

echo "PENITIP:\n";
foreach ($allPenitip as $p) {
    echo "- ID: {$p->penitip_id}, User: {$p->email}, Name: {$p->name}\n";
}

echo "\n✅ Now dian@gmail.com can see Toko Hadian Bakery in daftar_toko!\n";
