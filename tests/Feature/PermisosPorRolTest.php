<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PermisosPorRolTest extends TestCase
{
    private const ROLES = [
        'Administrador/a', 'Coordinador/a', 'Coordinador/a L2',
        'Supervisor/a Calidad', 'Personal Farmacia', 'Colaborador/a',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // Se prueba solo el acceso: ninguna ruta llega a ejecutar su controlador.
        Route::aliasMiddleware('corta', CortaAntesDelControlador::class);
        foreach (Route::getRoutes() as $ruta) {
            $ruta->middleware('corta');
        }
    }

    private function usuario(string $rol, int $id = 9000, ?int $area = 4, int $legajo = 500): User
    {
        return (new User)->forceFill([
            'id' => $id, 'rol' => $rol, 'area_id' => $area, 'legajo' => $legajo, 'estado' => 'ACTIVO',
        ]);
    }

    private function assertEntran(array $permitidos, string $uri): void
    {
        foreach (self::ROLES as $rol) {
            $this->assertSame(
                in_array($rol, $permitidos, true) ? 299 : 403,
                $this->actingAs($this->usuario($rol))->get($uri)->getStatusCode(),
                "$rol en $uri"
            );
        }
    }

    public function test_cada_grupo_deja_entrar_solo_a_sus_roles(): void
    {
        $this->assertEntran(['Administrador/a'], '/rrhh/dashboard');
        $this->assertEntran(['Administrador/a'], '/log/listarLogTransaccional');
        $this->assertEntran(['Administrador/a', 'Coordinador/a', 'Coordinador/a L2'], '/rrhh/nomina');
        $this->assertEntran(['Administrador/a', 'Coordinador/a', 'Coordinador/a L2'], '/rrhh/cronograma/datos');
        $this->assertEntran(['Administrador/a', 'Coordinador/a L2'], '/rrhh/calendario-servicios');
        $this->assertEntran(['Administrador/a', 'Supervisor/a Calidad'], '/calidad/encuestasCalidad');
        $this->assertEntran(array_diff(self::ROLES, ['Colaborador/a']), '/administracion/compras/listar');
        $this->assertEntran(array_diff(self::ROLES, ['Colaborador/a']), '/administracion/copagos/cruce');
        $this->assertEntran([], '/administracion/movimientosView');
        $this->assertEntran(self::ROLES, '/rrhh/personal/miLegajo');
    }

    public function test_permisos_por_usuario_y_por_area(): void
    {
        foreach ([1, 2, 5, 6] as $id) {
            $this->assertTrue(Gate::forUser($this->usuario('Coordinador/a', $id))->allows('acceder-finanzas'));
        }
        $this->assertTrue(Gate::forUser($this->usuario('Colaborador/a', 49))->allows('acceder-compras'));
        $this->assertFalse(Gate::forUser($this->usuario('Colaborador/a', 49))->allows('acceder-cobranzas'));
        $this->assertTrue(Gate::forUser($this->usuario('Colaborador/a', 50))->allows('acceder-cobranzas'));
        $this->assertTrue(Gate::forUser($this->usuario('Coordinador/a', 9000, 1))->allows('acceder-links'));
        $this->assertFalse(Gate::forUser($this->usuario('Coordinador/a', 9000, 4))->allows('acceder-links'));
        $this->assertFalse(Gate::forUser($this->usuario('Colaborador/a', 9000, 1))->allows('acceder-links'));
    }

    public function test_un_colaborador_solo_accede_a_su_legajo(): void
    {
        $this->actingAs($this->usuario('Colaborador/a'));

        $this->assertSame(299, $this->get('/rrhh/personal/info/500')->getStatusCode());
        $this->assertSame(299, $this->get('/rrhh/personal/listarFamiliares?legajo=500')->getStatusCode());

        foreach ([
            '/rrhh/personal/info/501',
            '/rrhh/personal/info/501?legajo=500',
            '/rrhh/personal/listarFamiliares?legajo=501',
            '/rrhh/personal/listarFamiliares?legajo[]=500',
            '/rrhh/personal/listarFamiliares',
            '/rrhh/personal/cuentasBancarias?legajo=500',
        ] as $uri) {
            $this->assertSame(403, $this->get($uri)->getStatusCode(), $uri);
        }
    }

    public function test_toda_ruta_exige_sesion_salvo_las_publicas(): void
    {
        $publicas = '~^(/|ingresar|logout|forgotPassword|restaurarPassword|usuario|usuario/guardar|up|storage/.*|.*\{token\})$~';

        foreach (Route::getRoutes() as $ruta) {
            if (!preg_match($publicas, $ruta->uri())) {
                $this->assertContains('auth', $ruta->gatherMiddleware(), $ruta->uri());
            }
        }
    }
}

class CortaAntesDelControlador
{
    public function handle($request, $next)
    {
        return response('', 299);
    }
}
