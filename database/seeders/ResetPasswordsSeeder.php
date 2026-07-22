<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ResetPasswordsSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['email' => 'admin@test.com', 'name' => 'Administrador Test', 'roles' => 'admin'],
            ['email' => 'supervisor@test.com', 'name' => 'Supervisor Test', 'roles' => 'supervisor'],
            ['email' => 'estudiante@test.com', 'name' => 'Estudiante Test', 'roles' => 'estudiante'],
        ];
        foreach ($users as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                ['name' => $u['name'], 'password' => Hash::make('1234567'), 'roles' => $u['roles'], 'estado' => 'activo']
            );
        }
    }
}
