<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioPruebaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'vilchezn114@gmail.com'],
            [
                'name' => 'Victor Vilchez',
                'email' => 'vilchezn114@gmail.com',
                'password' => Hash::make('12345678'),
                'roles' => 'estudiante',
                'estado' => 'activo',
            ]
        );
    }
}
