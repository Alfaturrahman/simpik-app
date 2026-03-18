<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\UserManual;
use App\Models\Penitip;
use App\Models\Penjual;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('usermanual')->check()) {
            $user = Auth::guard('usermanual')->user();
            return $this->redirectByRole($user);
        }
        return view('auth.login');
    }

    public function showRegisterForm()
    {
        return view('auth.register');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $credentials = $request->only('email', 'password');

        if (Auth::guard('usermanual')->attempt($credentials)) {
            $request->session()->regenerate();

            $user = Auth::guard('usermanual')->user();
            return $this->redirectByRole($user);
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->withInput($request->only('email'));
    }

    public function register(Request $request)
    {
        $validationRules = [
            'email' => 'required|string|email|max:255|unique:tbl_user',
            'password' => 'required|string|min:8|confirmed',
            'user_type' => 'required|in:penitip,penjual',
        ];

        // Penitip specific
        if ($request->user_type === 'penitip') {
            $validationRules['name'] = 'required|string|max:255';
            $validationRules['alamat'] = 'required|string';
            $validationRules['no_hp'] = 'required|string';
        }

        // Penjual specific
        if ($request->user_type === 'penjual') {
            $validationRules['nama_toko'] = 'required|string|max:255';
            $validationRules['nama_pemilik'] = 'required|string|max:255';
            $validationRules['alamat_toko'] = 'required|string';
            $validationRules['no_hp'] = 'required|string';
            $validationRules['deskripsi_toko'] = 'nullable|string';
            $validationRules['jam_buka'] = 'required';
            $validationRules['jam_tutup'] = 'required';
        }

        $request->validate($validationRules);

        DB::beginTransaction();
        try {
            // Create user
            $user = UserManual::create([
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'user_type' => $request->user_type,
            ]);

            // Create role-specific data
            if ($request->user_type === 'penitip') {
                Penitip::create([
                    'user_id' => $user->user_id,
                    'name' => $request->name,
                    'alamat' => $request->alamat,
                    'no_hp' => $request->no_hp,
                    'foto_profile' => 'default.png',
                    'is_active' => true,
                    'created_at' => now(),
                ]);
            } else {
                Penjual::create([
                    'user_id' => $user->user_id,
                    'nama_toko' => $request->nama_toko,
                    'nama_pemilik' => $request->nama_pemilik,
                    'alamat_toko' => $request->alamat_toko,
                    'no_hp' => $request->no_hp,
                    'deskripsi_toko' => $request->deskripsi_toko ?? '',
                    'jam_buka' => $request->jam_buka,
                    'jam_tutup' => $request->jam_tutup,
                    'tanggal_join' => now(),
                    'created_at' => now(),
                ]);
            }

            DB::commit();

            Auth::guard('usermanual')->login($user);

            return $this->redirectByRole($user);

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors([
                'error' => 'Terjadi kesalahan: ' . $e->getMessage()
            ])->withInput();
        }
    }

    public function logout(Request $request)
    {
        Auth::guard('usermanual')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole($user)
    {
        if ($user->user_type === 'penjual') {
            return redirect()->route('penjual.dashboard');
        } else {
            $penitip = Penitip::where('user_id', $user->user_id)->first();
            return redirect()->route('penitip.daftar_toko');
        }
    }
}
