<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
use App\Models\Adhesion;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use App\Services\AdhesionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdhesionControllerTest extends TestCase
{
    use RefreshDatabase;

    private Organizacion $organizacion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
    }

    public function test_el_administrador_crea_una_adhesion_con_sus_unidades(): void
    {
        $administrador = $this->usuario(Rol::AdministradorOrganizacion);
        $respuesta = $this->actingAs($administrador)
            ->post('/adhesiones', $this->datos(['cantidad_unidades' => 10]));

        $adhesion = Adhesion::sole();
        $respuesta->assertRedirect(route('adhesiones.show', $adhesion))->assertSessionHas('exito');
        $this->assertSame($this->organizacion->id, $adhesion->organizacion_id);
        $this->assertSame($administrador->id, $adhesion->created_by);
        $this->assertSame(10, $adhesion->unidades()->count());
    }

    public static function datosInvalidos(): array
    {
        return [
            'sin motivo' => [['motivo' => ''], 'motivo'],
            'categoría fuera de la lista' => [['categoria' => 'inventada'], 'categoria'],
            'fecha fin igual a inicio' => [['fecha_inicio' => '2026-11-01 10:00', 'fecha_fin' => '2026-11-01 10:00'], 'fecha_fin'],
            'fecha fin anterior a inicio' => [['fecha_inicio' => '2026-11-02 10:00', 'fecha_fin' => '2026-11-01 10:00'], 'fecha_fin'],
            'sin fecha de inicio' => [['fecha_inicio' => ''], 'fecha_inicio'],
            'precio cero' => [['precio_unitario' => 0], 'precio_unitario'],
            'precio negativo' => [['precio_unitario' => -5000], 'precio_unitario'],
            'precio con decimales' => [['precio_unitario' => 1500.5], 'precio_unitario'],
            'cero unidades' => [['cantidad_unidades' => 0], 'cantidad_unidades'],
            'más de 300 unidades' => [['cantidad_unidades' => 301], 'cantidad_unidades'],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_rechaza_datos_invalidos(array $cambios, string $campo): void
    {
        $this->actingAs($this->usuario(Rol::AdministradorOrganizacion))
            ->post('/adhesiones', $this->datos($cambios))
            ->assertSessionHasErrors($campo);

        $this->assertSame(0, Adhesion::count());
    }

    #[DataProvider('cantidadesLimite')]
    public function test_acepta_las_cantidades_limite(int $cantidad): void
    {
        $this->actingAs($this->usuario(Rol::AdministradorOrganizacion))
            ->post('/adhesiones', $this->datos(['cantidad_unidades' => $cantidad]))
            ->assertSessionHasNoErrors();

        $this->assertSame($cantidad, Unidad::count());
    }

    public static function cantidadesLimite(): array
    {
        return ['una unidad' => [1], 'trescientas unidades' => [300]];
    }

    public function test_el_tesorero_ve_el_listado_y_el_detalle_pero_no_modifica(): void
    {
        $tesorero = $this->usuario(Rol::Tesorero);
        $adhesion = $this->crearAdhesion();

        $this->actingAs($tesorero)->get('/adhesiones')->assertOk()->assertSee('Viaje de estudios')->assertDontSee('Nueva adhesión');
        $this->actingAs($tesorero)->get("/adhesiones/{$adhesion->id}")->assertOk()->assertDontSee('Editar');
        $this->actingAs($tesorero)->get('/adhesiones/create')->assertForbidden();
        $this->actingAs($tesorero)->post('/adhesiones', $this->datos())->assertForbidden();
        $this->actingAs($tesorero)->get("/adhesiones/{$adhesion->id}/edit")->assertForbidden();
        $this->actingAs($tesorero)->put("/adhesiones/{$adhesion->id}", $this->datos())->assertForbidden();
        $this->actingAs($tesorero)->delete("/adhesiones/{$adhesion->id}")->assertForbidden();
    }

    public function test_el_listado_se_pagina_de_a_10(): void
    {
        $administrador = $this->usuario(Rol::AdministradorOrganizacion);
        Adhesion::factory()->count(11)->create(['organizacion_id' => $this->organizacion->id]);

        $this->actingAs($administrador)->get('/adhesiones')
            ->assertOk()
            ->assertViewHas('adhesiones', fn ($pagina) => $pagina->count() === 10 && $pagina->total() === 11)
            ->assertSee('Siguiente');
        $this->actingAs($administrador)->get('/adhesiones?page=2')
            ->assertViewHas('adhesiones', fn ($pagina) => $pagina->count() === 1);
    }

    public static function rolesSinAcceso(): array
    {
        return [
            'administrador de plataforma' => [Rol::AdministradorPlataforma],
            'encargado de retiro' => [Rol::EncargadoRetiro],
        ];
    }

    #[DataProvider('rolesSinAcceso')]
    public function test_otros_roles_reciben_403_en_todas_las_rutas(Rol $rol): void
    {
        $usuario = $this->usuario($rol);
        $adhesion = $this->crearAdhesion();

        $this->actingAs($usuario)->get('/adhesiones')->assertForbidden();
        $this->actingAs($usuario)->get("/adhesiones/{$adhesion->id}")->assertForbidden();
        $this->actingAs($usuario)->get('/adhesiones/create')->assertForbidden();
        $this->actingAs($usuario)->post('/adhesiones', $this->datos())->assertForbidden();
        $this->actingAs($usuario)->get("/adhesiones/{$adhesion->id}/edit")->assertForbidden();
        $this->actingAs($usuario)->put("/adhesiones/{$adhesion->id}", $this->datos())->assertForbidden();
        $this->actingAs($usuario)->delete("/adhesiones/{$adhesion->id}")->assertForbidden();

        $this->assertSame(1, Adhesion::count());
        $this->assertNotSoftDeleted($adhesion);
    }

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/adhesiones')->assertRedirect('/login');
    }

    public function test_el_detalle_muestra_el_precio_y_los_totales_por_estado(): void
    {
        $adhesion = $this->crearAdhesion();
        $adhesion->unidades()->where('numero', '<=', 2)->update(['estado' => EstadoUnidad::Vendida->value]);

        $this->actingAs($this->usuario(Rol::AdministradorOrganizacion))
            ->get("/adhesiones/{$adhesion->id}")
            ->assertOk()
            ->assertSee('Gs. 10.000')
            ->assertViewHas('totalesPorEstado', fn ($totales) => $totales['disponible'] === 3 && $totales['vendida'] === 2);
    }

    public function test_el_administrador_actualiza_una_adhesion_modificable(): void
    {
        $adhesion = $this->crearAdhesion();

        $this->actingAs($this->usuario(Rol::AdministradorOrganizacion))
            ->put("/adhesiones/{$adhesion->id}", $this->datos(['motivo' => 'Fiesta patronal', 'cantidad_unidades' => 7]))
            ->assertRedirect(route('adhesiones.show', $adhesion))
            ->assertSessionHas('exito');

        $this->assertSame('Fiesta patronal', $adhesion->fresh()->motivo);
        $this->assertSame(7, $adhesion->unidades()->count());
    }

    public function test_una_adhesion_bloqueada_no_se_edita_ni_elimina_y_muestra_el_mensaje(): void
    {
        $administrador = $this->usuario(Rol::AdministradorOrganizacion);
        $adhesion = $this->crearAdhesion();
        $adhesion->unidades()->where('numero', 1)->update(['estado' => EstadoUnidad::Vendida->value]);
        $mensaje = 'La adhesión no puede editarse ni eliminarse';

        $this->actingAs($administrador)->get("/adhesiones/{$adhesion->id}/edit")
            ->assertRedirect(route('adhesiones.show', $adhesion))->assertSessionHasErrors('adhesion');
        $this->actingAs($administrador)->put("/adhesiones/{$adhesion->id}", $this->datos(['motivo' => 'Otro']))
            ->assertSessionHasErrors('adhesion');
        $this->actingAs($administrador)->delete("/adhesiones/{$adhesion->id}")
            ->assertSessionHasErrors('adhesion');

        $this->assertSame('Viaje de estudios', $adhesion->fresh()->motivo);
        $this->assertNotSoftDeleted($adhesion);

        $this->followingRedirects()->actingAs($administrador)->delete("/adhesiones/{$adhesion->id}")->assertSee($mensaje);
        $this->actingAs($administrador)->get('/adhesiones')->assertSee('No modificable')->assertDontSee('Eliminar');
        $this->actingAs($administrador)->get("/adhesiones/{$adhesion->id}")->assertSee('no puede editarse ni eliminarse')->assertDontSee('Editar');
    }

    public function test_el_administrador_elimina_una_adhesion_modificable(): void
    {
        $adhesion = $this->crearAdhesion();

        $this->actingAs($this->usuario(Rol::AdministradorOrganizacion))
            ->delete("/adhesiones/{$adhesion->id}")
            ->assertRedirect(route('adhesiones.index'))
            ->assertSessionHas('exito');

        $this->assertSoftDeleted($adhesion);
    }

    public function test_no_se_accede_a_adhesiones_de_otra_organizacion(): void
    {
        $adhesion = $this->crearAdhesion();
        $otraOrganizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
        $ajeno = User::factory()->create(['rol' => Rol::AdministradorOrganizacion, 'organizacion_id' => $otraOrganizacion->id]);

        $this->actingAs($ajeno)->get('/adhesiones')->assertOk()->assertDontSee('Viaje de estudios');
        $this->actingAs($ajeno)->get("/adhesiones/{$adhesion->id}")->assertNotFound();
        $this->actingAs($ajeno)->get("/adhesiones/{$adhesion->id}/edit")->assertNotFound();
        $this->actingAs($ajeno)->put("/adhesiones/{$adhesion->id}", $this->datos(['motivo' => 'Ajeno']))->assertNotFound();
        $this->actingAs($ajeno)->delete("/adhesiones/{$adhesion->id}")->assertNotFound();
        $this->assertSame('Viaje de estudios', $adhesion->fresh()->motivo);
        $this->assertNotSoftDeleted($adhesion);
    }

    private function usuario(Rol $rol): User
    {
        return User::factory()->create([
            'rol' => $rol,
            'organizacion_id' => $rol === Rol::AdministradorPlataforma ? null : $this->organizacion->id,
        ]);
    }

    private function crearAdhesion(): Adhesion
    {
        return app(AdhesionService::class)->crear($this->datos() + ['organizacion_id' => $this->organizacion->id]);
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'motivo' => 'Viaje de estudios',
            'categoria' => 'por_definir',
            'fecha_inicio' => '2026-11-01 08:00',
            'fecha_fin' => '2026-11-30 20:00',
            'precio_unitario' => 10000,
            'cantidad_unidades' => 5,
        ], $cambios);
    }
}
