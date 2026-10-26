<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use Database\Seeders\DesarrolloSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DesarrolloSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_los_usuarios_y_organizaciones_de_desarrollo(): void
    {
        (new DesarrolloSeeder)->run();

        $this->assertSame(2, Organizacion::where('estado', 'aprobada')->count());

        $admin = User::where('email', 'admin@example.test')->first();
        $this->assertSame(Rol::AdministradorPlataforma, $admin->rol);
        $this->assertNull($admin->organizacion_id);
        $this->assertTrue(Hash::check('contrasena-de-prueba', $admin->password));

        $organizacionA = Organizacion::where('nombre', 'Organización de ejemplo A')->first();
        $this->assertEqualsCanonicalizing(
            [Rol::AdministradorOrganizacion, Rol::Tesorero, Rol::EncargadoRetiro],
            $organizacionA->users->pluck('rol')->all(),
        );

        $organizacionB = Organizacion::where('nombre', 'Organización de ejemplo B')->first();
        $this->assertSame([Rol::AdministradorOrganizacion], $organizacionB->users->pluck('rol')->all());

        $this->assertSame(0, User::where('email', 'not like', '%@example.test')->count());
    }

    public function test_se_puede_ejecutar_varias_veces_sin_duplicar(): void
    {
        (new DesarrolloSeeder)->run();
        (new DesarrolloSeeder)->run();

        $this->assertSame(5, User::count());
        $this->assertSame(2, Organizacion::count());
    }

    public function test_no_crea_datos_fuera_de_local_y_testing(): void
    {
        $this->app['env'] = 'production';

        (new DesarrolloSeeder)->run();

        $this->assertSame(0, User::count());
        $this->assertSame(0, Organizacion::count());
    }
}
