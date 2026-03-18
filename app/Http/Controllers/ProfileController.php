<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\UserManual;
use App\Models\Penitip;
use App\Models\Penjual;

class ProfileController extends Controller
{
    public function showPenitipProfile()
    {
        $user = Auth::guard('usermanual')->user();
        $penitip = Penitip::where('user_id', $user->user_id)->first();
        
        return view('layouts.penitip.data_diri', compact('user', 'penitip'));
    }

    public function updatePenitipProfile(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'alamat' => 'required|string',
            'no_hp' => 'required|string',
            'foto_profile' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        $user = Auth::guard('usermanual')->user();
        $penitip = Penitip::where('user_id', $user->user_id)->first();

        if (!$penitip) {
            return back()->withErrors(['error' => 'Data penitip tidak ditemukan']);
        }

        // Update penitip data
        $penitip->name = $request->name;
        $penitip->alamat = $request->alamat;
        $penitip->no_hp = $request->no_hp;

        // Handle foto upload
        if ($request->hasFile('foto_profile')) {
            $foto = $request->file('foto_profile');
            $filename = 'profile_' . $user->user_id . '_' . time() . '.' . $foto->getClientOriginalExtension();
            $foto->storeAs('public/profiles', $filename);
            $penitip->foto_profile = $filename;
        }

        $penitip->save();

        return back()->with('success', 'Data diri berhasil diperbarui');
    }

    public function showPenjualProfile()
    {
        $user = Auth::guard('usermanual')->user();
        $penjual = Penjual::where('user_id', $user->user_id)->first();
        
        return view('layouts.penjual.register_toko', compact('user', 'penjual'));
    }

    public function updatePenjualProfile(Request $request)
    {
        $request->validate([
            'nama_toko' => 'required|string|max:255',
            'nama_pemilik' => 'required|string|max:255',
            'alamat_toko' => 'required|string',
            'no_hp' => 'required|string',
            'deskripsi_toko' => 'nullable|string',
            'jam_buka' => 'required',
            'jam_tutup' => 'required',
        ]);

        $user = Auth::guard('usermanual')->user();
        $penjual = Penjual::where('user_id', $user->user_id)->first();

        if (!$penjual) {
            return back()->withErrors(['error' => 'Data penjual tidak ditemukan']);
        }

        $penjual->update([
            'nama_toko' => $request->nama_toko,
            'nama_pemilik' => $request->nama_pemilik,
            'alamat_toko' => $request->alamat_toko,
            'no_hp' => $request->no_hp,
            'deskripsi_toko' => $request->deskripsi_toko,
            'jam_buka' => $request->jam_buka,
            'jam_tutup' => $request->jam_tutup,
        ]);

        return back()->with('success', 'Data toko berhasil diperbarui');
    }

    public function showChangePassword()
    {
        return view('profile.change_password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::guard('usermanual')->user();

        // Check current password
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama tidak sesuai']);
        }

        // Update password
        $user->password = Hash::make($request->password);
        $user->save();

        return back()->with('success', 'Password berhasil diubah');
    }
}
