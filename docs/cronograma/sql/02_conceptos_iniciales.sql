-- =====================================================================
-- Módulo Cronograma · Fase 1 · Carga inicial de CRONOG_CONCEPTOS
-- ESTADO: PROPUESTA. No ejecutar sin aprobación.
-- Requiere 01_tablas.sql y MySQL 8.0.19 o superior (usa VALUES ROW).
--
-- No modifica la tabla `novedades`: solo la lee.
-- Los ID_NOVEDAD son los de la base `desarrollo` al 2026-12-15.
-- ANTES DE PRODUCCIÓN: verificar que cada ID corresponda a la misma
-- novedad en esa base. Una novedad que no exista se omite sola.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Estados propios del cronograma (informativos, no son novedad de sueldo)
-- ---------------------------------------------------------------------
INSERT INTO `CRONOG_CONCEPTOS`
  (`codigo`, `sigla`, `descripcion`, `familia`, `uso`,
   `cuenta_trabajado`, `cuenta_descanso`, `descuenta_regimen`, `genera_novedad`, `requiere_respaldo`, `frecuente`)
VALUES
  ('T',    'T',   'Trabaja el turno',    'trab', 'crono', 1, 0, 0, 0, 0, 1),
  ('DES',  'DES', 'Descanso semanal',    'desc', 'crono', 0, 1, 0, 0, 0, 1),
  ('LIB',  'LIB', 'Libre / no asignado', 'lib',  'crono', 0, 0, 0, 0, 0, 1),
  ('SIND', '?',   'Sin definir',         'sind', 'crono', 1, 0, 0, 0, 0, 0);

-- ---------------------------------------------------------------------
-- 2. Novedades existentes y su comportamiento en la grilla
--    Columnas: id_novedad, familia, uso, trabajado, descanso,
--              descuenta régimen, genera novedad, respaldo, frecuente
--    La clasificación sale del catálogo del artefacto, emparejada por nombre.
-- ---------------------------------------------------------------------
INSERT INTO `CRONOG_CONCEPTOS`
  (`id_novedad`, `familia`, `uso`,
   `cuenta_trabajado`, `cuenta_descanso`, `descuenta_regimen`, `genera_novedad`, `requiere_respaldo`, `frecuente`)
SELECT n.`ID_NOVEDAD`, v.familia, v.uso, v.trab, v.descanso, v.regimen, v.genera, v.respaldo, v.frecuente
FROM (VALUES
  -- Se asignan en la grilla
  ROW( 3, 'vac',  'crono', 0, 1, 1, 1, 0, 1),  -- Licencia anual
  ROW(10, 'sal',  'crono', 0, 1, 1, 1, 1, 1),  -- Licencia por enfermedad
  ROW( 1, 'sal',  'crono', 0, 1, 1, 1, 1, 1),  -- Accidente de Trabajo - ART
  ROW(11, 'sal',  'crono', 0, 1, 1, 1, 1, 1),  -- Licencia por familiar enfermo
  ROW(52, 'per',  'crono', 0, 1, 1, 1, 0, 1),  -- Dia Descuento Autorizado
  ROW( 2, 'neg',  'crono', 0, 0, 0, 1, 0, 0),  -- Ausencia injustifica
  ROW(14, 'neg',  'crono', 0, 1, 1, 1, 1, 0),  -- Suspensión
  ROW( 7, 'per',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia por matrimonio
  ROW(33, 'per',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia por casamiento hijos
  ROW( 5, 'sal',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia por maternidad
  ROW( 6, 'sal',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia por paternidad
  ROW(29, 'per',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia por fallecimiento cónyuge
  ROW(30, 'per',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia por fallecimiento padres, hijos y/o hermanos a cargo
  ROW(31, 'per',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia por fallecimiento abuelos, hermanos y/o nietos
  ROW(32, 'per',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia por fallecimiento tío, suegro, yerno, cuñado
  ROW( 9, 'per',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia por estudio
  ROW( 8, 'per',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia por mudanza
  ROW(13, 'per',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia especial
  ROW( 4, 'sal',  'crono', 0, 1, 1, 1, 1, 0),  -- Licencia profiláctica
  ROW(15, 'per',  'crono', 0, 1, 1, 0, 1, 0),  -- Reserva empleo
  ROW(54, 'neg',  'crono', 0, 0, 0, 1, 0, 0),  -- Colaborador de baja
  ROW(36, 'esp',  'crono', 0, 0, 0, 1, 0, 0),  -- Semana pasiva
  ROW(46, 'esp',  'crono', 0, 0, 0, 1, 0, 0),  -- Semana pasiva mantenimiento
  ROW(47, 'esp',  'crono', 0, 0, 0, 1, 0, 0),  -- Semana pasiva hemodinamia
  ROW(48, 'esp',  'crono', 0, 0, 0, 1, 0, 0),  -- Semana pasiva rayos
  ROW(50, 'esp',  'crono', 0, 0, 0, 1, 0, 0),  -- Hora pasiva rayos
  ROW(45, 'tesp', 'crono', 1, 0, 0, 1, 0, 0),  -- Guardias extras
  ROW(44, 'tesp', 'crono', 1, 0, 0, 1, 0, 0),  -- Quirófano
  ROW(51, 'tesp', 'crono', 1, 0, 0, 1, 0, 0),  -- Estudio hemodinamia
  ROW(49, 'tesp', 'crono', 1, 0, 0, 1, 0, 0),  -- Hora activa rayos
  -- Las calcula el sistema (no aparecen en el desplegable)
  ROW(18, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- Feriado (feriado trabajado)
  ROW(40, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- Horas extras
  ROW(16, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- Horas extras 50% (inactiva)
  ROW(17, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- Horas extras 100% (inactiva)
  ROW(22, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- Noche
  ROW(35, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- Noche recepción
  ROW(39, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- Noche regimen
  ROW(23, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- Unidad Terapia Intensiva
  ROW(41, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- UTI adulto
  ROW(42, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- UTI neo
  ROW(43, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- UTI pediátrica
  ROW(34, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- Caja recepción
  ROW(20, 'adic', 'auto',  0, 0, 0, 1, 0, 0),  -- Adicional administrativo
  -- Se cargan a mano en Novedades (sin relación con el cronograma)
  ROW(21, 'adic', 'manual', 0, 0, 0, 0, 0, 0), -- Anticipo de sueldo
  ROW(37, 'adic', 'manual', 0, 0, 0, 0, 0, 0), -- Atención sanatorial
  ROW(38, 'adic', 'manual', 0, 0, 0, 0, 0, 0), -- Titulo universitario
  ROW(59, 'adic', 'manual', 0, 0, 0, 0, 0, 0)  -- Préstamo
) AS v (id_novedad, familia, uso, trab, descanso, regimen, genera, respaldo, frecuente)
JOIN `novedades` n ON n.`ID_NOVEDAD` = v.id_novedad;

-- Novedades de `desarrollo` que NO se cargan como concepto del cronograma:
--   56 "Día trabajado" (DT) y 57 "Día descanso" (DD): los reemplazan los
--      estados propios T y DES, que no son novedad de sueldo.
--   53, 55 y 58: conceptos de prueba.
