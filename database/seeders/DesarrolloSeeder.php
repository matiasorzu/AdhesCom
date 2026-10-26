<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Datos de desarrollo. Usa firstOrCreate para poder ejecutarse varias veces.
 */
class DesarrolloSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DesarrolloSeeder solo corre en los entornos local y testing.');

            return;
        }

        $password = env('SEED_PASSWORD');

        if (empty($password)) {
            throw new RuntimeException('Definí SEED_PASSWORD en el archivo .env para ejecutar DesarrolloSeeder.');
        }

        $this->usuario('admin@example.test', 'Administrador de plataforma', Rol::AdministradorPlataforma, null, $password);

        $organizacionA = Organizacion::firstOrCreate(['nombre' => 'Organización de ejemplo A'], ['estado' => 'aprobada']);
        $this->usuario('admin.a@example.test', 'Administrador A', Rol::AdministradorOrganizacion, $organizacionA, $password);
        $this->usuario('tesorero.a@example.test', 'Tesorero A', Rol::Tesorero, $organizacionA, $password);
        $this->usuario('retiro.a@example.test', 'Encargado de retiro A', Rol::EncargadoRetiro, $organizacionA, $password);

        // Segunda organización para probar el aislamiento entre organizaciones.
        $organizacionB = Organizacion::firstOrCreate(['nombre' => 'Organización de ejemplo B'], ['estado' => 'aprobada']);
        $this->usuario('admin.b@example.test', 'Administrador B', Rol::AdministradorOrganizacion, $organizacionB, $password);
    }

    private function usuario(string $email, string $nombre, Rol $rol, ?Organizacion $organizacion, string $password): void
    {
        User::firstOrCreate(['email' => $email], [
            'name' => $nombre,
            'password' => $password,
            'rol' => $rol,
            'organizacion_id' => $organizacion?->id,
        ]);
    }
}
