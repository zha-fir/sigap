<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Pengaturan;
use App\Models\TemplateSurat;
use App\Models\HariLibur;
use App\Services\HariLayananService;
use App\Services\LayananHarianOperatorService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    // Menampilkan halaman login beserta informasi untuk bagian di bawahnya
    // Menampilkan halaman login beserta informasi untuk bagian di bawahnya
    public function create(
        HariLayananService $hariLayanan,
        LayananHarianOperatorService $layananOperator,
    ) {
        $templates = TemplateSurat::with(['jenisSurat', 'fields'])
            ->where('is_active', true)
            ->whereHas('jenisSurat', fn($q) => $q->where('is_active', true))
            ->orderBy('nama')
            ->get();

        $layanan = [
            'jam_mulai'   => Pengaturan::ambil('jam_kerja_mulai', '08:00'),
            'jam_selesai' => Pengaturan::ambil('jam_kerja_selesai', '15:00'),
            'estimasi'    => Pengaturan::ambil('estimasi_proses_hari', 3),
        ];

        // Informasi layanan hari ini untuk halaman publik.
        // Angka kuota dibaca dari ringkasan operator supaya sama persis
        // dengan dashboard operator. Waktu memakai WITA karena
        // timezone aplikasi masih UTC.
        $sekarang = now('Asia/Makassar');
        $ringkasan = $layananOperator->ringkasanHariIni();
        $liburTerdekat = HariLibur::whereDate('tanggal', '>=', $sekarang)
            ->orderBy('tanggal')
            ->first();

        if ($ringkasan['status_kehadiran'] === 'izin') {
            $status = [
                'judul' => 'Operator izin',
                'keterangan' => trim(($ringkasan['catatan_izin'] ?? 'Layanan penerimaan surat tutup sementara.')
                    . ($ringkasan['izin_sampai']
                        ? ' Izin sampai ' . $ringkasan['izin_sampai']->locale('id')->translatedFormat('l, j F Y')
                        . ' (' . $ringkasan['jumlah_hari_izin'] . ' hari termasuk hari ini).'
                        : ' Izin hari ini saja.')),
                'warna' => 'danger',
            ];
        } elseif ($ringkasan['hari_libur']) {
            $status = [
                'judul' => 'Tutup — hari libur',
                'keterangan' => $liburTerdekat?->keterangan ?? 'Hari ini hari libur.',
                'warna' => 'secondary',
            ];
        } elseif ($ringkasan['akhir_pekan']) {
            $status = [
                'judul' => 'Tutup — akhir pekan',
                'keterangan' => 'Layanan surat buka Senin sampai Jumat.',
                'warna' => 'secondary',
            ];
        } elseif ($sekarang->format('H:i') < $layanan['jam_mulai']) {
            $status = [
                'judul' => 'Belum buka',
                'keterangan' => 'Layanan hari ini buka pukul ' . $layanan['jam_mulai'] . ' WITA.',
                'warna' => 'warning',
            ];
        } elseif ($ringkasan['melewati_jam_kerja']) {
            $status = [
                'judul' => 'Sudah tutup hari ini',
                'keterangan' => 'Jam layanan hari ini berakhir pukul ' . $layanan['jam_selesai'] . ' WITA.',
                'warna' => 'secondary',
            ];
        } elseif ($ringkasan['kuota'] <= 0) {
            $status = [
                'judul' => 'Antrian belum dibuka',
                'keterangan' => 'Kuota hari ini belum ditetapkan operator.',
                'warna' => 'warning',
            ];
        } elseif ($ringkasan['layanan']?->dibuka_at === null) {
            $status = [
                'judul' => 'Antrian belum dibuka',
                'keterangan' => 'Kuota hari ini ' . $ringkasan['kuota'] . ' pengajuan, antrian belum dibuka operator.',
                'warna' => 'warning',
            ];
        } else {
            $status = [
                'judul' => 'Layanan buka',
                'keterangan' => 'Antrian hari ini sudah dibuka operator.',
                'warna' => 'success',
            ];
        }

        $infoLayanan = [
            'status' => $status,
            'kuota' => $ringkasan['kuota'],
            'jumlah_dibuka' => $ringkasan['sudah_dibuka'],
            'sisa_kuota' => $ringkasan['sisa_kuota'],
            'libur_terdekat' => $liburTerdekat,
            'tanggal_antrian' => $hariLayanan->tanggalAntrianUntuk($sekarang),
        ];

        return view('auth.login', compact('templates', 'layanan', 'infoLayanan'));
    }

    // Memproses form login
    // Memproses form login
    public function store(Request $request)
    {
        // 1. Cek isian form
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // 2. Batas gagal login per email + IP.
        // Email lain dari IP kampus yang sama tidak ikut terkunci.
        $kunciBatas = 'login-gagal:' . sha1(
            Str::lower(trim($data['email'])) . '|' . $request->ip()
        );

        if (RateLimiter::tooManyAttempts($kunciBatas, 5)) {
            $detik = RateLimiter::availableIn($kunciBatas);

            return back()
                ->withErrors([
                    'email' => "Terlalu banyak percobaan masuk untuk email ini. Coba lagi dalam {$detik} detik.",
                ])
                ->onlyInput('email');
        }

        // 3. Cocokkan email + password, dan akun harus aktif
        if (! Auth::attempt($data + ['is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($kunciBatas, 60);

            return back()
                ->withErrors(['email' => 'Email atau password salah, atau akun tidak aktif.'])
                ->onlyInput('email');
        }

        // 4. Login berhasil: hapus hitungan gagal dan buat session baru
        RateLimiter::clear($kunciBatas);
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
