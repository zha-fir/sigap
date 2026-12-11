<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Pengaturan;
use App\Models\TemplateSurat;  

class LoginController extends Controller
{
    // Menampilkan halaman login beserta informasi untuk bagian di bawahnya
    public function create()
    {
        $templates = TemplateSurat::with(['jenisSurat', 'fields'])
            ->where('is_active', true)
            ->whereHas('jenisSurat', fn ($q) => $q->where('is_active', true))
            ->orderBy('nama')
            ->get();

        $layanan = [
            'jam_mulai'   => Pengaturan::ambil('jam_kerja_mulai', '08:00'),
            'jam_selesai' => Pengaturan::ambil('jam_kerja_selesai', '15:00'),
            'estimasi'    => Pengaturan::ambil('estimasi_proses_hari', 3),
            'batas'       => Pengaturan::ambil('batas_pengambilan_hari', 7),
        ];

        return view('auth.login', compact('templates', 'layanan'));
    }

    // Memproses form login
    public function store(Request $request)
    {
        // 1. Cek isian form
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // 2. Cocokkan email + password, dan akun harus aktif
        if (! Auth::attempt($data + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah, atau akun tidak aktif.'])->onlyInput('email');
        }

        // 3. Login berhasil: buat session baru, lalu arahkan ke dashboard
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    // Keluar
    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}