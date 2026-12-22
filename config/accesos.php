<?php

/*
 * Quién accede a qué cuando el acceso depende del usuario y no del rol.
 *
 * Los ID de usuario no coinciden entre desarrollo y producción: cada ambiente
 * define los suyos en su .env (ej.: ACCESO_FINANZAS=1,2,5,6) y el código queda igual.
 * Los valores por defecto son los de producción al 17/12/2026 (app.blade.php, panelAdmin.blade.php y ComprasController).
 */
$ids = static fn (string $variable, string $porDefecto): array => array_values(array_filter(
    array_map('intval', explode(',', (string) env($variable, $porDefecto)))
));

return [
    // Gestión financiera: cada lista es completa, no se suman entre sí
    'finanzas'          => $ids('ACCESO_FINANZAS', '1,2,5,6,46,134'),
    'movimientos'       => $ids('ACCESO_MOVIMIENTOS', '1,2,5,6,46,134,224'),
    'conciliaciones'    => $ids('ACCESO_CONCILIACIONES', '1,2,5,6,46,49,134,224'),
    'cobranzas'         => $ids('ACCESO_COBRANZAS', '1,2,5,6,224'),

    // Compras
    'compras_catalogo'  => $ids('ACCESO_COMPRAS_CATALOGO', '1,2,5,6,15,49'),
    'compras_orden'     => $ids('ACCESO_COMPRAS_ORDEN', '1,2,5,6,15'),
    'compras_exportar'  => $ids('ACCESO_COMPRAS_EXPORTAR', '1,2,5,6,15,49'),
    'compras_autorizar' => $ids('ACCESO_COMPRAS_AUTORIZAR', '1,2,5,6,15,49,217'),
    'compras_gerencia'  => $ids('ACCESO_COMPRAS_GERENCIA', '5'),
    'compras_facturas'  => $ids('ACCESO_COMPRAS_FACTURAS', '1,2,3,5,6,15,18,49,111,120,217'),
    'compras_ver_todos' => $ids('ACCESO_COMPRAS_VER_TODOS', '6,15,49,217'),   // además de Administrador/a, ven los pedidos de todos; el resto, solo los propios
    'compras_eliminar_pedidos' => $ids('ACCESO_COMPRAS_ELIMINAR_PEDIDOS', '6,15'),   // además de Administrador/a, eliminan pedidos no autorizados de cualquiera
    'compras_no_eliminar' => $ids('BLOQUEO_COMPRAS_ELIMINAR', '222'),   // no pueden borrar presupuestos, órdenes ni remitos

    // Se suman a los roles que ya tienen acceso
    'links_editar'      => $ids('ACCESO_LINKS_EDITAR', '6'),
    'marcaciones'       => $ids('ACCESO_MARCACIONES', '120'),
    'votaciones'        => $ids('ACCESO_VOTACIONES', '217'),

    // Crear usuario y restablecer contraseña desde el login, solo con legajo + DNI.
    // Apagado: cualquiera que conozca esos dos datos podría tomar una cuenta ajena.
    'autogestion_usuarios' => (bool) env('AUTOGESTION_USUARIOS', false),
];
