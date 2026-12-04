<?php
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2))->load();
require_once dirname(__DIR__, 2) . '/config/database.php';

$pdo = Database::conectar();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS eventos (
        id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(150) NOT NULL, slug VARCHAR(150) NOT NULL UNIQUE,
        anio SMALLINT NOT NULL, descripcion TEXT NULL, estado VARCHAR(20) NOT NULL DEFAULT 'proximo',
        registro_abierto TINYINT(1) NOT NULL DEFAULT 0, creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS eventos_participaciones (
        id INT AUTO_INCREMENT PRIMARY KEY, evento_id INT NOT NULL, usuario_id INT NOT NULL, modalidad VARCHAR(60) NOT NULL,
        institucion VARCHAR(255) NULL, carrera VARCHAR(255) NULL, semestre VARCHAR(50) NULL, nivel_estudios VARCHAR(100) NULL,
        estado VARCHAR(30) NOT NULL DEFAULT 'incompleto', creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY evento_usuario_modalidad (evento_id, usuario_id, modalidad),
        KEY idx_evento_usuario (evento_id, usuario_id),
        CONSTRAINT fk_participacion_evento FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE,
        CONSTRAINT fk_participacion_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $columnasParticipacion = array_column($pdo->query("SHOW COLUMNS FROM eventos_participaciones")->fetchAll(), 'Field');
    if (!in_array('comprobante_estudiante_ruta', $columnasParticipacion, true)) $pdo->exec("ALTER TABLE eventos_participaciones ADD COLUMN comprobante_estudiante_ruta VARCHAR(255) NULL");
    if (!in_array('validado_por', $columnasParticipacion, true)) $pdo->exec("ALTER TABLE eventos_participaciones ADD COLUMN validado_por INT NULL");
    if (!in_array('fecha_validacion', $columnasParticipacion, true)) $pdo->exec("ALTER TABLE eventos_participaciones ADD COLUMN fecha_validacion DATETIME NULL");

    $pdo->prepare("INSERT INTO eventos (nombre, slug, anio, descripcion, estado, registro_abierto)
                   VALUES ('CCTI 2025', 'ccti-2025', 2025, 'Edición histórica del congreso.', 'pasado', 0)
                   ON DUPLICATE KEY UPDATE nombre=VALUES(nombre)")->execute();
    $pdo->prepare("INSERT INTO eventos (nombre, slug, anio, descripcion, estado, registro_abierto)
                   VALUES ('CCETI 2027', 'cceti-2027', 2027, 'Nueva edición del congreso.', 'actual', 1)
                   ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), estado='actual', registro_abierto=1")->execute();
    $pdo->exec("UPDATE eventos SET estado = CASE WHEN slug = 'cceti-2027' THEN 'actual' ELSE 'pasado' END");
    $eventos = $pdo->query("SELECT slug, id FROM eventos")->fetchAll(PDO::FETCH_KEY_PAIR);
    $e2025 = (int)$eventos['ccti-2025']; $e2027 = (int)$eventos['cceti-2027'];

    foreach (['areas_tematicas', 'resumenes', 'pagos', 'extensos', 'revisiones', 'evaluaciones_extensos'] as $tabla) {
        $columnas = $pdo->query("SHOW COLUMNS FROM `$tabla` LIKE 'evento_id'")->fetchAll();
        if (!$columnas) $pdo->exec("ALTER TABLE `$tabla` ADD COLUMN evento_id INT NULL, ADD KEY idx_{$tabla}_evento (evento_id)");
        $pdo->exec("UPDATE `$tabla` SET evento_id = $e2025 WHERE evento_id IS NULL OR evento_id = 0");
    }

    // El nombre de un área puede repetirse en ediciones diferentes.
    $indiceNombre = $pdo->query("SHOW INDEX FROM areas_tematicas WHERE Key_name = 'nombre_area'")->fetchAll();
    if ($indiceNombre) {
        $pdo->exec("ALTER TABLE areas_tematicas DROP INDEX nombre_area, ADD UNIQUE KEY uniq_area_evento_nombre (evento_id, nombre_area)");
    }

    // El catálogo de áreas se replica para que 2027 empiece sin participantes ni trabajos, pero con opciones configurables.
    $areas2027 = $pdo->prepare("SELECT COUNT(*) FROM areas_tematicas WHERE evento_id = ?"); $areas2027->execute([$e2027]);
    if (!(int)$areas2027->fetchColumn()) {
        $pdo->exec("INSERT INTO areas_tematicas (nombre_area, descripcion, evento_id)
                    SELECT nombre_area, descripcion, $e2027 FROM areas_tematicas WHERE evento_id = $e2025");
    }

    $sql = "INSERT IGNORE INTO eventos_participaciones (evento_id, usuario_id, modalidad, institucion, estado)
            SELECT $e2025, ur.usuario_id,
              CASE r.nombre_rol WHEN 'Autor' THEN 'autor' WHEN 'Asistente con Cartel' THEN 'cartel'
                WHEN 'Asistente' THEN 'asistente' WHEN 'Administrador' THEN 'administrador'
                WHEN 'Coordinador' THEN 'coordinador' WHEN 'Coordinador de Area' THEN 'coordinador_area'
                WHEN 'Revisor de Pagos' THEN 'revisor_pagos' WHEN 'Revisor de Extensos' THEN 'revisor_extensos'
                ELSE 'participante' END,
              u.institucion_procedencia, 'activo'
            FROM usuario_roles ur JOIN roles r ON r.id = ur.rol_id JOIN usuarios u ON u.id = ur.usuario_id";
    $pdo->exec($sql);
    echo "Migración de eventos aplicada.\n";
} catch (Throwable $e) { throw $e; }
