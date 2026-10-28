<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use App\Services\BitacoraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\ComprasDePrueba;
use Tests\TestCase;

class BitacoraControllerTest extends TestCase
{
    use ComprasDePrueba;
    use RefreshDatabase;

    private Organizacion $organizacion;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
        $this->admin = $this->usuario(Rol::AdministradorOrganizacion, $this->organizacion);
    }

    public function test_solo_el_administrador_de_organizacion_ve_su_bitacora(): void
    {
        $this->actingAs($this->usuario(Rol::Tesorero, $this->organizacion))->get(route('bitacora.index'))->assertForbidden();
        $this->actingAs($this->usuario(Rol::EncargadoRetiro, $this->organizacion))->get(route('bitacora.index'))->assertForbidden();
        $this->actingAs($this->plataforma())->get(route('bitacora.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('bitacora.index'))->assertOk()->assertSee('Historial de la organización');
    }

    public function test_solo_el_administrador_de_plataforma_ve_la_bitacora_de_plataforma(): void
    {
        $this->actingAs($this->admin)->get(route('plataforma.bitacora'))->assertForbidden();
        $this->actingAs($this->usuario(Rol::Tesorero, $this->organizacion))->get(route('plataforma.bitacora'))->assertForbidden();
        $this->actingAs($this->plataforma())->get(route('plataforma.bitacora'))->assertOk();
    }

    public function test_no_hay_historial_publico(): void
    {
        $this->get(route('bitacora.index'))->assertRedirect(route('login'));
        $this->get(route('plataforma.bitacora'))->assertRedirect(route('login'));
    }

    public function test_la_organizacion_ve_solo_sus_registros(): void
    {
        $this->registrar('Evento propio', $this->organizacion->id);
        $this->registrar('Evento ajeno', Organizacion::factory()->create()->id);
        $this->registrar('Evento de plataforma', null);

        $this->actingAs($this->admin)->get(route('bitacora.index'))
            ->assertSee('Evento propio')
            ->assertDontSee('Evento ajeno')
            ->assertDontSee('Evento de plataforma');
    }

    public function test_el_administrador_de_otra_organizacion_no_ve_esos_registros(): void
    {
        $this->registrar('Evento de la primera', $this->organizacion->id);
        $otraOrganizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
        $otroAdmin = $this->usuario(Rol::AdministradorOrganizacion, $otraOrganizacion);

        $this->actingAs($otroAdmin)->get(route('bitacora.index'))
            ->assertOk()
            ->assertDontSee('Evento de la primera')
            ->assertSee('No hay registros para mostrar.');
    }

    public function test_la_plataforma_ve_solo_los_eventos_sin_organizacion(): void
    {
        $this->registrar('Evento propio', $this->organizacion->id);
        $this->registrar('Evento de plataforma', null);

        $this->actingAs($this->plataforma())->get(route('plataforma.bitacora'))
            ->assertSee('Evento de plataforma')
            ->assertDontSee('Evento propio');
    }

    public function test_muestra_el_usuario_o_adherente_sin_cuenta_y_los_datos(): void
    {
        $this->registrar('Sin cuenta', $this->organizacion->id, ['compra_id' => 7]);
        $this->actingAs($this->admin);
        $this->registrar('Con cuenta', $this->organizacion->id);

        $this->get(route('bitacora.index'))
            ->assertSee('Adherente (sin cuenta)')
            ->assertSee($this->admin->name)
            ->assertSee('Administrador')
            ->assertSee('&quot;compra_id&quot;: 7', false)
            ->assertDontSee('Editar')
            ->assertDontSee('Eliminar');
    }

    public function test_ordena_del_mas_nuevo_al_mas_antiguo_y_pagina_de_a_25(): void
    {
        Carbon::setTestNow('2026-10-20 10:00:00');
        $this->registrar('Primero', $this->organizacion->id);
        Carbon::setTestNow('2026-10-21 10:00:00');
        for ($i = 0; $i < 25; $i++) {
            $this->registrar('Reciente', $this->organizacion->id);
        }

        $this->actingAs($this->admin)->get(route('bitacora.index'))->assertSee('21/10/2026 10:00:00')->assertDontSee('Primero');
        $this->get(route('bitacora.index', ['page' => 2]))->assertSee('Primero')->assertSee('20/10/2026 10:00:00');
    }

    public function test_filtra_por_accion_fechas_y_adhesion(): void
    {
        Carbon::setTestNow('2026-10-20 10:00:00');
        $this->registrar('Viejo', $this->organizacion->id);
        Carbon::setTestNow('2026-10-25 10:00:00');
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->registrar('Otro', $this->organizacion->id, accion: AccionBitacora::CompraAnulada);
        $this->actingAs($this->admin);

        $this->get(route('bitacora.index', ['accion' => 'compra_anulada']))->assertSee('Otro')->assertDontSee('Viejo');
        $this->get(route('bitacora.index', ['desde' => '2026-10-19', 'hasta' => '2026-10-20']))->assertSee('Viejo')->assertDontSee('Otro');
        $this->get(route('bitacora.index', ['adhesion' => $adhesion->id]))
            ->assertSee("Adhesión #{$adhesion->id} creada")
            ->assertDontSee('Viejo')
            ->assertDontSee('Otro');
    }

    public function test_filtra_por_usuario_y_con_filtros_combinados(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $tesorero = $this->usuario(Rol::Tesorero, $this->organizacion);

        Carbon::setTestNow('2026-10-20 10:00:00');
        $this->actingAs($tesorero);
        $this->registrar('Anulada vieja', $this->organizacion->id, accion: AccionBitacora::CompraAnulada, adhesionId: $adhesion->id);
        Carbon::setTestNow('2026-10-25 10:00:00');
        $this->registrar('Anulada nueva', $this->organizacion->id, accion: AccionBitacora::CompraAnulada, adhesionId: $adhesion->id);
        $this->registrar('Extraordinaria', $this->organizacion->id, accion: AccionBitacora::UnidadExtraordinariaRegistrada, adhesionId: $adhesion->id);
        $this->registrar('Sin adhesión', $this->organizacion->id, accion: AccionBitacora::CompraAnulada);
        $this->actingAs($this->admin);
        $this->registrar('Del administrador', $this->organizacion->id, accion: AccionBitacora::CompraAnulada, adhesionId: $adhesion->id);

        $this->get(route('bitacora.index', ['usuario' => $tesorero->id]))
            ->assertSee('Anulada vieja')->assertSee('Extraordinaria')->assertDontSee('Del administrador')
            ->assertDontSee("Adhesión #{$adhesion->id} creada");

        $this->get(route('bitacora.index', [
            'accion' => 'compra_anulada', 'usuario' => $tesorero->id, 'adhesion' => $adhesion->id,
            'desde' => '2026-10-25', 'hasta' => '2026-10-25',
        ]))
            ->assertSee('Anulada nueva')
            ->assertDontSee('Anulada vieja')
            ->assertDontSee('Extraordinaria')
            ->assertDontSee('Sin adhesión')
            ->assertDontSee('Del administrador');
    }

    public function test_la_fecha_hasta_incluye_todo_ese_dia(): void
    {
        Carbon::setTestNow('2026-10-20 23:59:59');
        $this->registrar('Al final del día', $this->organizacion->id);
        Carbon::setTestNow('2026-10-21 00:00:00');
        $this->registrar('Día siguiente', $this->organizacion->id);

        $this->actingAs($this->admin)->get(route('bitacora.index', ['hasta' => '2026-10-20']))
            ->assertSee('Al final del día')
            ->assertDontSee('Día siguiente');
    }

    public function test_no_acepta_adhesiones_ni_usuarios_de_otra_organizacion_como_filtro(): void
    {
        $otra = Organizacion::factory()->create(['estado' => 'aprobada']);
        $adhesionAjena = $this->adhesion($otra->id);
        $usuarioAjeno = $this->usuario(Rol::Tesorero, $otra);
        $this->actingAs($usuarioAjeno);
        $this->registrar('Evento ajeno', $otra->id, adhesionId: $adhesionAjena->id);

        $this->actingAs($this->admin)->get(route('bitacora.index', ['adhesion' => $adhesionAjena->id]))->assertSessionHasErrors('adhesion');
        $this->actingAs($this->admin)->get(route('bitacora.index', ['usuario' => $usuarioAjeno->id]))->assertSessionHasErrors('usuario');
        $this->actingAs($this->admin)->get(route('bitacora.index'))
            ->assertDontSee('Evento ajeno')
            ->assertDontSee($usuarioAjeno->name);
    }

    public function test_la_plataforma_filtra_solo_por_usuarios_de_sus_eventos(): void
    {
        $plataforma = $this->plataforma();
        $this->actingAs($plataforma);
        $this->registrar('Aprobada', null, accion: AccionBitacora::SolicitudAprobada);
        $this->actingAs($this->admin);
        $this->registrar('De la organización', $this->organizacion->id);

        $this->actingAs($plataforma)->get(route('plataforma.bitacora', ['usuario' => $plataforma->id]))
            ->assertOk()
            ->assertSee('Aprobada')
            ->assertDontSee('id="adhesion"', false)
            ->assertDontSee('<option value="'.$this->admin->id.'"', false);
        $this->actingAs($plataforma)->get(route('plataforma.bitacora', ['usuario' => $this->admin->id]))->assertSessionHasErrors('usuario');
    }

    public function test_muestra_la_adhesion_del_registro(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id, ['motivo' => 'Kermés patronal']);

        $this->actingAs($this->admin)->get(route('bitacora.index'))->assertSee('Kermés patronal');
    }

    public function test_la_vista_no_muestra_datos_personales(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $compra = $this->comprar($adhesion, [1]);
        $this->actingAs($this->usuario(Rol::Tesorero, $this->organizacion));
        $this->anular($compra);
        $this->registrar('Forzado', $this->organizacion->id, [
            'nombre' => 'Ana Pérez', 'telefono' => '0981000000', 'correo' => 'ana@example.com',
            'email' => 'ana@example.com',
        ]);

        // Ningún servicio guarda la IP: la de las peticiones de prueba no debe aparecer.
        $this->actingAs($this->admin)->get(route('bitacora.index'))
            ->assertOk()
            ->assertDontSee('127.0.0.1')
            ->assertSee("Compra #{$compra->id} confirmada", false)
            ->assertDontSee('Ana Pérez')
            ->assertDontSee('0981000000')
            ->assertDontSee('ana@example.com')
            ->assertDontSee(basename($compra->comprobante));
    }

    public function test_rechaza_filtros_invalidos(): void
    {
        $this->actingAs($this->admin)
            ->get(route('bitacora.index', ['accion' => 'inventada', 'desde' => '2026-10-25', 'hasta' => '2026-10-20']))
            ->assertSessionHasErrors(['accion', 'hasta']);
    }

    public function test_el_detalle_de_la_adhesion_enlaza_a_su_historial(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);

        $this->actingAs($this->admin)->get(route('adhesiones.show', $adhesion))
            ->assertSee(route('bitacora.index', ['adhesion' => $adhesion->id]), false);
    }

    public function test_el_menu_muestra_historial_a_los_roles_que_lo_ven(): void
    {
        $this->actingAs($this->admin)->get(route('panel'))->assertSee(route('bitacora.index'), false);
        $this->actingAs($this->plataforma())->get(route('panel'))->assertSee(route('plataforma.bitacora'), false);
        $this->actingAs($this->usuario(Rol::Tesorero, $this->organizacion))->get(route('panel'))->assertDontSee('Historial');
    }

    private function registrar(string $descripcion, ?int $organizacionId, array $datos = [], AccionBitacora $accion = AccionBitacora::AdhesionCreada, ?int $adhesionId = null): void
    {
        app(BitacoraService::class)->registrar($accion, $descripcion, organizacionId: $organizacionId, adhesionId: $adhesionId, datos: $datos);
    }

    private function usuario(Rol $rol, Organizacion $organizacion): User
    {
        return User::factory()->create(['organizacion_id' => $organizacion->id, 'rol' => $rol]);
    }

    private function plataforma(): User
    {
        return User::factory()->create(['rol' => Rol::AdministradorPlataforma]);
    }
}
