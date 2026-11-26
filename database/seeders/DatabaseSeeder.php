<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ResetPasswordsSeeder::class,
            InitialDataSeeder::class,
            DocumentosCatalogoSeeder::class,
            EstudiantesExtraSeeder::class,
            UsuarioPruebaSeeder::class,
            EfsrtModularSeeder::class,
        ]);
    }
}
