-- =====================================================================
-- Módulo Cronograma · Fase 2 · Procedimientos almacenados SP_CRONOG_*
-- Base: desarrollo (MySQL 8.0). Requiere 01_tablas.sql y 02_conceptos_iniciales.sql.
--
-- Sin cláusula DEFINER: el definer es el usuario que ejecuta el script.
-- En desarrollo se ejecutó con rrhh-fran; en producción debe ejecutarlo rrhh.
--
-- Convenciones:
--  * Toda escritura registra UNA fila en log_transactions por operación,
--    con modulo = 'CRONOGRAMA', a través de SP_CRONOG_LOG -> SP_REGISTRAR_LOG.
--  * La descripción empieza con users.name y users.surname (CONCAT_WS).
--  * Los errores de negocio se informan con SIGNAL SQLSTATE '45000' y un
--    texto en castellano que la pantalla muestra tal cual.
--  * Los textos de otras tablas se convierten a utf8mb4 para no mezclar
--    intercalaciones (areas, servicios, empleados y turnos usan distintas).
-- =====================================================================

DELIMITER $$

-- ---------------------------------------------------------------------
-- Auxiliares
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS SP_CRONOG_LOG $$
CREATE PROCEDURE SP_CRONOG_LOG(
  IN p_idUser BIGINT UNSIGNED, IN p_procedimiento VARCHAR(100), IN p_accion VARCHAR(50),
  IN p_tabla VARCHAR(100), IN p_idRegistro BIGINT UNSIGNED, IN p_texto TEXT,
  IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_quien VARCHAR(255) DEFAULT NULL;
  SELECT CONCAT_WS(' ', NULLIF(NULLIF(TRIM(CONVERT(u.name USING utf8mb4)), ''), 'null'),
                       NULLIF(NULLIF(TRIM(CONVERT(u.surname USING utf8mb4)), ''), 'null'))
    INTO v_quien FROM users u WHERE u.id = p_idUser;
  CALL SP_REGISTRAR_LOG(p_idUser, 'CRONOGRAMA', p_procedimiento, LEFT(p_accion, 50), p_tabla, p_idRegistro,
       CONCAT_WS(' ', IFNULL(v_quien, CONCAT('Usuario ', p_idUser)), p_texto), p_ip, LEFT(p_navegador, 255));
END $$

-- Contexto legible de una dotación: "del area X, del servicio Y, del turno Z, del período P"
DROP PROCEDURE IF EXISTS SP_CRONOG_CTX_DOTACION $$
CREATE PROCEDURE SP_CRONOG_CTX_DOTACION(IN p_id_dotacion INT UNSIGNED, OUT p_ctx TEXT)
BEGIN
  SET p_ctx = NULL;
  SELECT CONCAT_WS(', ',
           CONCAT('del area ', CONVERT(a.NOMBRE USING utf8mb4)),
           IF(s.ID_SERVICIOS IS NULL, NULL, CONCAT('del servicio ', CONVERT(s.NOMBRE USING utf8mb4))),
           CONCAT('del turno ', CONVERT(t.nombre USING utf8mb4)),
           CONCAT('del período ', d.periodo))
    INTO p_ctx
    FROM CRONOG_DOTACIONES d
    JOIN areas a        ON a.ID_AREA = d.id_area
    LEFT JOIN servicios s ON s.ID_SERVICIOS = d.id_servicio
    JOIN turnos_areas t ON t.id = d.id_turno
   WHERE d.id = p_id_dotacion;
END $$

-- Contexto de un slot: el de su dotación más "del colaborador X (legajo N)"
DROP PROCEDURE IF EXISTS SP_CRONOG_CTX_SLOT $$
CREATE PROCEDURE SP_CRONOG_CTX_SLOT(IN p_id_slot INT UNSIGNED, OUT p_ctx TEXT)
BEGIN
  DECLARE v_dot INT UNSIGNED DEFAULT NULL;
  DECLARE v_col TEXT DEFAULT NULL;
  SET p_ctx = NULL;
  SELECT s.id_dotacion, CONCAT('del colaborador ', CONVERT(e.COLABORADOR USING utf8mb4), ' (legajo ', s.legajo, ')')
    INTO v_dot, v_col
    FROM CRONOG_SLOTS s JOIN empleados e ON e.LEGAJO = s.legajo
   WHERE s.id = p_id_slot;
  CALL SP_CRONOG_CTX_DOTACION(v_dot, p_ctx);
  SET p_ctx = CONCAT_WS(', ', p_ctx, v_col);
END $$

-- Falla si el período no existe o si el servicio tiene el mes cerrado
DROP PROCEDURE IF EXISTS SP_CRONOG_VALIDAR_EDITABLE $$
CREATE PROCEDURE SP_CRONOG_VALIDAR_EDITABLE(IN p_periodo CHAR(7), IN p_area INT, IN p_servicio INT)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM CRONOG_PERIODOS WHERE periodo = p_periodo) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El período no está abierto.';
  END IF;
  IF EXISTS (SELECT 1 FROM CRONOG_CIERRES
              WHERE periodo = p_periodo AND id_area = p_area
                AND id_servicio_norm = IFNULL(p_servicio, 0) AND reabierto_at IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El mes está cerrado para este servicio: no se puede modificar.';
  END IF;
END $$

-- Devuelve la dotación (período, área, servicio, turno); la crea con 3 puestos si no existe
DROP PROCEDURE IF EXISTS SP_CRONOG_DOTACION_OBTENER $$
CREATE PROCEDURE SP_CRONOG_DOTACION_OBTENER(
  IN p_periodo CHAR(7), IN p_area INT, IN p_servicio INT, IN p_turno INT,
  IN p_idUser BIGINT UNSIGNED, OUT p_id_dotacion INT UNSIGNED)
BEGIN
  SET p_id_dotacion = NULL;
  IF NOT EXISTS (SELECT 1 FROM turnos_areas WHERE id = p_turno AND id_area = p_area) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El turno no pertenece al área.';
  END IF;
  IF p_servicio IS NOT NULL AND NOT EXISTS (SELECT 1 FROM servicios WHERE ID_SERVICIOS = p_servicio AND ID_AREA = p_area) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El servicio no pertenece al área.';
  END IF;
  SELECT id INTO p_id_dotacion FROM CRONOG_DOTACIONES
   WHERE periodo = p_periodo AND id_area = p_area AND id_servicio_norm = IFNULL(p_servicio, 0) AND id_turno = p_turno;
  IF p_id_dotacion IS NULL THEN
    INSERT INTO CRONOG_DOTACIONES (periodo, id_area, id_servicio, id_turno, puestos, dotacion_minima, created_by)
    VALUES (p_periodo, p_area, p_servicio, p_turno, 3, 0, p_idUser);
    SET p_id_dotacion = LAST_INSERT_ID();
  END IF;
END $$

-- Tramo vigente de un legajo (vinculos_dependencia activo más reciente)
DROP PROCEDURE IF EXISTS SP_CRONOG_TRAMO_VIGENTE $$
CREATE PROCEDURE SP_CRONOG_TRAMO_VIGENTE(IN p_legajo INT, OUT p_id_tramo BIGINT)
BEGIN
  SET p_id_tramo = NULL;
  SELECT vd.id INTO p_id_tramo
    FROM vinculosxpersonal vp
    JOIN vinculos_dependencia vd ON vd.id_vinculo = vp.id
   WHERE vp.legajo = p_legajo AND vd.activo = 1 AND vp.deleted_at IS NULL
   ORDER BY vd.fecha_desde DESC, vd.id DESC
   LIMIT 1;
END $$

-- ---------------------------------------------------------------------
-- Consultas
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS SP_CRONOG_AREAS_LISTAR $$
CREATE PROCEDURE SP_CRONOG_AREAS_LISTAR()
BEGIN
  SELECT a.ID_AREA AS id_area, a.NOMBRE AS nombre
    FROM areas a WHERE a.ESTADO = 1 ORDER BY a.NOMBRE, a.ID_AREA;
END $$

DROP PROCEDURE IF EXISTS SP_CRONOG_SERVICIOS_LISTAR $$
CREATE PROCEDURE SP_CRONOG_SERVICIOS_LISTAR()
BEGIN
  SELECT s.ID_SERVICIOS AS id_servicio, s.ID_AREA AS id_area, s.NOMBRE AS nombre
    FROM servicios s WHERE s.ESTADO = 1 ORDER BY s.ID_AREA, s.NOMBRE;
END $$

-- Turnos activos, más los inactivos que ya están usados en algún cronograma
DROP PROCEDURE IF EXISTS SP_CRONOG_TURNOS_LISTAR $$
CREATE PROCEDURE SP_CRONOG_TURNOS_LISTAR()
BEGIN
  SELECT t.id AS id_turno, t.id_area, t.nombre, t.codigo,
         TIME_FORMAT(t.hora_inicio, '%H:%i') AS ini, TIME_FORMAT(t.hora_fin, '%H:%i') AS fin,
         t.cruza, t.horas_reales, t.horas_computadas, t.tolerancia_ingreso, t.dow_json, t.activo
    FROM turnos_areas t
   WHERE t.activo = 1 OR EXISTS (SELECT 1 FROM CRONOG_DOTACIONES d WHERE d.id_turno = t.id)
   ORDER BY t.id_area, t.hora_inicio IS NULL, t.hora_inicio, t.id;
END $$

DROP PROCEDURE IF EXISTS SP_CRONOG_FUNCIONES_LISTAR $$
CREATE PROCEDURE SP_CRONOG_FUNCIONES_LISTAR()
BEGIN
  SELECT f.id AS id_funcion, f.id_area, f.nombre, f.codigo, f.id_novedad, f.activo,
         n.CODIGO_NOVEDAD AS cod_liq, n.TIPO_VALOR AS tipo_valor
    FROM funciones_adicionales_area f
    LEFT JOIN novedades n ON n.ID_NOVEDAD = f.id_novedad
   WHERE f.activo = 1 OR EXISTS (SELECT 1 FROM CRONOG_DIAS_FUNCIONES x WHERE x.id_funcion = f.id)
   ORDER BY f.id_area, f.nombre;
END $$

-- Conceptos del cronograma con los datos de la novedad vinculada
DROP PROCEDURE IF EXISTS SP_CRONOG_CONCEPTOS_LISTAR $$
CREATE PROCEDURE SP_CRONOG_CONCEPTOS_LISTAR()
BEGIN
  SELECT c.id AS id_concepto, c.id_novedad, c.codigo,
         COALESCE(c.sigla, NULLIF(TRIM(n.abreviatura), ''), LEFT(n.NOMBRE, 4)) AS sigla,
         COALESCE(c.descripcion, n.NOMBRE) AS descripcion,
         n.CODIGO_NOVEDAD AS cod_liq, n.TIPO_VALOR AS tipo_valor, n.LIMITE AS limite,
         c.familia, c.uso, c.cuenta_trabajado, c.cuenta_descanso, c.descuenta_regimen,
         c.genera_novedad, c.requiere_respaldo, c.frecuente, c.activo,
         IFNULL(n.ACTIVA, 1) AS novedad_activa
    FROM CRONOG_CONCEPTOS c
    LEFT JOIN novedades n ON n.ID_NOVEDAD = c.id_novedad
   ORDER BY c.id;
END $$

-- Feriados (eventos programados de tipo feriado)
DROP PROCEDURE IF EXISTS SP_CRONOG_FERIADOS_LISTAR $$
CREATE PROCEDURE SP_CRONOG_FERIADOS_LISTAR()
BEGIN
  SELECT e.idEvento AS id_evento, DATE(e.fechaEvento) AS fecha, e.tituloEvento AS titulo,
         e.tipoEvento AS tipo, e.caracter, e.verificado
    FROM eventos_programados e
   WHERE e.tipoEvento LIKE 'Feriado%'
   ORDER BY e.fechaEvento;
END $$

-- Personal: activos del maestro más quien esté asignado en algún cronograma
DROP PROCEDURE IF EXISTS SP_CRONOG_PERSONAL_LISTAR $$
CREATE PROCEDURE SP_CRONOG_PERSONAL_LISTAR()
BEGIN
  SELECT e.LEGAJO AS legajo, e.COLABORADOR AS nombre, e.ID_AREA AS id_area, a.NOMBRE AS area,
         e.ID_SERVICIOS AS id_servicio, s.NOMBRE AS servicio, c.NOMBRE AS categoria,
         e.REGIMEN AS regimen, e.HORAS_DIARIAS AS horas_diarias, e.NOCHE AS noche, e.UTI AS uti,
         e.FECHA_NAC AS nac, e.GENERO AS genero, e.TITULO AS titulo, e.CONVENIO AS convenio,
         e.COORDINADOR AS coordinador, e.FECHA_INGRESO AS ingreso, e.FECHA_FIN_PRUEBA AS prueba,
         e.FECHA_EGRESO AS egreso, e.TIPO_CONTRATO AS tipo_contrato,
         IF(e.ESTADO = 'ACTIVO', 1, 0) AS activo,
         (SELECT vd.id FROM vinculosxpersonal vp
            JOIN vinculos_dependencia vd ON vd.id_vinculo = vp.id
           WHERE vp.legajo = e.LEGAJO AND vd.activo = 1 AND vp.deleted_at IS NULL
           ORDER BY vd.fecha_desde DESC, vd.id DESC LIMIT 1) AS id_tramo
    FROM empleados e
    LEFT JOIN areas a ON a.ID_AREA = e.ID_AREA
    LEFT JOIN servicios s ON s.ID_SERVICIOS = e.ID_SERVICIOS
    LEFT JOIN categ_empleados c ON c.ID_CATEG = e.ID_CATEG
   WHERE e.ESTADO = 'ACTIVO' OR e.LEGAJO IN (SELECT legajo FROM CRONOG_SLOTS)
   ORDER BY e.COLABORADOR;
END $$

DROP PROCEDURE IF EXISTS SP_CRONOG_PERIODOS_LISTAR $$
CREATE PROCEDURE SP_CRONOG_PERIODOS_LISTAR()
BEGIN
  SELECT p.periodo, p.dias, p.primer_dia, p.visible,
         (SELECT COUNT(*) FROM CRONOG_SLOTS s JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion
           WHERE d.periodo = p.periodo) AS asignaciones,
         (SELECT COUNT(*) FROM CRONOG_PUBLICACIONES x WHERE x.periodo = p.periodo) AS publicaciones
    FROM CRONOG_PERIODOS p
   ORDER BY p.periodo;
END $$

-- Grilla completa de un período: una fila por slot (o por dotación sin slots).
-- novedades: {"dia": id_concepto}; funciones: {"dia": [id_funcion, ...]}
DROP PROCEDURE IF EXISTS SP_CRONOG_GRILLA_LISTAR $$
CREATE PROCEDURE SP_CRONOG_GRILLA_LISTAR(IN p_periodo CHAR(7))
BEGIN
  SELECT d.id AS id_dotacion, d.id_area, d.id_servicio, d.id_turno, d.puestos, d.dotacion_minima,
         s.id AS id_slot, s.orden, s.legajo, s.id_tramo, s.rol,
         (SELECT JSON_OBJECTAGG(CAST(DAY(x.fecha) AS CHAR), x.id_concepto)
            FROM CRONOG_DIAS x WHERE x.id_slot = s.id) AS novedades,
         (SELECT JSON_OBJECTAGG(CAST(f.dia AS CHAR), f.ids)
            FROM (SELECT DAY(y.fecha) AS dia, JSON_ARRAYAGG(y.id_funcion) AS ids
                    FROM CRONOG_DIAS_FUNCIONES y WHERE y.id_slot = s.id GROUP BY y.fecha) f) AS funciones
    FROM CRONOG_DOTACIONES d
    LEFT JOIN CRONOG_SLOTS s ON s.id_dotacion = d.id
   WHERE d.periodo = p_periodo
   ORDER BY d.id, s.orden, s.id;
END $$

-- ---------------------------------------------------------------------
-- Períodos
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS SP_CRONOG_PERIODO_ABRIR $$
CREATE PROCEDURE SP_CRONOG_PERIODO_ABRIR(
  IN p_periodo CHAR(7), IN p_copiar TINYINT,
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_ini DATE;
  DECLARE v_ant CHAR(7) DEFAULT NULL;
  DECLARE v_cop INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  IF p_periodo IS NULL OR p_periodo NOT REGEXP '^[0-9]{4}-(0[1-9]|1[0-2])$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Período inválido: tiene que ser AAAA-MM.';
  END IF;
  IF EXISTS (SELECT 1 FROM CRONOG_PERIODOS WHERE periodo = p_periodo) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El período ya estaba abierto.';
  END IF;
  SET v_ini = STR_TO_DATE(CONCAT(p_periodo, '-01'), '%Y-%m-%d');

  START TRANSACTION;
  INSERT INTO CRONOG_PERIODOS (periodo, anio, mes, dias, primer_dia, visible, created_by)
  VALUES (p_periodo, YEAR(v_ini), MONTH(v_ini), DAY(LAST_DAY(v_ini)), DAYOFWEEK(v_ini) - 1, 1, p_idUser);

  IF p_copiar = 1 THEN
    SELECT MAX(periodo) INTO v_ant FROM CRONOG_PERIODOS WHERE periodo < p_periodo;
    IF v_ant IS NOT NULL THEN
      INSERT INTO CRONOG_DOTACIONES (periodo, id_area, id_servicio, id_turno, puestos, dotacion_minima, created_by)
      SELECT p_periodo, d.id_area, d.id_servicio, d.id_turno, d.puestos, d.dotacion_minima, p_idUser
        FROM CRONOG_DOTACIONES d WHERE d.periodo = v_ant;
      INSERT INTO CRONOG_SLOTS (id_dotacion, orden, legajo, id_tramo, rol, created_by)
      SELECT dn.id, s.orden, s.legajo, s.id_tramo, s.rol, p_idUser
        FROM CRONOG_SLOTS s
        JOIN CRONOG_DOTACIONES d  ON d.id = s.id_dotacion AND d.periodo = v_ant
        JOIN CRONOG_DOTACIONES dn ON dn.periodo = p_periodo AND dn.id_area = d.id_area
                                 AND dn.id_servicio_norm = d.id_servicio_norm AND dn.id_turno = d.id_turno;
      SET v_cop = ROW_COUNT();
    END IF;
  END IF;

  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_PERIODO_ABRIR', 'Apertura de período', 'CRONOG_PERIODOS', NULL,
       CONCAT('abrió el período ', p_periodo,
              IF(v_cop > 0, CONCAT(' copiando ', v_cop, ' asignaciones de ', v_ant, ' sin descansos'), ' en blanco'), '.'),
       p_ip, p_navegador);
  COMMIT;
  SELECT p_periodo AS periodo, v_cop AS copiadas, v_ant AS periodo_origen;
END $$

DROP PROCEDURE IF EXISTS SP_CRONOG_PERIODO_ABRIR_ANIO $$
CREATE PROCEDURE SP_CRONOG_PERIODO_ABRIR_ANIO(
  IN p_anio SMALLINT, IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_m INT DEFAULT 1;
  DECLARE v_ini DATE;
  DECLARE v_per CHAR(7);
  DECLARE v_n INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  IF p_anio IS NULL OR p_anio < 2020 OR p_anio > 2100 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Año inválido.';
  END IF;
  START TRANSACTION;
  WHILE v_m <= 12 DO
    SET v_per = CONCAT(p_anio, '-', LPAD(v_m, 2, '0'));
    IF NOT EXISTS (SELECT 1 FROM CRONOG_PERIODOS WHERE periodo = v_per) THEN
      SET v_ini = STR_TO_DATE(CONCAT(v_per, '-01'), '%Y-%m-%d');
      INSERT INTO CRONOG_PERIODOS (periodo, anio, mes, dias, primer_dia, visible, created_by)
      VALUES (v_per, p_anio, v_m, DAY(LAST_DAY(v_ini)), DAYOFWEEK(v_ini) - 1, 1, p_idUser);
      SET v_n = v_n + 1;
    END IF;
    SET v_m = v_m + 1;
  END WHILE;
  IF v_n > 0 THEN
    CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_PERIODO_ABRIR_ANIO', 'Apertura de períodos del año', 'CRONOG_PERIODOS', NULL,
         CONCAT('abrió ', v_n, ' períodos de ', p_anio, '.'), p_ip, p_navegador);
  END IF;
  COMMIT;
  SELECT v_n AS abiertos;
END $$

DROP PROCEDURE IF EXISTS SP_CRONOG_PERIODO_VISIBLE $$
CREATE PROCEDURE SP_CRONOG_PERIODO_VISIBLE(
  IN p_periodo CHAR(7), IN p_visible TINYINT,
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
  IF NOT EXISTS (SELECT 1 FROM CRONOG_PERIODOS WHERE periodo = p_periodo) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El período no existe.';
  END IF;
  IF p_visible = 0 AND (SELECT COUNT(*) FROM CRONOG_PERIODOS WHERE visible = 1 AND periodo <> p_periodo) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tiene que quedar al menos un período visible.';
  END IF;
  START TRANSACTION;
  UPDATE CRONOG_PERIODOS SET visible = IF(p_visible = 1, 1, 0) WHERE periodo = p_periodo;
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_PERIODO_VISIBLE', 'Visibilidad de período', 'CRONOG_PERIODOS', NULL,
       CONCAT(IF(p_visible = 1, 'mostró', 'ocultó'), ' el período ', p_periodo, ' en el selector.'), p_ip, p_navegador);
  COMMIT;
END $$

DROP PROCEDURE IF EXISTS SP_CRONOG_PERIODO_ELIMINAR $$
CREATE PROCEDURE SP_CRONOG_PERIODO_ELIMINAR(
  IN p_periodo CHAR(7), IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
  IF NOT EXISTS (SELECT 1 FROM CRONOG_PERIODOS WHERE periodo = p_periodo) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El período no existe.';
  END IF;
  IF EXISTS (SELECT 1 FROM CRONOG_SLOTS s JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion WHERE d.periodo = p_periodo)
     OR EXISTS (SELECT 1 FROM CRONOG_PUBLICACIONES WHERE periodo = p_periodo)
     OR EXISTS (SELECT 1 FROM CRONOG_ACUSES WHERE periodo = p_periodo)
     OR EXISTS (SELECT 1 FROM CRONOG_CIERRES WHERE periodo = p_periodo) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ese período tiene datos: no se puede eliminar.';
  END IF;
  IF (SELECT COUNT(*) FROM CRONOG_PERIODOS) <= 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tiene que quedar al menos un período.';
  END IF;
  START TRANSACTION;
  DELETE FROM CRONOG_DOTACIONES WHERE periodo = p_periodo;
  DELETE FROM CRONOG_PERIODOS WHERE periodo = p_periodo;
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_PERIODO_ELIMINAR', 'Eliminación de período', 'CRONOG_PERIODOS', NULL,
       CONCAT('eliminó el período ', p_periodo, '.'), p_ip, p_navegador);
  COMMIT;
END $$

-- ---------------------------------------------------------------------
-- Dotación: puestos y dotación mínima de un turno
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS SP_CRONOG_DOTACION_GUARDAR $$
CREATE PROCEDURE SP_CRONOG_DOTACION_GUARDAR(
  IN p_periodo CHAR(7), IN p_area INT, IN p_servicio INT, IN p_turno INT,
  IN p_puestos INT, IN p_dotacion_minima INT,
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_dot INT UNSIGNED;
  DECLARE v_p0 INT; DECLARE v_m0 INT; DECLARE v_ocup INT;
  DECLARE v_ctx TEXT;
  DECLARE v_msg VARCHAR(255);
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  CALL SP_CRONOG_VALIDAR_EDITABLE(p_periodo, p_area, p_servicio);
  IF p_puestos < 1 OR p_puestos > 12 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los puestos tienen que estar entre 1 y 12.';
  END IF;
  IF p_dotacion_minima < 0 OR p_dotacion_minima > p_puestos THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La dotación mínima no puede superar la cantidad de puestos.';
  END IF;

  START TRANSACTION;
  CALL SP_CRONOG_DOTACION_OBTENER(p_periodo, p_area, p_servicio, p_turno, p_idUser, v_dot);
  SELECT puestos, dotacion_minima INTO v_p0, v_m0 FROM CRONOG_DOTACIONES WHERE id = v_dot FOR UPDATE;
  SELECT COUNT(*) INTO v_ocup FROM CRONOG_SLOTS WHERE id_dotacion = v_dot;
  IF p_puestos < v_ocup THEN
    SET v_msg = CONCAT('Primero hay que quitar una persona: hay ', v_ocup, ' asignadas.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
  END IF;
  UPDATE CRONOG_DOTACIONES SET puestos = p_puestos, dotacion_minima = p_dotacion_minima, updated_by = p_idUser
   WHERE id = v_dot;
  CALL SP_CRONOG_CTX_DOTACION(v_dot, v_ctx);
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_DOTACION_GUARDAR', 'Cambio de puestos o dotación', 'CRONOG_DOTACIONES', v_dot,
       CONCAT(CONCAT_WS(' y ',
                IF(v_p0 <> p_puestos, CONCAT('cambió los puestos de ', v_p0, ' a ', p_puestos), NULL),
                IF(v_m0 <> p_dotacion_minima, CONCAT(IF(v_p0 <> p_puestos, 'la', 'cambió la'), ' dotación mínima de ', v_m0, ' a ', p_dotacion_minima), NULL),
                IF(v_p0 = p_puestos AND v_m0 = p_dotacion_minima, 'confirmó puestos y dotación sin cambios', NULL)),
              ', ', v_ctx, '.'),
       p_ip, p_navegador);
  COMMIT;
  SELECT v_dot AS id_dotacion;
END $$

-- ---------------------------------------------------------------------
-- Slots: personas asignadas a los puestos
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS SP_CRONOG_SLOT_ASIGNAR $$
CREATE PROCEDURE SP_CRONOG_SLOT_ASIGNAR(
  IN p_periodo CHAR(7), IN p_area INT, IN p_servicio INT, IN p_turno INT,
  IN p_posicion INT, IN p_legajo INT, IN p_rol VARCHAR(10),
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_dot INT UNSIGNED;
  DECLARE v_n INT; DECLARE v_pos INT;
  DECLARE v_tramo BIGINT;
  DECLARE v_id INT UNSIGNED;
  DECLARE v_ctx TEXT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  CALL SP_CRONOG_VALIDAR_EDITABLE(p_periodo, p_area, p_servicio);
  IF p_rol NOT IN ('titular', 'apoyo') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rol inválido.';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM empleados WHERE LEGAJO = p_legajo) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El legajo no existe.';
  END IF;

  START TRANSACTION;
  CALL SP_CRONOG_DOTACION_OBTENER(p_periodo, p_area, p_servicio, p_turno, p_idUser, v_dot);
  SELECT id INTO v_id FROM CRONOG_DOTACIONES WHERE id = v_dot FOR UPDATE;
  IF EXISTS (SELECT 1 FROM CRONOG_SLOTS WHERE id_dotacion = v_dot AND legajo = p_legajo) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Esa persona ya ocupa otro puesto de este mismo turno.';
  END IF;
  SELECT COUNT(*) INTO v_n FROM CRONOG_SLOTS WHERE id_dotacion = v_dot;
  IF v_n >= 12 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El turno ya tiene el máximo de 12 puestos.';
  END IF;
  SET v_pos = LEAST(GREATEST(IFNULL(p_posicion, v_n + 1), 1), v_n + 1);
  CALL SP_CRONOG_TRAMO_VIGENTE(p_legajo, v_tramo);

  UPDATE CRONOG_SLOTS SET orden = orden + 1 WHERE id_dotacion = v_dot AND orden >= v_pos;
  INSERT INTO CRONOG_SLOTS (id_dotacion, orden, legajo, id_tramo, rol, created_by)
  VALUES (v_dot, v_pos, p_legajo, v_tramo, p_rol, p_idUser);
  SET v_id = LAST_INSERT_ID();
  UPDATE CRONOG_DOTACIONES SET puestos = GREATEST(puestos, v_n + 1), updated_by = p_idUser WHERE id = v_dot;

  CALL SP_CRONOG_CTX_SLOT(v_id, v_ctx);
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_SLOT_ASIGNAR', 'Asignación de persona', 'CRONOG_SLOTS', v_id,
       CONCAT('asignó el slot ', v_id, ' en el puesto ', v_pos, ' como ', p_rol, ', ', v_ctx, '.'), p_ip, p_navegador);
  COMMIT;
  SELECT v_id AS id_slot, v_tramo AS id_tramo, v_dot AS id_dotacion;
END $$

-- Reemplaza la persona del puesto y conserva su patrón de días
DROP PROCEDURE IF EXISTS SP_CRONOG_SLOT_CAMBIAR $$
CREATE PROCEDURE SP_CRONOG_SLOT_CAMBIAR(
  IN p_id_slot INT UNSIGNED, IN p_legajo INT,
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_dot INT UNSIGNED; DECLARE v_per CHAR(7); DECLARE v_area INT; DECLARE v_serv INT;
  DECLARE v_leg0 INT; DECLARE v_nom0 VARCHAR(255);
  DECLARE v_tramo BIGINT;
  DECLARE v_ctx TEXT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  SELECT s.id_dotacion, d.periodo, d.id_area, d.id_servicio, s.legajo
    INTO v_dot, v_per, v_area, v_serv, v_leg0
    FROM CRONOG_SLOTS s JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion WHERE s.id = p_id_slot;
  IF v_dot IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El puesto ya no existe: recargá la pantalla.';
  END IF;
  CALL SP_CRONOG_VALIDAR_EDITABLE(v_per, v_area, v_serv);
  IF NOT EXISTS (SELECT 1 FROM empleados WHERE LEGAJO = p_legajo) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El legajo no existe.';
  END IF;
  IF EXISTS (SELECT 1 FROM CRONOG_SLOTS WHERE id_dotacion = v_dot AND legajo = p_legajo AND id <> p_id_slot) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Esa persona ya ocupa otro puesto de este mismo turno.';
  END IF;
  SELECT CONVERT(COLABORADOR USING utf8mb4) INTO v_nom0 FROM empleados WHERE LEGAJO = v_leg0;
  CALL SP_CRONOG_TRAMO_VIGENTE(p_legajo, v_tramo);

  START TRANSACTION;
  UPDATE CRONOG_SLOTS SET legajo = p_legajo, id_tramo = v_tramo, updated_by = p_idUser WHERE id = p_id_slot;
  CALL SP_CRONOG_CTX_SLOT(p_id_slot, v_ctx);
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_SLOT_CAMBIAR', 'Reemplazo de persona', 'CRONOG_SLOTS', p_id_slot,
       CONCAT('reemplazó en el slot ', p_id_slot, ' a ', v_nom0, ' (legajo ', v_leg0, ') conservando sus días, ', v_ctx, '.'),
       p_ip, p_navegador);
  COMMIT;
  SELECT p_id_slot AS id_slot, v_tramo AS id_tramo;
END $$

DROP PROCEDURE IF EXISTS SP_CRONOG_SLOT_QUITAR $$
CREATE PROCEDURE SP_CRONOG_SLOT_QUITAR(
  IN p_id_slot INT UNSIGNED, IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_dot INT UNSIGNED; DECLARE v_per CHAR(7); DECLARE v_area INT; DECLARE v_serv INT; DECLARE v_ord INT;
  DECLARE v_ctx TEXT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  SELECT s.id_dotacion, d.periodo, d.id_area, d.id_servicio, s.orden
    INTO v_dot, v_per, v_area, v_serv, v_ord
    FROM CRONOG_SLOTS s JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion WHERE s.id = p_id_slot;
  IF v_dot IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El puesto ya no existe: recargá la pantalla.';
  END IF;
  CALL SP_CRONOG_VALIDAR_EDITABLE(v_per, v_area, v_serv);
  CALL SP_CRONOG_CTX_SLOT(p_id_slot, v_ctx);

  START TRANSACTION;
  DELETE FROM CRONOG_SLOTS WHERE id = p_id_slot;
  UPDATE CRONOG_SLOTS SET orden = orden - 1 WHERE id_dotacion = v_dot AND orden > v_ord;
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_SLOT_QUITAR', 'Quita de persona', 'CRONOG_SLOTS', p_id_slot,
       CONCAT('quitó el slot ', p_id_slot, ' con todos sus días, ', v_ctx, '. El puesto queda vacante.'), p_ip, p_navegador);
  COMMIT;
END $$

DROP PROCEDURE IF EXISTS SP_CRONOG_SLOT_ROL $$
CREATE PROCEDURE SP_CRONOG_SLOT_ROL(
  IN p_id_slot INT UNSIGNED, IN p_rol VARCHAR(10),
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_per CHAR(7); DECLARE v_area INT; DECLARE v_serv INT; DECLARE v_rol0 VARCHAR(10);
  DECLARE v_ctx TEXT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  IF p_rol NOT IN ('titular', 'apoyo') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rol inválido.';
  END IF;
  SELECT d.periodo, d.id_area, d.id_servicio, s.rol INTO v_per, v_area, v_serv, v_rol0
    FROM CRONOG_SLOTS s JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion WHERE s.id = p_id_slot;
  IF v_per IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El puesto ya no existe: recargá la pantalla.';
  END IF;
  CALL SP_CRONOG_VALIDAR_EDITABLE(v_per, v_area, v_serv);

  START TRANSACTION;
  UPDATE CRONOG_SLOTS SET rol = p_rol, updated_by = p_idUser WHERE id = p_id_slot;
  CALL SP_CRONOG_CTX_SLOT(p_id_slot, v_ctx);
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_SLOT_ROL', 'Cambio de rol', 'CRONOG_SLOTS', p_id_slot,
       CONCAT('cambió el rol del slot ', p_id_slot, ' de ', v_rol0, ' a ', p_rol, ', ', v_ctx, '.'), p_ip, p_navegador);
  COMMIT;
END $$

DROP PROCEDURE IF EXISTS SP_CRONOG_SLOT_MOVER $$
CREATE PROCEDURE SP_CRONOG_SLOT_MOVER(
  IN p_id_slot INT UNSIGNED, IN p_direccion INT,
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_dot INT UNSIGNED; DECLARE v_per CHAR(7); DECLARE v_area INT; DECLARE v_serv INT; DECLARE v_ord INT;
  DECLARE v_otro INT UNSIGNED DEFAULT NULL;
  DECLARE v_ctx TEXT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  SELECT s.id_dotacion, d.periodo, d.id_area, d.id_servicio, s.orden
    INTO v_dot, v_per, v_area, v_serv, v_ord
    FROM CRONOG_SLOTS s JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion WHERE s.id = p_id_slot;
  IF v_dot IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El puesto ya no existe: recargá la pantalla.';
  END IF;
  CALL SP_CRONOG_VALIDAR_EDITABLE(v_per, v_area, v_serv);
  SELECT id INTO v_otro FROM CRONOG_SLOTS
   WHERE id_dotacion = v_dot AND orden = v_ord + IF(p_direccion < 0, -1, 1) LIMIT 1;
  IF v_otro IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El puesto ya está en el extremo.';
  END IF;

  START TRANSACTION;
  UPDATE CRONOG_SLOTS SET orden = v_ord, updated_by = p_idUser WHERE id = v_otro;
  UPDATE CRONOG_SLOTS SET orden = v_ord + IF(p_direccion < 0, -1, 1), updated_by = p_idUser WHERE id = p_id_slot;
  CALL SP_CRONOG_CTX_SLOT(p_id_slot, v_ctx);
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_SLOT_MOVER', 'Cambio de orden', 'CRONOG_SLOTS', p_id_slot,
       CONCAT('movió el slot ', p_id_slot, ' al puesto ', v_ord + IF(p_direccion < 0, -1, 1), ', ', v_ctx, '.'), p_ip, p_navegador);
  COMMIT;
END $$

-- Borra francos, novedades y funciones del slot
DROP PROCEDURE IF EXISTS SP_CRONOG_SLOT_LIMPIAR $$
CREATE PROCEDURE SP_CRONOG_SLOT_LIMPIAR(
  IN p_id_slot INT UNSIGNED, IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_per CHAR(7); DECLARE v_area INT; DECLARE v_serv INT; DECLARE v_n INT DEFAULT 0;
  DECLARE v_ctx TEXT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  SELECT d.periodo, d.id_area, d.id_servicio INTO v_per, v_area, v_serv
    FROM CRONOG_SLOTS s JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion WHERE s.id = p_id_slot;
  IF v_per IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El puesto ya no existe: recargá la pantalla.';
  END IF;
  CALL SP_CRONOG_VALIDAR_EDITABLE(v_per, v_area, v_serv);

  START TRANSACTION;
  DELETE FROM CRONOG_DIAS WHERE id_slot = p_id_slot;
  SET v_n = ROW_COUNT();
  DELETE FROM CRONOG_DIAS_FUNCIONES WHERE id_slot = p_id_slot;
  CALL SP_CRONOG_CTX_SLOT(p_id_slot, v_ctx);
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_SLOT_LIMPIAR', 'Limpieza de días', 'CRONOG_DIAS', p_id_slot,
       CONCAT('borró los francos, novedades y funciones del slot ', p_id_slot, ' (', v_n, ' días), ', v_ctx, '.'), p_ip, p_navegador);
  COMMIT;
END $$

-- ---------------------------------------------------------------------
-- Días: concepto y funciones de uno o varios días de un slot
-- p_dias: [{"d": 5, "c": 12, "f": [3, 4]}, ...]
--   c = id de CRONOG_CONCEPTOS; null o el estado base del rol = sin renglón
--   f = funciones del día (reemplaza las anteriores); si falta, no las toca
-- p_operacion: PINCEL | NOVEDAD | FUNCION | ROTACION | DESCANSO
-- p_detalle: texto libre para el log (por ejemplo, el ciclo de la rotación)
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS SP_CRONOG_DIAS_GUARDAR $$
CREATE PROCEDURE SP_CRONOG_DIAS_GUARDAR(
  IN p_id_slot INT UNSIGNED, IN p_dias JSON, IN p_operacion VARCHAR(20), IN p_detalle VARCHAR(150),
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_per CHAR(7); DECLARE v_area INT; DECLARE v_serv INT; DECLARE v_rol VARCHAR(10);
  DECLARE v_ini DATE; DECLARE v_dias INT; DECLARE v_base INT;
  DECLARE v_d1 INT; DECLARE v_d2 INT; DECLARE v_n INT; DECLARE v_lista TEXT;
  DECLARE v_ncon INT; DECLARE v_con INT; DECLARE v_nom TEXT;
  DECLARE v_funs TEXT;
  DECLARE v_ctx TEXT; DECLARE v_txt TEXT; DECLARE v_acc VARCHAR(50);
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  SELECT d.periodo, d.id_area, d.id_servicio, s.rol INTO v_per, v_area, v_serv, v_rol
    FROM CRONOG_SLOTS s JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion WHERE s.id = p_id_slot;
  IF v_per IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El puesto ya no existe: recargá la pantalla.';
  END IF;
  CALL SP_CRONOG_VALIDAR_EDITABLE(v_per, v_area, v_serv);
  IF p_dias IS NULL OR JSON_TYPE(p_dias) <> 'ARRAY' OR JSON_LENGTH(p_dias) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No hay días para guardar.';
  END IF;

  SELECT STR_TO_DATE(CONCAT(periodo, '-01'), '%Y-%m-%d'), dias INTO v_ini, v_dias
    FROM CRONOG_PERIODOS WHERE periodo = v_per;
  SELECT id INTO v_base FROM CRONOG_CONCEPTOS WHERE codigo = IF(v_rol = 'titular', 'T', 'LIB');

  IF EXISTS (SELECT 1 FROM JSON_TABLE(p_dias, '$[*]' COLUMNS (d INT PATH '$.d')) j
              WHERE j.d IS NULL OR j.d < 1 OR j.d > v_dias) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hay días fuera del período.';
  END IF;
  IF EXISTS (SELECT 1 FROM JSON_TABLE(p_dias, '$[*]' COLUMNS (c INT PATH '$.c')) j
              LEFT JOIN CRONOG_CONCEPTOS c ON c.id = j.c
             WHERE j.c IS NOT NULL AND (c.id IS NULL OR c.activo = 0 OR c.uso <> 'crono')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La novedad elegida no se puede asignar en el cronograma.';
  END IF;
  IF EXISTS (SELECT 1 FROM JSON_TABLE(p_dias, '$[*]' COLUMNS (NESTED PATH '$.f[*]' COLUMNS (f INT PATH '$'))) j
              LEFT JOIN funciones_adicionales_area fa ON fa.id = j.f
             WHERE j.f IS NOT NULL AND (fa.id IS NULL OR fa.id_area <> v_area OR fa.activo = 0)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hay funciones que no pertenecen al área o están inactivas.';
  END IF;

  START TRANSACTION;
  -- concepto del día
  DELETE x FROM CRONOG_DIAS x
    JOIN JSON_TABLE(p_dias, '$[*]' COLUMNS (d INT PATH '$.d')) j ON x.fecha = DATE_ADD(v_ini, INTERVAL j.d - 1 DAY)
   WHERE x.id_slot = p_id_slot;
  INSERT INTO CRONOG_DIAS (id_slot, fecha, id_concepto, updated_by)
  SELECT p_id_slot, DATE_ADD(v_ini, INTERVAL j.d - 1 DAY), j.c, p_idUser
    FROM JSON_TABLE(p_dias, '$[*]' COLUMNS (d INT PATH '$.d', c INT PATH '$.c')) j
   WHERE j.c IS NOT NULL AND j.c <> IFNULL(v_base, 0)
   GROUP BY j.d, j.c;
  -- funciones del día (solo los días que traen "f")
  DELETE x FROM CRONOG_DIAS_FUNCIONES x
    JOIN JSON_TABLE(p_dias, '$[*]' COLUMNS (d INT PATH '$.d', hf INT EXISTS PATH '$.f')) j
      ON x.fecha = DATE_ADD(v_ini, INTERVAL j.d - 1 DAY) AND j.hf = 1
   WHERE x.id_slot = p_id_slot;
  INSERT IGNORE INTO CRONOG_DIAS_FUNCIONES (id_slot, fecha, id_funcion, updated_by)
  SELECT p_id_slot, DATE_ADD(v_ini, INTERVAL j.d - 1 DAY), j.f, p_idUser
    FROM JSON_TABLE(p_dias, '$[*]' COLUMNS (d INT PATH '$.d', NESTED PATH '$.f[*]' COLUMNS (f INT PATH '$'))) j
   WHERE j.f IS NOT NULL;
  -- las funciones solo valen en días trabajados
  DELETE f FROM CRONOG_DIAS_FUNCIONES f
    LEFT JOIN CRONOG_DIAS x ON x.id_slot = f.id_slot AND x.fecha = f.fecha
    LEFT JOIN CRONOG_CONCEPTOS c ON c.id = x.id_concepto
   WHERE f.id_slot = p_id_slot
     AND NOT (CASE WHEN x.id IS NULL THEN v_rol = 'titular' ELSE c.cuenta_trabajado = 1 END);

  -- texto del log
  SELECT MIN(j.d), MAX(j.d), COUNT(*), GROUP_CONCAT(j.d ORDER BY j.d SEPARATOR ', '),
         COUNT(DISTINCT IFNULL(j.c, IFNULL(v_base, 0))), MAX(IFNULL(j.c, v_base))
    INTO v_d1, v_d2, v_n, v_lista, v_ncon, v_con
    FROM JSON_TABLE(p_dias, '$[*]' COLUMNS (d INT PATH '$.d', c INT PATH '$.c')) j;
  SELECT CONCAT(COALESCE(c.codigo, NULLIF(TRIM(CONVERT(n.abreviatura USING utf8mb4)), ''), CONCAT('N', n.ID_NOVEDAD)),
                ' (', CONVERT(COALESCE(c.descripcion, n.NOMBRE) USING utf8mb4), ')')
    INTO v_nom FROM CRONOG_CONCEPTOS c LEFT JOIN novedades n ON n.ID_NOVEDAD = c.id_novedad WHERE c.id = v_con;
  SELECT IFNULL(GROUP_CONCAT(DISTINCT CONVERT(fa.nombre USING utf8mb4) ORDER BY fa.nombre SEPARATOR ', '), 'ninguna')
    INTO v_funs
    FROM JSON_TABLE(p_dias, '$[*]' COLUMNS (NESTED PATH '$.f[*]' COLUMNS (f INT PATH '$'))) j
    JOIN funciones_adicionales_area fa ON fa.id = j.f;
  CALL SP_CRONOG_CTX_SLOT(p_id_slot, v_ctx);

  CASE p_operacion
    WHEN 'NOVEDAD' THEN
      SET v_acc = 'Asignación de novedad';
      SET v_txt = CONCAT('asignó la novedad ', v_nom, ' el día ', DATE_ADD(v_ini, INTERVAL v_d1 - 1 DAY), ' del slot ', p_id_slot);
    WHEN 'FUNCION' THEN
      SET v_acc = 'Cambio de funciones';
      SET v_txt = CONCAT('dejó las funciones ', v_funs, ' el día ', DATE_ADD(v_ini, INTERVAL v_d1 - 1 DAY), ' del slot ', p_id_slot);
    WHEN 'ROTACION' THEN
      SET v_acc = 'Rotación de francos';
      SET v_txt = CONCAT('generó la rotación de francos ', IFNULL(p_detalle, ''), ' del ', DATE_ADD(v_ini, INTERVAL v_d1 - 1 DAY),
                         ' al ', DATE_ADD(v_ini, INTERVAL v_d2 - 1 DAY), ' del slot ', p_id_slot);
    WHEN 'DESCANSO' THEN
      SET v_acc = 'Asignación de descansos';
      SET v_txt = CONCAT('asignó descanso los días ', v_lista, ' de ', v_per, ' del slot ', p_id_slot);
    ELSE
      SET v_acc = 'Pintado de días';
      SET v_txt = CONCAT('pintó el rango ', DATE_ADD(v_ini, INTERVAL v_d1 - 1 DAY), ' al ', DATE_ADD(v_ini, INTERVAL v_d2 - 1 DAY),
                         ' del slot ', p_id_slot, IF(v_ncon = 1, CONCAT(' con la novedad ', v_nom), ' con novedades combinadas'),
                         IF(v_funs <> 'ninguna', CONCAT(' y las funciones ', v_funs), ''));
  END CASE;
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_DIAS_GUARDAR', v_acc, 'CRONOG_DIAS', p_id_slot,
       CONCAT(v_txt, ', ', v_ctx, '.'), p_ip, p_navegador);
  COMMIT;
END $$

-- ---------------------------------------------------------------------
-- Copiar el mes anterior en un área y servicio
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS SP_CRONOG_COPIAR_MES $$
CREATE PROCEDURE SP_CRONOG_COPIAR_MES(
  IN p_periodo CHAR(7), IN p_area INT, IN p_servicio INT, IN p_con_francos TINYINT,
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_ant CHAR(7) DEFAULT NULL;
  DECLARE v_ini DATE; DECLARE v_ini_ant DATE; DECLARE v_tope INT;
  DECLARE v_n INT DEFAULT 0;
  DECLARE v_area TEXT; DECLARE v_serv TEXT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  CALL SP_CRONOG_VALIDAR_EDITABLE(p_periodo, p_area, p_servicio);
  SELECT MAX(periodo) INTO v_ant FROM CRONOG_PERIODOS WHERE periodo < p_periodo;
  IF v_ant IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No hay un mes anterior.';
  END IF;
  SET v_ini = STR_TO_DATE(CONCAT(p_periodo, '-01'), '%Y-%m-%d');
  SET v_ini_ant = STR_TO_DATE(CONCAT(v_ant, '-01'), '%Y-%m-%d');
  SET v_tope = LEAST(DAY(LAST_DAY(v_ini)), DAY(LAST_DAY(v_ini_ant)));

  START TRANSACTION;
  -- vaciar lo actual del área y servicio
  DELETE s FROM CRONOG_SLOTS s JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion
   WHERE d.periodo = p_periodo AND d.id_area = p_area AND d.id_servicio_norm = IFNULL(p_servicio, 0);
  -- dotaciones del mes anterior (puestos y dotación mínima)
  INSERT INTO CRONOG_DOTACIONES (periodo, id_area, id_servicio, id_turno, puestos, dotacion_minima, created_by)
  SELECT p_periodo, d.id_area, d.id_servicio, d.id_turno, d.puestos, d.dotacion_minima, p_idUser
    FROM CRONOG_DOTACIONES d
   WHERE d.periodo = v_ant AND d.id_area = p_area AND d.id_servicio_norm = IFNULL(p_servicio, 0)
  ON DUPLICATE KEY UPDATE puestos = VALUES(puestos), dotacion_minima = VALUES(dotacion_minima), updated_by = p_idUser;
  -- personas
  INSERT INTO CRONOG_SLOTS (id_dotacion, orden, legajo, id_tramo, rol, created_by)
  SELECT dn.id, s.orden, s.legajo, s.id_tramo, s.rol, p_idUser
    FROM CRONOG_SLOTS s
    JOIN CRONOG_DOTACIONES d  ON d.id = s.id_dotacion
    JOIN CRONOG_DOTACIONES dn ON dn.periodo = p_periodo AND dn.id_area = d.id_area
                             AND dn.id_servicio_norm = d.id_servicio_norm AND dn.id_turno = d.id_turno
   WHERE d.periodo = v_ant AND d.id_area = p_area AND d.id_servicio_norm = IFNULL(p_servicio, 0);
  SET v_n = ROW_COUNT();
  -- días y funciones, mismo número de día
  IF p_con_francos = 1 THEN
    INSERT INTO CRONOG_DIAS (id_slot, fecha, id_concepto, updated_by)
    SELECT sn.id, DATE_ADD(v_ini, INTERVAL DAY(x.fecha) - 1 DAY), x.id_concepto, p_idUser
      FROM CRONOG_DIAS x
      JOIN CRONOG_SLOTS s ON s.id = x.id_slot
      JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion
      JOIN CRONOG_DOTACIONES dn ON dn.periodo = p_periodo AND dn.id_area = d.id_area
                               AND dn.id_servicio_norm = d.id_servicio_norm AND dn.id_turno = d.id_turno
      JOIN CRONOG_SLOTS sn ON sn.id_dotacion = dn.id AND sn.legajo = s.legajo
     WHERE d.periodo = v_ant AND d.id_area = p_area AND d.id_servicio_norm = IFNULL(p_servicio, 0)
       AND DAY(x.fecha) <= v_tope;
    INSERT INTO CRONOG_DIAS_FUNCIONES (id_slot, fecha, id_funcion, updated_by)
    SELECT sn.id, DATE_ADD(v_ini, INTERVAL DAY(x.fecha) - 1 DAY), x.id_funcion, p_idUser
      FROM CRONOG_DIAS_FUNCIONES x
      JOIN CRONOG_SLOTS s ON s.id = x.id_slot
      JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion
      JOIN CRONOG_DOTACIONES dn ON dn.periodo = p_periodo AND dn.id_area = d.id_area
                               AND dn.id_servicio_norm = d.id_servicio_norm AND dn.id_turno = d.id_turno
      JOIN CRONOG_SLOTS sn ON sn.id_dotacion = dn.id AND sn.legajo = s.legajo
     WHERE d.periodo = v_ant AND d.id_area = p_area AND d.id_servicio_norm = IFNULL(p_servicio, 0)
       AND DAY(x.fecha) <= v_tope;
  END IF;

  SELECT CONVERT(NOMBRE USING utf8mb4) INTO v_area FROM areas WHERE ID_AREA = p_area;
  SELECT CONVERT(NOMBRE USING utf8mb4) INTO v_serv FROM servicios WHERE ID_SERVICIOS = p_servicio;
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_COPIAR_MES', 'Copia del mes anterior', 'CRONOG_SLOTS', NULL,
       CONCAT('copió ', v_n, ' asignaciones de ', v_ant, ' a ', p_periodo,
              IF(p_con_francos = 1, ' con descansos, novedades y funciones', ' sin descansos'),
              ', ', CONCAT_WS(', ', CONCAT('del area ', v_area), IF(v_serv IS NULL, NULL, CONCAT('del servicio ', v_serv))), '.'),
       p_ip, p_navegador);
  COMMIT;
  SELECT v_n AS copiadas, v_ant AS periodo_origen;
END $$

-- ---------------------------------------------------------------------
-- Deshacer: deja uno o más turnos de un área y servicio como estaban
-- p_estado: [{"turno": 2, "puestos": 3, "dotacionMinima": 1,
--             "slots": [{"legajo": 433, "rol": "titular",
--                        "novedades": [[3, 12], [4, 12]], "funciones": [[5, 1]]}]}]
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS SP_CRONOG_TURNO_RESTAURAR $$
CREATE PROCEDURE SP_CRONOG_TURNO_RESTAURAR(
  IN p_periodo CHAR(7), IN p_area INT, IN p_servicio INT, IN p_estado JSON,
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_i INT DEFAULT 0;
  DECLARE v_total INT;
  DECLARE v_turno INT; DECLARE v_puestos INT; DECLARE v_min INT; DECLARE v_slots JSON;
  DECLARE v_dot INT UNSIGNED;
  DECLARE v_ini DATE; DECLARE v_dias INT;
  DECLARE v_nombres TEXT DEFAULT NULL;
  DECLARE v_area TEXT; DECLARE v_serv TEXT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  CALL SP_CRONOG_VALIDAR_EDITABLE(p_periodo, p_area, p_servicio);
  IF p_estado IS NULL OR JSON_TYPE(p_estado) <> 'ARRAY' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No hay nada para deshacer.';
  END IF;
  SELECT STR_TO_DATE(CONCAT(periodo, '-01'), '%Y-%m-%d'), dias INTO v_ini, v_dias FROM CRONOG_PERIODOS WHERE periodo = p_periodo;
  SET v_total = JSON_LENGTH(p_estado);

  START TRANSACTION;
  WHILE v_i < v_total DO
    SET v_turno   = JSON_EXTRACT(p_estado, CONCAT('$[', v_i, '].turno'));
    SET v_puestos = IFNULL(JSON_EXTRACT(p_estado, CONCAT('$[', v_i, '].puestos')), 3);
    SET v_min     = IFNULL(JSON_EXTRACT(p_estado, CONCAT('$[', v_i, '].dotacionMinima')), 0);
    SET v_slots   = IFNULL(JSON_EXTRACT(p_estado, CONCAT('$[', v_i, '].slots')), JSON_ARRAY());
    CALL SP_CRONOG_DOTACION_OBTENER(p_periodo, p_area, p_servicio, v_turno, p_idUser, v_dot);

    DELETE FROM CRONOG_SLOTS WHERE id_dotacion = v_dot;
    UPDATE CRONOG_DOTACIONES
       SET puestos = GREATEST(v_puestos, JSON_LENGTH(v_slots), 1), dotacion_minima = LEAST(v_min, GREATEST(v_puestos, JSON_LENGTH(v_slots), 1)),
           updated_by = p_idUser
     WHERE id = v_dot;
    INSERT INTO CRONOG_SLOTS (id_dotacion, orden, legajo, id_tramo, rol, created_by)
    SELECT v_dot, j.ord, j.legajo,
           (SELECT vd.id FROM vinculosxpersonal vp JOIN vinculos_dependencia vd ON vd.id_vinculo = vp.id
             WHERE vp.legajo = j.legajo AND vd.activo = 1 AND vp.deleted_at IS NULL
             ORDER BY vd.fecha_desde DESC, vd.id DESC LIMIT 1),
           IF(j.rol = 'apoyo', 'apoyo', 'titular'), p_idUser
      FROM JSON_TABLE(v_slots, '$[*]' COLUMNS (ord FOR ORDINALITY, legajo INT PATH '$.legajo', rol VARCHAR(10) PATH '$.rol')) j;
    INSERT INTO CRONOG_DIAS (id_slot, fecha, id_concepto, updated_by)
    SELECT s.id, DATE_ADD(v_ini, INTERVAL j.d - 1 DAY), j.c, p_idUser
      FROM JSON_TABLE(v_slots, '$[*]' COLUMNS (legajo INT PATH '$.legajo',
             NESTED PATH '$.novedades[*]' COLUMNS (d INT PATH '$[0]', c INT PATH '$[1]'))) j
      JOIN CRONOG_SLOTS s ON s.id_dotacion = v_dot AND s.legajo = j.legajo
      JOIN CRONOG_CONCEPTOS cc ON cc.id = j.c
     WHERE j.d BETWEEN 1 AND v_dias;
    INSERT IGNORE INTO CRONOG_DIAS_FUNCIONES (id_slot, fecha, id_funcion, updated_by)
    SELECT s.id, DATE_ADD(v_ini, INTERVAL j.d - 1 DAY), j.f, p_idUser
      FROM JSON_TABLE(v_slots, '$[*]' COLUMNS (legajo INT PATH '$.legajo',
             NESTED PATH '$.funciones[*]' COLUMNS (d INT PATH '$[0]', f INT PATH '$[1]'))) j
      JOIN CRONOG_SLOTS s ON s.id_dotacion = v_dot AND s.legajo = j.legajo
      JOIN funciones_adicionales_area fa ON fa.id = j.f
     WHERE j.d BETWEEN 1 AND v_dias;

    SET v_nombres = CONCAT_WS(', ', v_nombres, (SELECT CONVERT(nombre USING utf8mb4) FROM turnos_areas WHERE id = v_turno));
    SET v_i = v_i + 1;
  END WHILE;

  SELECT CONVERT(NOMBRE USING utf8mb4) INTO v_area FROM areas WHERE ID_AREA = p_area;
  SELECT CONVERT(NOMBRE USING utf8mb4) INTO v_serv FROM servicios WHERE ID_SERVICIOS = p_servicio;
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_TURNO_RESTAURAR', 'Deshacer', 'CRONOG_SLOTS', NULL,
       CONCAT('deshizo el último cambio', ', ', CONCAT_WS(', ', CONCAT('del area ', v_area),
              IF(v_serv IS NULL, NULL, CONCAT('del servicio ', v_serv)), CONCAT('del turno ', v_nombres),
              CONCAT('del período ', p_periodo)), '.'),
       p_ip, p_navegador);
  COMMIT;
END $$

-- ---------------------------------------------------------------------
-- Configuración (solo administradores; el controlador valida el rol)
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS SP_CRONOG_CONCEPTO_EDITAR $$
CREATE PROCEDURE SP_CRONOG_CONCEPTO_EDITAR(
  IN p_id INT, IN p_campo VARCHAR(30), IN p_valor VARCHAR(20),
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_nom TEXT; DECLARE v_ant VARCHAR(20); DECLARE v_cod VARCHAR(10);
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  SELECT c.codigo, CONVERT(COALESCE(c.descripcion, n.NOMBRE) USING utf8mb4),
         CASE p_campo
           WHEN 'familia' THEN c.familia WHEN 'uso' THEN c.uso
           WHEN 'cuenta_trabajado' THEN c.cuenta_trabajado WHEN 'cuenta_descanso' THEN c.cuenta_descanso
           WHEN 'descuenta_regimen' THEN c.descuenta_regimen WHEN 'genera_novedad' THEN c.genera_novedad
           WHEN 'requiere_respaldo' THEN c.requiere_respaldo WHEN 'frecuente' THEN c.frecuente END
    INTO v_cod, v_nom, v_ant
    FROM CRONOG_CONCEPTOS c LEFT JOIN novedades n ON n.ID_NOVEDAD = c.id_novedad WHERE c.id = p_id;
  IF v_nom IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El concepto no existe.';
  END IF;
  IF p_campo IN ('cuenta_trabajado','cuenta_descanso','descuenta_regimen','genera_novedad','requiere_respaldo','frecuente')
     AND p_valor NOT IN ('0','1') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Valor inválido.';
  END IF;
  IF v_cod IN ('T','LIB') AND p_campo IN ('cuenta_trabajado','uso','familia') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los estados base no se pueden modificar en ese dato.';
  END IF;

  START TRANSACTION;
  CASE p_campo
    WHEN 'familia' THEN UPDATE CRONOG_CONCEPTOS SET familia = p_valor, updated_by = p_idUser WHERE id = p_id;
    WHEN 'uso' THEN UPDATE CRONOG_CONCEPTOS SET uso = p_valor, frecuente = IF(p_valor = 'crono', frecuente, 0), updated_by = p_idUser WHERE id = p_id;
    WHEN 'cuenta_trabajado' THEN UPDATE CRONOG_CONCEPTOS SET cuenta_trabajado = p_valor, updated_by = p_idUser WHERE id = p_id;
    WHEN 'cuenta_descanso' THEN UPDATE CRONOG_CONCEPTOS SET cuenta_descanso = p_valor, updated_by = p_idUser WHERE id = p_id;
    WHEN 'descuenta_regimen' THEN UPDATE CRONOG_CONCEPTOS SET descuenta_regimen = p_valor, updated_by = p_idUser WHERE id = p_id;
    WHEN 'genera_novedad' THEN UPDATE CRONOG_CONCEPTOS SET genera_novedad = p_valor, updated_by = p_idUser WHERE id = p_id;
    WHEN 'requiere_respaldo' THEN UPDATE CRONOG_CONCEPTOS SET requiere_respaldo = p_valor, updated_by = p_idUser WHERE id = p_id;
    WHEN 'frecuente' THEN UPDATE CRONOG_CONCEPTOS SET frecuente = p_valor, updated_by = p_idUser WHERE id = p_id;
    ELSE SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dato no editable.';
  END CASE;
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_CONCEPTO_EDITAR', 'Configuración de novedad', 'CRONOG_CONCEPTOS', p_id,
       CONCAT('cambió en la novedad ', v_nom, ' el dato ', p_campo, ' de ', IFNULL(v_ant, 'vacío'), ' a ', p_valor, '.'),
       p_ip, p_navegador);
  COMMIT;
END $$

DROP PROCEDURE IF EXISTS SP_CRONOG_FERIADO_EDITAR $$
CREATE PROCEDURE SP_CRONOG_FERIADO_EDITAR(
  IN p_id_evento INT, IN p_campo VARCHAR(20), IN p_valor VARCHAR(45),
  IN p_idUser BIGINT UNSIGNED, IN p_ip VARCHAR(45), IN p_navegador VARCHAR(255))
BEGIN
  DECLARE v_tit TEXT; DECLARE v_fecha DATE;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  SELECT CONVERT(tituloEvento USING utf8mb4), DATE(fechaEvento) INTO v_tit, v_fecha
    FROM eventos_programados WHERE idEvento = p_id_evento AND tipoEvento LIKE 'Feriado%';
  IF v_tit IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El feriado no existe.';
  END IF;

  START TRANSACTION;
  IF p_campo = 'caracter' THEN
    IF p_valor NOT IN ('inamovible','trasladable','puente','nolab') THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Carácter inválido.';
    END IF;
    UPDATE eventos_programados SET caracter = p_valor WHERE idEvento = p_id_evento;
  ELSEIF p_campo = 'verificado' THEN
    UPDATE eventos_programados SET verificado = IF(p_valor = '1', 1, 0) WHERE idEvento = p_id_evento;
  ELSE
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dato no editable.';
  END IF;
  CALL SP_CRONOG_LOG(p_idUser, 'SP_CRONOG_FERIADO_EDITAR', 'Configuración de feriado', 'eventos_programados', p_id_evento,
       CONCAT('cambió en el feriado ', v_tit, ' del ', v_fecha, ' el dato ', p_campo, ' a ', p_valor, '.'), p_ip, p_navegador);
  COMMIT;
END $$

DELIMITER ;

DELIMITER $$

-- Ubicación de un slot (para validar permisos por área en el controlador)
DROP PROCEDURE IF EXISTS SP_CRONOG_SLOT_UBICAR $$
CREATE PROCEDURE SP_CRONOG_SLOT_UBICAR(IN p_id_slot INT UNSIGNED)
BEGIN
  SELECT s.id AS id_slot, d.periodo, d.id_area, d.id_servicio, d.id_turno
    FROM CRONOG_SLOTS s JOIN CRONOG_DOTACIONES d ON d.id = s.id_dotacion
   WHERE s.id = p_id_slot;
END $$

DELIMITER ;
