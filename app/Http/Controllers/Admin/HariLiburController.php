<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HariLibur;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HariLiburController extends Controller
{
    // Daftar hari libur, yang terdekat di atas
    public function index()
    {
        $hariLiburs = HariLibur::orderBy('tanggal')->paginate(15);

        return view('admin.hari_libur.index', compact('hariLiburs'));
    }

    // Form tambah
    public function create()
    {
        return view('admin.hari_libur.create');
    }

    // Simpan data baru
    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal'    => ['required', 'date', 'unique:hari_liburs,tanggal'],
            'keterangan' => ['required', 'string', 'max:255'],
        ]);

        HariLibur::create($data);

        return redirect()->route('admin.hari-libur.index')
            ->with('success', 'Hari libur berhasil ditambahkan.');
    }

    // Form ubah
    public function edit(HariLibur $hariLibur)
    {
        return view('admin.hari_libur.edit', compact('hariLibur'));
    }

    // Simpan perubahan
    public function update(Request $request, HariLibur $hariLibur)
    {
        $data = $request->validate([
            'tanggal'    => ['required', 'date', Rule::unique('hari_liburs', 'tanggal')->ignore($hariLibur->id)],
            'keterangan' => ['required', 'string', 'max:255'],
        ]);

        $hariLibur->update($data);

        return redirect()->route('admin.hari-libur.index')
            ->with('success', 'Hari libur berhasil diperbarui.');
    }

    // Hapus
    public function destroy(HariLibur $hariLibur)
    {
        $hariLibur->delete();

        return redirect()->route('admin.hari-libur.index')
            ->with('success', 'Hari libur berhasil dihapus.');
    }
}