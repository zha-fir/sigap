<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfilController extends Controller
{
    private function mahasiswa()
    {
        $mahasiswa = auth()->user()->mahasiswa;
        abort_if(! $mahasiswa, 403);

        return $mahasiswa;
    }

    public function edit()
    {
        return view('mahasiswa.profil.edit', [
            'user' => auth()->user(),
            'mahasiswa' => $this->mahasiswa()->load('programStudi'),
        ]);
    }

    public function update(Request $request)
    {
        $mahasiswa = $this->mahasiswa();
        $user = auth()->user();

        $data = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'no_hp' => ['nullable', 'string', 'max:20'],
                'password_lama' => ['required_with:password', 'nullable', 'current_password'],
                'password' => ['nullable', 'min:8', 'confirmed'],
            ],
            [
                'required' => ':attribute wajib diisi.',
                'required_with' => ':attribute wajib diisi untuk mengganti password.',
                'max' => ':attribute maksimal :max karakter.',
                'min' => ':attribute minimal :min karakter.',
                'confirmed' => 'Konfirmasi :attribute tidak sama.',
                'current_password' => ':attribute salah.',
            ],
            [
                'name' => 'Nama',
                'no_hp' => 'No. HP',
                'password_lama' => 'Password lama',
                'password' => 'Password baru',
            ]
        );

        DB::transaction(function () use ($user, $mahasiswa, $data) {
            $user->name = $data['name'];

            // Password hanya diganti kalau diisi
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();
            $mahasiswa->update(['no_hp' => $data['no_hp'] ?? null]);
        });

        return redirect()
            ->route('mahasiswa.profil.edit')
            ->with('success', 'Profil berhasil diperbarui.');
    }
}