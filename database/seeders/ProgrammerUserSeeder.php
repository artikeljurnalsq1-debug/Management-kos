<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class ProgrammerUserSeeder extends Seeder
{
    /**
     * Akun teknis khusus tim pengembang (role: programmer).
     *
     * Fungsinya melihat menu "Kode Unik Registrasi" (kode undangan utk
     * calon owner/admin/tenant) supaya programmer bisa bantu owner membuat
     * kode registrasi. TIDAK punya akses data operasional kos.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'programmer@kos.test'],
            [
                'name' => 'Programmer',
                'password' => bcrypt('programmer123'),
                'role' => 'programmer',
            ]
        );
    }
}
