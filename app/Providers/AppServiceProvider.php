<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('organigrama.ver', fn(User $user): bool => $user->estado === 'ACTIVO');
        // Cerrado: borraba dependencias que usa la EDD. Los superiores se editan en Configuración de puestos.
        Gate::define('organigrama.editar', fn(User $user): bool => false);

        Gate::define('edd.acceder', fn(User $user): bool => $user->estado === 'ACTIVO');

        Gate::define(
            'edd.administrar',
            fn(User $user): bool => $user->estado === 'ACTIVO' && $user->rol === 'Administrador/a'
        );

        // La función de evaluador surge también de una asignación explícita, sin
        // cambiar el rol global ni conceder acceso a la configuración de RRHH.
        Gate::define(
            'edd.evaluar',
            fn(User $user): bool => $user->estado === 'ACTIVO'
                && (in_array($user->rol, ['Administrador/a', 'Coordinador/a', 'Coordinador/a L2'], true)
                    || (Schema::hasTable('edd_asignaciones') && DB::table('edd_asignaciones as s')
                        ->join('edd_participantes as p', 'p.id', '=', 's.participante_id')
                        ->where('s.evaluador_user_id', $user->id)->where('s.current_slot', 1)->where('p.incluido', true)->exists()))
        );

        $this->definirAccesosPorRol();
        $this->definirAccesosPorUsuario();

        // Login: 10 intentos por minuto para el mismo usuario desde la misma IP
        RateLimiter::for('ingreso', fn(Request $request) => Limit::perMinute(10)
            ->by(mb_strtolower((string) $request->input('username')) . '|' . $request->ip())
            ->response(fn() => back()->withInput($request->only('username'))
                ->withErrors(['username' => 'Demasiados intentos. Esperá un minuto y volvé a intentar.'])));

        Gate::define('acceder-recepcion', function ($user) {
            $excluidos = [102, 123, 143, 166, 176];

            if (in_array((int) $user->id, $excluidos, true)) {
                return false;
            }

            return (int) $user->area_id === 15 || $user->rol === 'Administrador/a' || in_array((int) $user->id, [14, 202], true);
        });

        Gate::define('acceder-sistemas', function ($user) {
            return $user->rol === 'Administrador/a'
                || (
                    $user->rol === 'Coordinador/a'
                    && $user->area_id == 16
                );
        });
    }

    /** Accesos que dependen del rol. Son los mismos roles que ven cada opción en el menú. */
    private function definirAccesosPorRol(): void
    {
        $accesos = [
            'administrar'          => ['Administrador/a'],
            'gestionar-personal'   => ['Administrador/a', 'Coordinador/a', 'Coordinador/a L2'],
            'calendario-servicios' => ['Administrador/a', 'Coordinador/a L2'],
            'publicar-avisos'      => ['Administrador/a', 'Supervisor/a Calidad'],
            'calidad'              => ['Administrador/a', 'Supervisor/a Calidad'],
        ];

        foreach ($accesos as $permiso => $roles) {
            Gate::define($permiso, fn(User $user): bool => $user->estado === 'ACTIVO' && in_array($user->rol, $roles, true));
        }

    }

    /** Accesos que dependen de usuarios puntuales: los ID se configuran en config/accesos.php y el .env. */
    private function definirAccesosPorUsuario(): void
    {
        $habilitado = fn(User $user, string $lista): bool => $user->estado === 'ACTIVO'
            && in_array((int) $user->id, config("accesos.{$lista}", []), true);

        $permisos = [
            'finanzas', 'movimientos', 'conciliaciones', 'cobranzas',
            'compras-catalogo', 'compras-orden', 'compras-exportar', 'compras-autorizar', 'compras-gerencia', 'compras-facturas',
        ];

        foreach ($permisos as $permiso) {
            Gate::define($permiso, fn(User $user): bool => $habilitado($user, str_replace('-', '_', $permiso)));
        }

        // Compras: todos menos Colaborador/a, más quienes figuran en alguna lista de compras
        // y el usuario contable, que solo consulta y descarga facturas
        Gate::define('compras', fn(User $user): bool => $user->estado === 'ACTIVO' && (
            (filled($user->rol) && $user->rol !== 'Colaborador/a')
            || $user->username === 'acontable'
            || collect(['compras_catalogo', 'compras_orden', 'compras_exportar', 'compras_autorizar', 'compras_gerencia', 'compras_facturas', 'compras_ver_todos'])
                ->contains(fn(string $lista): bool => $habilitado($user, $lista))
        ));

        // Administrador/a y los usuarios de la lista ven los pedidos de todos; el resto, solo los propios
        Gate::define('compras-ver-todos', fn(User $user): bool => $habilitado($user, 'compras_ver_todos')
            || ($user->estado === 'ACTIVO' && $user->rol === 'Administrador/a'));

        // Administrador/a y los usuarios de la lista eliminan pedidos no autorizados de cualquiera;
        // el resto, solo los propios (lo controla ComprasController::eliminarPedido)
        Gate::define('compras-eliminar-pedidos', fn(User $user): bool => $habilitado($user, 'compras_eliminar_pedidos')
            || ($user->estado === 'ACTIVO' && $user->rol === 'Administrador/a'));

        Gate::define('compras-operar', fn(User $user): bool => $user->username !== 'acontable'
            && Gate::forUser($user)->allows('compras'));

        Gate::define('compras-eliminar', fn(User $user): bool => !$habilitado($user, 'compras_no_eliminar')
            && Gate::forUser($user)->allows('compras-operar'));

        Gate::define('marcaciones', fn(User $user): bool => $habilitado($user, 'marcaciones')
            || ($user->estado === 'ACTIVO' && $user->rol === 'Administrador/a'));

        Gate::define('ver-votaciones', fn(User $user): bool => $habilitado($user, 'votaciones')
            || ($user->estado === 'ACTIVO' && in_array($user->rol, ['Administrador/a', 'Supervisor/a Calidad'], true)));

        Gate::define('links', fn(User $user): bool => $user->estado === 'ACTIVO'
            && ($user->rol === 'Administrador/a' || (int) $user->area_id === 1));

        Gate::define('links-editar', fn(User $user): bool => $habilitado($user, 'links_editar')
            || ($user->estado === 'ACTIVO' && $user->rol === 'Administrador/a'));
    }
}
