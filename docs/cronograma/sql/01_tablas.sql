-- =====================================================================
-- Módulo Cronograma · Fase 1 · Tablas CRONOG_
-- ESTADO: PROPUESTA. No ejecutar sin aprobación.
--
-- No modifica ninguna tabla existente. Solo crea tablas nuevas que
-- referencian (por clave foránea) a catálogos actuales:
--   areas, servicios, turnos_areas, funciones_adicionales_area,
--   novedades, empleados, vinculos_dependencia.
-- No referencia ni toca tablas de descriptivos.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Períodos (meses con los que trabaja el módulo)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CRONOG_PERIODOS` (
  `periodo`       CHAR(7)           NOT NULL COMMENT 'AAAA-MM',
  `anio`          SMALLINT UNSIGNED NOT NULL,
  `mes`           TINYINT UNSIGNED  NOT NULL,
  `dias`          TINYINT UNSIGNED  NOT NULL,
  `primer_dia`    TINYINT UNSIGNED  NOT NULL COMMENT '0 = domingo',
  `visible`       TINYINT(1)        NOT NULL DEFAULT 1 COMMENT 'Se muestra en el selector',
  `observaciones` VARCHAR(255)      DEFAULT NULL,
  `created_by`    BIGINT UNSIGNED   DEFAULT NULL,
  `created_at`    DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME          DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`periodo`),
  CONSTRAINT `chk_cronog_per_mes` CHECK (`mes` BETWEEN 1 AND 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 2. Conceptos del cronograma
--    Qué puede valer un día de la grilla y cómo se comporta.
--    - id_novedad NULL  => estado propio del cronograma (Trabaja, Descanso,
--      Libre, Sin definir). Es informativo: no es novedad de sueldo.
--    - id_novedad con valor => novedad existente de la tabla `novedades`.
--      Nombre, código de liquidación, unidad, tope y abreviatura se leen
--      siempre de `novedades`; acá solo va el comportamiento en la grilla.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CRONOG_CONCEPTOS` (
  `id`               INT          NOT NULL AUTO_INCREMENT,
  `id_novedad`       INT          DEFAULT NULL,
  `codigo`           VARCHAR(10)  DEFAULT NULL COMMENT 'Solo estados propios: T, DES, LIB, SIND',
  `sigla`            VARCHAR(6)   DEFAULT NULL COMMENT 'Solo estados propios; las novedades usan novedades.abreviatura',
  `descripcion`      VARCHAR(100) DEFAULT NULL COMMENT 'Solo estados propios',
  `familia`          ENUM('trab','tesp','desc','vac','sal','per','neg','esp','lib','sind','adic')
                                  NOT NULL COMMENT 'Define el color de la celda',
  `uso`              ENUM('crono','auto','manual') NOT NULL DEFAULT 'crono'
                                  COMMENT 'crono = se asigna en la grilla; auto = lo calcula el sistema; manual = se carga en Novedades',
  `cuenta_trabajado` TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Suma a dotación y horas',
  `cuenta_descanso`  TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Vale como descanso para el control de 7 días',
  `descuenta_regimen` TINYINT(1)  NOT NULL DEFAULT 0 COMMENT 'Descuenta del régimen semanal (horas adicionales)',
  `genera_novedad`   TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Se informa a sueldos en el cierre',
  `requiere_respaldo` TINYINT(1)  NOT NULL DEFAULT 0 COMMENT 'Pide certificado o comprobante',
  `frecuente`        TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Aparece en la lista corta del desplegable',
  `activo`           TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_by`       BIGINT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cronog_con_novedad` (`id_novedad`),
  UNIQUE KEY `uk_cronog_con_codigo` (`codigo`),
  CONSTRAINT `fk_cronog_con_novedad` FOREIGN KEY (`id_novedad`) REFERENCES `novedades` (`ID_NOVEDAD`),
  CONSTRAINT `chk_cronog_con_origen` CHECK (
    (`id_novedad` IS NOT NULL AND `codigo` IS NULL) OR
    (`id_novedad` IS NULL AND `codigo` IS NOT NULL AND `sigla` IS NOT NULL AND `descripcion` IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 3. Dotaciones
--    Un renglón por período + área + servicio + turno: cuántos puestos
--    tiene el turno y cuál es su dotación mínima.
--    id_servicio NULL = área sin servicios (equivale a "General").
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CRONOG_DOTACIONES` (
  `id`               INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `periodo`          CHAR(7)          NOT NULL,
  `id_area`          INT              NOT NULL,
  `id_servicio`      INT              DEFAULT NULL,
  `id_servicio_norm` INT GENERATED ALWAYS AS (IFNULL(`id_servicio`, 0)) STORED,
  `id_turno`         INT              NOT NULL,
  `puestos`          TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `dotacion_minima`  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `created_by`       BIGINT UNSIGNED  DEFAULT NULL,
  `created_at`       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME         DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_by`       BIGINT UNSIGNED  DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cronog_dot` (`periodo`, `id_area`, `id_servicio_norm`, `id_turno`),
  KEY `idx_cronog_dot_area` (`id_area`, `id_servicio`),
  KEY `idx_cronog_dot_turno` (`id_turno`),
  CONSTRAINT `fk_cronog_dot_periodo`  FOREIGN KEY (`periodo`)     REFERENCES `CRONOG_PERIODOS` (`periodo`),
  CONSTRAINT `fk_cronog_dot_area`     FOREIGN KEY (`id_area`)     REFERENCES `areas` (`ID_AREA`),
  CONSTRAINT `fk_cronog_dot_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`ID_SERVICIOS`),
  CONSTRAINT `fk_cronog_dot_turno`    FOREIGN KEY (`id_turno`)    REFERENCES `turnos_areas` (`id`),
  CONSTRAINT `chk_cronog_dot_minima`  CHECK (`dotacion_minima` <= `puestos`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 4. Slots (puesto ocupado por una persona)
--    Solo existe el renglón cuando hay una persona asignada.
--    Vacantes = puestos de la dotación - slots cargados.
--    Guarda legajo e id de tramo (vinculos_dependencia.id).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CRONOG_SLOTS` (
  `id`          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `id_dotacion` INT UNSIGNED     NOT NULL,
  `orden`       TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Posición del puesto dentro del turno',
  `legajo`      INT              NOT NULL,
  `id_tramo`    BIGINT           DEFAULT NULL COMMENT 'Tramo vigente al asignar',
  `rol`         ENUM('titular','apoyo') NOT NULL DEFAULT 'titular'
                COMMENT 'titular: trabaja todo día sin novedad; apoyo: solo los días marcados',
  `created_by`  BIGINT UNSIGNED  DEFAULT NULL,
  `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME         DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_by`  BIGINT UNSIGNED  DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cronog_slot_persona` (`id_dotacion`, `legajo`),
  KEY `idx_cronog_slot_orden` (`id_dotacion`, `orden`),
  KEY `idx_cronog_slot_legajo` (`legajo`),
  KEY `idx_cronog_slot_tramo` (`id_tramo`),
  CONSTRAINT `fk_cronog_slot_dotacion` FOREIGN KEY (`id_dotacion`) REFERENCES `CRONOG_DOTACIONES` (`id`),
  CONSTRAINT `fk_cronog_slot_legajo`   FOREIGN KEY (`legajo`)      REFERENCES `empleados` (`LEGAJO`),
  CONSTRAINT `fk_cronog_slot_tramo`    FOREIGN KEY (`id_tramo`)    REFERENCES `vinculos_dependencia` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 5. Días con concepto distinto del estado base
--    Estado base: titular = Trabaja; apoyo = Libre. Un día en estado
--    base no tiene renglón.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CRONOG_DIAS` (
  `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `id_slot`     INT UNSIGNED    NOT NULL,
  `fecha`       DATE            NOT NULL,
  `id_concepto` INT             NOT NULL,
  `updated_by`  BIGINT UNSIGNED DEFAULT NULL,
  `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cronog_dia` (`id_slot`, `fecha`),
  KEY `idx_cronog_dia_fecha` (`fecha`),
  KEY `idx_cronog_dia_concepto` (`id_concepto`),
  CONSTRAINT `fk_cronog_dia_slot`     FOREIGN KEY (`id_slot`)     REFERENCES `CRONOG_SLOTS` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cronog_dia_concepto` FOREIGN KEY (`id_concepto`) REFERENCES `CRONOG_CONCEPTOS` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 6. Funciones adicionales por día (varias por día)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CRONOG_DIAS_FUNCIONES` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `id_slot`    INT UNSIGNED    NOT NULL,
  `fecha`      DATE            NOT NULL,
  `id_funcion` INT             NOT NULL,
  `updated_by` BIGINT UNSIGNED DEFAULT NULL,
  `updated_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cronog_dfun` (`id_slot`, `fecha`, `id_funcion`),
  KEY `idx_cronog_dfun_fecha` (`fecha`),
  KEY `idx_cronog_dfun_funcion` (`id_funcion`),
  CONSTRAINT `fk_cronog_dfun_slot`    FOREIGN KEY (`id_slot`)    REFERENCES `CRONOG_SLOTS` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cronog_dfun_funcion` FOREIGN KEY (`id_funcion`) REFERENCES `funciones_adicionales_area` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 7. Publicaciones (una por versión publicada de período + área + servicio)
--    `contenido` guarda la foto de lo publicado, para que el personal vea
--    la versión publicada y no el borrador en edición.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CRONOG_PUBLICACIONES` (
  `id`               INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `periodo`          CHAR(7)           NOT NULL,
  `id_area`          INT               NOT NULL,
  `id_servicio`      INT               DEFAULT NULL,
  `id_servicio_norm` INT GENERATED ALWAYS AS (IFNULL(`id_servicio`, 0)) STORED,
  `version`          SMALLINT UNSIGNED NOT NULL,
  `contenido`        JSON              DEFAULT NULL,
  `observaciones`    VARCHAR(500)      DEFAULT NULL COMMENT 'Puntos de la revisión previa aceptados al publicar',
  `publicado_por`    BIGINT UNSIGNED   NOT NULL,
  `publicado_at`     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cronog_pub` (`periodo`, `id_area`, `id_servicio_norm`, `version`),
  CONSTRAINT `fk_cronog_pub_periodo`  FOREIGN KEY (`periodo`)     REFERENCES `CRONOG_PERIODOS` (`periodo`),
  CONSTRAINT `fk_cronog_pub_area`     FOREIGN KEY (`id_area`)     REFERENCES `areas` (`ID_AREA`),
  CONSTRAINT `fk_cronog_pub_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`ID_SERVICIOS`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 8. Acuses de recibo (uno por persona y período + área + servicio)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CRONOG_ACUSES` (
  `id`               INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `periodo`          CHAR(7)           NOT NULL,
  `id_area`          INT               NOT NULL,
  `id_servicio`      INT               DEFAULT NULL,
  `id_servicio_norm` INT GENERATED ALWAYS AS (IFNULL(`id_servicio`, 0)) STORED,
  `legajo`           INT               NOT NULL,
  `id_tramo`         BIGINT            DEFAULT NULL,
  `version_acusada`  SMALLINT UNSIGNED NOT NULL,
  `origen`           ENUM('COLABORADOR','COORDINADOR') NOT NULL
                     COMMENT 'Quién lo registró: el colaborador al abrirlo o el coordinador al entregarlo firmado',
  `registrado_por`   BIGINT UNSIGNED   NOT NULL,
  `acusado_at`       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip`               VARCHAR(45)       DEFAULT NULL,
  `navegador`        VARCHAR(255)      DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cronog_acu` (`periodo`, `id_area`, `id_servicio_norm`, `legajo`),
  KEY `idx_cronog_acu_legajo` (`legajo`),
  CONSTRAINT `fk_cronog_acu_periodo`  FOREIGN KEY (`periodo`)     REFERENCES `CRONOG_PERIODOS` (`periodo`),
  CONSTRAINT `fk_cronog_acu_area`     FOREIGN KEY (`id_area`)     REFERENCES `areas` (`ID_AREA`),
  CONSTRAINT `fk_cronog_acu_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`ID_SERVICIOS`),
  CONSTRAINT `fk_cronog_acu_legajo`   FOREIGN KEY (`legajo`)      REFERENCES `empleados` (`LEGAJO`),
  CONSTRAINT `fk_cronog_acu_tramo`    FOREIGN KEY (`id_tramo`)    REFERENCES `vinculos_dependencia` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 9. Cierres (envío de novedades y bloqueo de período + área + servicio)
--    Reabrir no borra el renglón: completa reabierto_*. Un cierre está
--    vigente mientras reabierto_at sea NULL.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CRONOG_CIERRES` (
  `id`                 INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `periodo`            CHAR(7)         NOT NULL,
  `id_area`            INT             NOT NULL,
  `id_servicio`        INT             DEFAULT NULL,
  `id_servicio_norm`   INT GENERATED ALWAYS AS (IFNULL(`id_servicio`, 0)) STORED,
  `novedades_enviadas` INT UNSIGNED    NOT NULL DEFAULT 0,
  `cerrado_por`        BIGINT UNSIGNED NOT NULL,
  `cerrado_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reabierto_por`      BIGINT UNSIGNED DEFAULT NULL,
  `reabierto_at`       DATETIME        DEFAULT NULL,
  `motivo_reapertura`  VARCHAR(500)    DEFAULT NULL,
  `vigente_key`        TINYINT GENERATED ALWAYS AS (IF(`reabierto_at` IS NULL, 1, NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cronog_cie_vigente` (`periodo`, `id_area`, `id_servicio_norm`, `vigente_key`),
  CONSTRAINT `fk_cronog_cie_periodo`  FOREIGN KEY (`periodo`)     REFERENCES `CRONOG_PERIODOS` (`periodo`),
  CONSTRAINT `fk_cronog_cie_area`     FOREIGN KEY (`id_area`)     REFERENCES `areas` (`ID_AREA`),
  CONSTRAINT `fk_cronog_cie_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`ID_SERVICIOS`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
