<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('organigrama.editar', fn(User $user): bool => Gate::forUser($user)->allows('edd.administrar'));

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

        // Administración: mismas reglas que muestran u ocultan cada ítem del menú.
        Gate::define('acceder-finanzas', fn(User $user): bool => in_array((int) $user->id, [1, 2, 5, 6], true));

        Gate::define(
            'acceder-compras',
            fn(User $user): bool => (filled($user->rol) && $user->rol !== 'Colaborador/a')
                || in_array((int) $user->id, [49, 217], true)
        );

        Gate::define(
            'acceder-cobranzas',
            fn(User $user): bool => (filled($user->rol) && $user->rol !== 'Colaborador/a')
                || in_array((int) $user->id, [50, 224], true)
        );

        Gate::define(
            'acceder-links',
            fn(User $user): bool => $user->rol === 'Administrador/a'
                || ((int) $user->area_id === 1 && filled($user->rol) && $user->rol !== 'Colaborador/a')
        );

        // Datos de un legajo: Administrador/a y L2 todos, Coordinador/a los de su
        // área, y cualquier usuario el propio.
        Gate::define('acceder-legajo', function (User $user, int $legajo): bool {
            if (in_array($user->rol, ['Administrador/a', 'Coordinador/a L2'], true)) {
                return true;
            }

            if ($legajo > 0 && (int) $user->legajo === $legajo) {
                return true;
            }

            return $user->rol === 'Coordinador/a'
                && (int) $user->area_id > 0
                && $this->areaDelLegajo($legajo) === (int) $user->area_id;
        });
    }

    /** Misma fuente que PersonalController::verLegajo; sin vínculo cargado, la ficha anterior. */
    private function areaDelLegajo(int $legajo): int
    {
        $idPersonal = DB::table('vinculosxpersonal')->where('legajo', $legajo)
            ->orderByDesc('activo')->orderByDesc('id')->value('id_personal');

        if ($idPersonal) {
            $ficha = DB::select('CALL SP_VER_LEGAJO(?)', [$idPersonal]);

            return (int) ($ficha[0]->id_area ?? 0);
        }

        return (int) DB::table('empleados')->where('LEGAJO', $legajo)->value('ID_AREA');
    }
}
