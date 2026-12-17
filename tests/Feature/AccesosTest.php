<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AccesoLegajos;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Quién puede entrar a cada ruta. Base SQLite en memoria: no toca MySQL. */
class AccesosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'session.driver' => 'array',
            'auth_central.habilitado' => false,
            'accesos.finanzas' => [5],
            'accesos.compras_autorizar' => [5, 49],
            'accesos.compras_gerencia' => [5],
            'accesos.autogestion_usuarios' => false,
        ]);
        DB::purge();
        $this->withoutMiddleware(ValidateCsrfToken::class);

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            foreach (['name', 'username', 'password', 'rol', 'estado'] as $c) $t->string($c)->nullable();
            $t->integer('legajo')->nullable();
            $t->integer('area_id')->nullable();
            $t->timestamps();
        });
        Schema::create('empleados', function (Blueprint $t) {
            $t->integer('LEGAJO');
            $t->integer('ID_AREA');
            $t->string('DNI')->nullable();
            $t->string('ESTADO')->nullable();
        });
        Schema::create('vinculosxpersonal', function (Blueprint $t) {
            $t->id();
            $t->integer('id_personal');
            $t->integer('legajo')->nullable();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('vinculos_dependencia', function (Blueprint $t) {
            $t->id();
            $t->integer('id_vinculo');
            $t->date('fecha_hasta')->nullable();
        });
        Schema::create('puestosxtramos', function (Blueprint $t) {
            $t->id();
            $t->integer('id_tramo');
            $t->integer('id_area')->nullable();
            $t->date('fecha_hasta')->nullable();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('novedadxempleados', function (Blueprint $t) {
            $t->integer('ID_NXE');
            $t->integer('LEGAJO');
        });
        Schema::create('comprobantesxnovedad', function (Blueprint $t) {
            $t->integer('id_comprobante');
            $t->integer('id_novedad');
        });
        Schema::create('alertas_usuario', function (Blueprint $t) {
            $t->id();
            $t->integer('usuario_destino');
            $t->integer('leida')->default(0);
        });

        // legajo 100 → área 3 · legajo 200 → área 4 (antes en la 3) · legajo 300 → solo en la tabla vieja, área 3
        DB::table('vinculosxpersonal')->insert([['id' => 1, 'id_personal' => 11, 'legajo' => 100], ['id' => 2, 'id_personal' => 22, 'legajo' => 200]]);
        DB::table('vinculos_dependencia')->insert([['id' => 1, 'id_vinculo' => 1], ['id' => 2, 'id_vinculo' => 2]]);
        DB::table('puestosxtramos')->insert([
            ['id' => 1, 'id_tramo' => 1, 'id_area' => 3, 'fecha_hasta' => null],
            ['id' => 2, 'id_tramo' => 2, 'id_area' => 3, 'fecha_hasta' => '2026-01-31'],
            ['id' => 3, 'id_tramo' => 2, 'id_area' => 4, 'fecha_hasta' => null],
        ]);
        DB::table('empleados')->insert(['LEGAJO' => 300, 'ID_AREA' => 3, 'DNI' => '30111222', 'ESTADO' => 'ACTIVO']);
        DB::table('novedadxempleados')->insert([['ID_NXE' => 1, 'LEGAJO' => 100], ['ID_NXE' => 2, 'LEGAJO' => 200]]);
        DB::table('comprobantesxnovedad')->insert([['id_comprobante' => 1, 'id_novedad' => 1], ['id_comprobante' => 2, 'id_novedad' => 2]]);
    }

    private function usuario(string $rol, array $datos = []): User
    {
        $user = (new User)->forceFill($datos + [
            'id' => 900, 'name' => 'Prueba', 'rol' => $rol, 'estado' => 'ACTIVO', 'legajo' => 100, 'area_id' => 3,
        ]);
        $user->exists = true;

        return $user;
    }

    public static function rutasSinSesion(): array
    {
        return array_map(fn ($r) => explode(' ', $r), [
            'GET /log/listarLogTransaccional', 'GET /cumpleannios', 'GET /notificaciones/ver/1', 'GET /eventosProgramados/lista',
            'POST /notificaciones/borrar', 'POST /calendario/agendarEvento', 'POST /eventosProgramados/eliminar',
            'POST /alertas/leida', 'POST /alertas/marcarLeidaMasivo', 'POST /rrhh/usuarios/actualizar',
        ]);
    }

    #[DataProvider('rutasSinSesion')]
    public function test_sin_sesion_no_se_accede(string $metodo, string $ruta): void
    {
        $this->json($metodo, $ruta)->assertUnauthorized();
    }

    public static function rutasVedadasAlColaborador(): array
    {
        return array_map(fn ($r) => explode(' ', $r), [
            'POST /rrhh/usuarios/actualizar', 'POST /rrhh/usuarios/crear', 'POST /rrhh/usuarios/baja', 'GET /rrhh/usuarios/listar', 'GET /rrhh/usuarios/obtener/100',
            'GET /log/listarLogTransaccional', 'POST /notificaciones/borrar', 'GET /rrhh/personal/cuentasBancarias', 'POST /rrhh/cuentas/crear',
            'POST /rrhh/cuentas/actualizar', 'POST /rrhh/cuentas/eliminar', 'POST /rrhh/personal/aprobarSolicitud', 'POST /rrhh/personal/depositarAdelantos',
            'POST /rrhh/registrarPrestamo', 'POST /rrhh/novedades/registrar', 'POST /rrhh/novedades/registrar-masivo', 'POST /rrhh/novedades/anular',
            'POST /rrhh/novedades/liquidarNovedades', 'POST /rrhh/personal/baja/100', 'POST /rrhh/personal/alta', 'GET /rrhh/personal/exportarListaColab',
            'POST /rrhh/areas/crear', 'DELETE /rrhh/cronoPeriodo/2026-12', 'GET /rrhh/zkteco/sincronizar', 'GET /rrhh/dashboard/totalAdelantosSueldos',
            'GET /administracion/movimientos/data', 'POST /administracion/movimientos/1/eliminar', 'POST /administracion/saldos-cuenta/guardar',
            'POST /administracion/conciliacion/pagos/confirmar', 'GET /administracion/copagos/cruce', 'POST /administracion/compras/guardar',
            'POST /administracion/compras/aprobar', 'POST /administracion/links/eliminarLinkImportacion', 'POST /calidad/encuestas/importar', 'GET /configuracion/roles/lista',
        ]);
    }

    #[DataProvider('rutasVedadasAlColaborador')]
    public function test_colaborador_no_accede(string $metodo, string $ruta): void
    {
        $this->actingAs($this->usuario('Colaborador/a'))->json($metodo, $ruta, ['legajo' => 100])->assertForbidden();
    }

    public function test_un_colaborador_no_puede_cambiar_su_rol(): void
    {
        DB::table('users')->insert(['id' => 900, 'legajo' => 100, 'rol' => 'Colaborador/a', 'estado' => 'ACTIVO']);
        $this->actingAs($this->usuario('Colaborador/a'))
            ->postJson('/rrhh/usuarios/actualizar', ['legajo' => 100, 'name' => 'X', 'rol' => 'Administrador/a', 'area' => 3])
            ->assertForbidden();
        $this->assertSame('Colaborador/a', DB::table('users')->value('rol'));
    }

    public function test_administracion_edita_usuarios_y_no_recibe_el_hash(): void
    {
        DB::table('users')->insert(['id' => 7, 'name' => 'Ana', 'username' => '200', 'password' => 'hash', 'legajo' => 200, 'rol' => 'Colaborador/a', 'area_id' => 4, 'estado' => 'ACTIVO']);
        $admin = $this->usuario('Administrador/a');

        $this->actingAs($admin)->getJson('/rrhh/usuarios/obtener/200')->assertOk()->assertJsonMissingPath('password')->assertJson(['username' => '200', 'area_id' => 4]);
        $this->actingAs($admin)->postJson('/rrhh/usuarios/actualizar', ['legajo' => 200, 'name' => 'Ana', 'rol' => 'Coordinador/a', 'area' => 4])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('Coordinador/a', DB::table('users')->value('rol'));
        $this->assertSame('hash', DB::table('users')->value('password'));
        $this->actingAs($admin)->postJson('/rrhh/usuarios/actualizar', ['legajo' => 200, 'name' => 'Ana', 'rol' => 'Inventado', 'area' => 4])->assertUnprocessable();
    }

    public function test_la_ruta_que_editaba_cualquier_columna_ya_no_existe(): void
    {
        $this->assertContains($this->actingAs($this->usuario('Administrador/a'))->putJson('/rrhh/personal/100', ['DNI' => '1'])->status(), [404, 405]);
    }

    public function test_alcance_sobre_legajos(): void
    {
        $coordinador = $this->usuario('Coordinador/a', ['legajo' => 900]);
        $colaborador = $this->usuario('Colaborador/a');

        $casos = [
            [$coordinador, 'legajo', 100, true], [$coordinador, 'legajo', 200, false], [$coordinador, 'legajo', 300, true], [$coordinador, 'legajo', 999, false],
            [$coordinador, 'personal', 11, true], [$coordinador, 'personal', 22, false], [$coordinador, 'tramo', 1, true], [$coordinador, 'tramo', 2, false],
            [$coordinador, 'puesto', 1, true], [$coordinador, 'puesto', 3, false], [$coordinador, 'novedad', 1, true], [$coordinador, 'novedad', 2, false],
            [$coordinador, 'comprobante', 1, true], [$coordinador, 'comprobante', 2, false], [$coordinador, 'legajo', null, false], [$coordinador, 'legajo', [100], false],
            [$colaborador, 'legajo', 100, true], [$colaborador, 'legajo', 300, false], [$colaborador, 'comprobante', 1, true], [$colaborador, 'comprobante', 2, false],
            [$this->usuario('Coordinador/a L2'), 'legajo', 200, true], [$this->usuario('Administrador/a'), 'legajo', 200, true],
            [$this->usuario('Administrador/a', ['estado' => 'DE BAJA']), 'legajo', 200, false], [null, 'legajo', 100, false],
        ];

        foreach ($casos as $i => [$user, $tipo, $valor, $esperado]) {
            $this->assertSame($esperado, AccesoLegajos::puede($user, $tipo, $valor), "caso {$i}: {$tipo}");
        }
    }

    public function test_coordinador_opera_solo_sobre_su_area(): void
    {
        $c = $this->usuario('Coordinador/a', ['legajo' => 900]);
        $permitidas = [['GET', '/rrhh/personal/info/100', []], ['POST', '/rrhh/novedades/registrar', ['legajo' => 100]], ['POST', '/rrhh/novedades/anular', ['idRegistro' => 1]], ['GET', '/rrhh/personal/listarPuestosLegajo/11', []], ['GET', '/rrhh/legajo/prestamos?legajo=100', []]];
        $vedadas = [['GET', '/rrhh/personal/info/200', []], ['POST', '/rrhh/novedades/registrar', ['legajo' => 200]], ['POST', '/rrhh/novedades/anular', ['idRegistro' => 2]], ['GET', '/rrhh/personal/listarPuestosLegajo/22', []], ['GET', '/rrhh/legajo/prestamos?legajo=200', []], ['GET', '/rrhh/comprobantes/2/ver', []]];

        foreach ($permitidas as [$m, $u, $d]) $this->assertNotSame(403, $this->actingAs($c)->json($m, $u, $d)->status(), $u);
        foreach ($vedadas as [$m, $u, $d]) $this->assertSame(403, $this->actingAs($c)->json($m, $u, $d)->status(), $u);

        $fila = ['idNovedad' => 1, 'fechaDesde' => '2026-12-01', 'fechaHasta' => '2026-12-01', 'valor' => 1];
        $this->actingAs($c)->postJson('/rrhh/novedades/registrar-masivo', ['detalle' => [$fila + ['legajo' => 100], $fila + ['legajo' => 200]]])->assertForbidden();
    }

    public function test_el_colaborador_conserva_lo_propio(): void
    {
        $u = $this->usuario('Colaborador/a');
        foreach ([['GET', '/rrhh/personal/info/100'], ['POST', '/rrhh/solicitudes/registrar'], ['GET', '/rrhh/personal/listarFamiliares?legajo=100'], ['GET', '/rrhh/novedades/verDetalleRegistroNovedad/1'], ['GET', '/rrhh/personal/100/req-alimenticios'], ['POST', '/rrhh/actualizarMiLegajo'], ['GET', '/rrhh/personal/listarSolicitudes'], ['GET', '/rrhh/areas/lista']] as [$m, $r]) {
            $this->assertNotSame(403, $this->actingAs($u)->json($m, $r, ['legajo' => 100])->status(), $r);
        }
        $this->actingAs($u)->postJson('/rrhh/solicitudes/registrar', ['legajo' => 200])->assertForbidden();
    }

    public function test_finanzas_y_compras_dependen_de_la_configuracion(): void
    {
        $gerente = $this->usuario('Administrador/a', ['id' => 5]);
        $autoriza = $this->usuario('Coordinador/a', ['id' => 49]);
        $otro = $this->usuario('Administrador/a', ['id' => 77]);

        $this->assertTrue($gerente->can('finanzas'));
        $this->assertFalse($otro->can('finanzas'));
        $this->assertTrue($autoriza->can('compras-autorizar'));
        $this->assertFalse($autoriza->can('compras-gerencia'));
        $this->assertTrue($autoriza->can('compras'));
        $this->actingAs($otro)->getJson('/administracion/movimientos/data')->assertForbidden();
        $this->assertNotSame(403, $this->actingAs($gerente)->getJson('/administracion/movimientos/data')->status());
    }

    /** Con las listas de producción, cada usuario puntual conserva lo que ve en el menú de producción. */
    public function test_accesos_puntuales_de_produccion(): void
    {
        config([
            'accesos.finanzas' => [1, 2, 5, 6, 46, 134],
            'accesos.movimientos' => [1, 2, 5, 6, 46, 134, 224],
            'accesos.conciliaciones' => [1, 2, 5, 6, 46, 49, 134, 224],
            'accesos.cobranzas' => [1, 2, 5, 6, 224],
            'accesos.compras_catalogo' => [1, 2, 5, 6, 15, 49],
            'accesos.marcaciones' => [120],
            'accesos.votaciones' => [217],
        ]);
        $rutas = [
            'finanzas'         => '/administracion/posicion/data',
            'movimientos'      => '/administracion/movimientos/data',
            'conciliaciones'   => '/administracion/conciliacion/data',
            'cobranzas'        => '/administracion/copagos/cruce',
            'compras-catalogo' => '/administracion/productosProveedoresView',
            'marcaciones'      => '/rrhh/medicos/obtenerMedicos',
            'ver-votaciones'   => '/rrhh/obtenerRespuestas',
        ];
        $esperado = [
            6   => ['finanzas', 'movimientos', 'conciliaciones', 'cobranzas', 'compras-catalogo'],
            15  => ['compras-catalogo'],
            46  => ['finanzas', 'movimientos', 'conciliaciones'],
            49  => ['conciliaciones', 'compras-catalogo'],
            120 => ['marcaciones'],
            134 => ['finanzas', 'movimientos', 'conciliaciones'],
            217 => ['ver-votaciones'],
            224 => ['movimientos', 'conciliaciones', 'cobranzas'],
            999 => [],
        ];

        foreach ($esperado as $id => $permisos) {
            $u = $this->usuario('Coordinador/a', ['id' => $id]);
            foreach ($rutas as $permiso => $ruta) {
                $entra = $this->actingAs($u)->getJson($ruta)->status() !== 403;
                $this->assertSame(in_array($permiso, $permisos, true), $entra, "usuario {$id}: {$permiso}");
            }
        }

        // Importar extractos se usa desde Conciliaciones; el usuario contable entra solo a pedidos de compras
        $this->assertNotSame(403, $this->actingAs($this->usuario('Coordinador/a', ['id' => 49]))->postJson('/administracion/importacion/bancos/preview')->status());
        $contable = $this->usuario('Colaborador/a', ['id' => 998, 'username' => 'acontable']);
        $this->assertNotSame(403, $this->actingAs($contable)->getJson('/administracion/compras/listar')->status());
        $this->actingAs($contable)->getJson('/administracion/movimientos/data')->assertForbidden();
    }

    public function test_compras_segun_usuario(): void
    {
        config(['accesos.compras_facturas' => [18, 111], 'accesos.compras_no_eliminar' => [222]]);
        $puede = function (User $u, string $m, string $r): bool {
            return $this->actingAs($u)->json($m, $r)->status() !== 403;
        };
        $contable = $this->usuario('Coordinador/a', ['id' => 998, 'username' => 'acontable']);
        $bloqueado = $this->usuario('Coordinador/a', ['id' => 222]);
        $coordinador = $this->usuario('Coordinador/a', ['id' => 999]);
        $factura = $this->usuario('Colaborador/a', ['id' => 111]);

        $casos = [
            [$contable, true, false, false, false], [$bloqueado, true, true, false, false],
            [$coordinador, true, true, true, false], [$factura, true, true, true, true],
        ];
        foreach ($casos as $i => [$u, $ver, $cargar, $borrar, $facturar]) {
            $this->assertSame($ver, $puede($u, 'GET', '/administracion/compras/listar'), "ver {$i}");
            $this->assertSame($cargar, $puede($u, 'POST', '/administracion/compras/guardar'), "cargar {$i}");
            foreach (['presupuestos', 'orden-compra', 'remitos'] as $t) {
                $this->assertSame($borrar, $puede($u, 'DELETE', "/administracion/compras/{$t}/1"), "borrar {$t} {$i}");
            }
            $this->assertSame($facturar, $puede($u, 'POST', '/administracion/compras/1/factura'), "factura {$i}");
        }
    }

    public function test_la_autogestion_por_dni_esta_apagada(): void
    {
        DB::table('users')->insert(['legajo' => 300, 'username' => '300', 'password' => Hash::make('original'), 'estado' => 'ACTIVO']);

        $this->post('/restaurarPassword', ['legajo' => 300, 'dni' => '30111222', 'password' => 'nueva'])->assertRedirect(route('login'));
        $this->post('/usuario/guardar', ['legajo' => 300, 'dni' => '30111222', 'password' => 'nueva'])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('original', DB::table('users')->value('password')));
        $this->get('/')->assertOk()->assertDontSee('CREAR USUARIO')->assertSee('Comunicate con RRHH');

        config(['accesos.autogestion_usuarios' => true]);
        $this->get('/')->assertOk()->assertSee('CREAR USUARIO');
    }

    public function test_login_funciona_y_limita_intentos(): void
    {
        DB::table('users')->insert(['id' => 1, 'legajo' => 300, 'username' => '300', 'password' => Hash::make('clave'), 'estado' => 'ACTIVO', 'rol' => 'Colaborador/a']);

        $this->post('/ingresar', ['username' => '300', 'password' => 'clave'])->assertRedirect();
        $this->assertAuthenticated();
        auth()->logout();

        for ($i = 0; $i < 12; $i++) $r = $this->from('/')->post('/ingresar', ['username' => '300', 'password' => 'mal']);
        $r->assertRedirect('/')->assertSessionHasErrors(['username' => 'Demasiados intentos. Esperá un minuto y volvé a intentar.']);
    }

    public function test_solo_se_marcan_alertas_propias(): void
    {
        DB::table('alertas_usuario')->insert([['id' => 1, 'usuario_destino' => 900], ['id' => 2, 'usuario_destino' => 901]]);
        $u = $this->usuario('Colaborador/a');
        $this->actingAs($u)->postJson('/alertas/leida', ['id' => 2])->assertOk();
        $this->actingAs($u)->postJson('/alertas/marcarLeidaMasivo', ['ids' => [1, 2]])->assertOk();
        $this->assertSame([1 => 1, 2 => 0], DB::table('alertas_usuario')->pluck('leida', 'id')->map(fn ($v) => (int) $v)->all());
    }
}
