<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Pejabat;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\RoleUser;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->buatAkun('admin@example.com', 'SIGAP_ADMIN_PASSWORD', [
            'name' => 'Super Admin',
            'role' => RoleUser::SuperAdmin,
        ]);

        $this->buatAkun('operator@example.com', 'SIGAP_OPERATOR_PASSWORD', [
            'name' => 'Operator Jurusan',
            'role' => RoleUser::Operator,
        ]);

        $kajur = $this->buatAkun('kajur@example.com', 'SIGAP_KAJUR_PASSWORD', [
            'name' => 'Indhitya R. Padiku., S.Kom., M.Kom, MCE',
            'role' => RoleUser::Kajur,
        ]);

        Pejabat::updateOrCreate(
            ['user_id' => $kajur->id],
            [
                'nama'    => $kajur->name,
                'nip'     => '198903162019032013',
                'jabatan' => 'Ketua Jurusan',
            ]
        );

        $mhs = $this->buatAkun('mahasiswa@example.com', 'SIGAP_MAHASISWA_PASSWORD', [
            'name' => 'Mahasiswa Demo',
            'role' => RoleUser::Mahasiswa,
        ]);

        Mahasiswa::updateOrCreate(
            ['user_id' => $mhs->id],
            ['nim' => '000000001', 'program_studi_id' => ProgramStudi::first()->id, 'angkatan' => '2022']
        );
    }

    /**
     * Buat akun seeder hanya bila belum ada.
     * Akun yang sudah ada tidak diubah sama sekali, jadi password yang
     * sudah diganti dan akun yang sengaja dinonaktifkan tetap aman
     * bila seeder dijalankan lagi.
     */
    private function buatAkun(string $email, string $variabelEnv, array $atribut): User
    {
        $akun = User::where('email', $email)->first();

        if ($akun) {
            return $akun;
        }

        $password = env($variabelEnv);

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException(
                "Variabel {$variabelEnv} belum diisi di .env. "
                . "Isi password awal untuk akun {$email} sebelum menjalankan seeder."
            );
        }

        return User::create([
            'name'      => $atribut['name'],
            'email'     => $email,
            'password'  => $password,
            'role'      => $atribut['role'],
            'is_active' => true,
        ]);
    }
}