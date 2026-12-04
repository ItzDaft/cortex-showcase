<?php

class Evento {
    public static function todos(): array { return Database::conectar()->query('SELECT * FROM eventos ORDER BY anio DESC')->fetchAll(); }

    public static function disponiblesParaUsuario(int $usuarioId, array $roles): array {
        $rolesInternos = ['Administrador','Coordinador','Coordinador de Area','Revisor de Pagos','Revisor de Extensos'];
        if (array_intersect($roles, $rolesInternos)) return self::todos();
        $pdo = Database::conectar();
        $sql = "SELECT DISTINCT e.* FROM eventos e LEFT JOIN eventos_participaciones ep ON ep.evento_id = e.id AND ep.usuario_id = :usuario_id WHERE ep.id IS NOT NULL OR (e.estado = 'actual' AND e.registro_abierto = 1) ORDER BY e.anio DESC";
        $stmt = $pdo->prepare($sql); $stmt->execute(['usuario_id' => $usuarioId]); return $stmt->fetchAll();
    }

    public static function seleccionadoId(): ?int {
        // Participantes no cambian el contexto operativo: siempre trabajan con
        // la edición vigente y consultan las anteriores desde su historial.
        // Solo el personal que gestiona o evalúa información elige una edición.
        $rolesInternos = ['Administrador', 'Coordinador', 'Coordinador de Area', 'Revisor de Pagos', 'Revisor de Extensos'];
        if (isset($_SESSION['usuario_id']) && !array_intersect($_SESSION['usuario_roles'] ?? [], $rolesInternos)) {
            $actual = self::actual();
            return $actual ? (int)$actual['id'] : null;
        }
        if (!empty($_SESSION['evento_panel_id'])) return (int)$_SESSION['evento_panel_id'];
        $actual = self::actual(); return $actual ? (int)$actual['id'] : null;
    }

    public static function seleccionado(): ?array {
        $id = self::seleccionadoId(); if (!$id) return null;
        $stmt = Database::conectar()->prepare('SELECT * FROM eventos WHERE id = ?'); $stmt->execute([$id]); return $stmt->fetch() ?: null;
    }
    public static function actual(): ?array {
        $pdo = Database::conectar();
        $stmt = $pdo->query("SELECT * FROM eventos WHERE estado = 'actual' ORDER BY anio DESC LIMIT 1");
        return $stmt->fetch() ?: null;
    }

    public static function edicionesPasadasParaUsuario(int $usuarioId): array {
        $pdo = Database::conectar();
        $sql = "SELECT e.*, GROUP_CONCAT(DISTINCT ep.modalidad ORDER BY ep.modalidad SEPARATOR ', ') AS modalidades,
                       COUNT(DISTINCT ep.id) AS participaciones
                FROM eventos e
                LEFT JOIN eventos_participaciones ep ON ep.evento_id = e.id AND ep.usuario_id = :usuario_id
                WHERE e.estado = 'pasado'
                GROUP BY e.id ORDER BY e.anio DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['usuario_id' => $usuarioId]);
        return $stmt->fetchAll();
    }

    public static function resumenesHistoricos(int $usuarioId, int $eventoId): array {
        $pdo = Database::conectar();
        $stmt = $pdo->prepare("SELECT id, titulo, estatus, fecha_envio FROM resumenes WHERE autor_id = :usuario_id AND evento_id = :evento_id ORDER BY fecha_envio DESC");
        $stmt->execute(['usuario_id' => $usuarioId, 'evento_id' => $eventoId]);
        return $stmt->fetchAll();
    }

    public static function inscribir(int $eventoId, int $usuarioId, string $modalidad, array $datos): bool {
        $pdo = Database::conectar();
        $sql = "INSERT INTO eventos_participaciones
                    (evento_id, usuario_id, modalidad, institucion, carrera, semestre, nivel_estudios, estado)
                VALUES (:evento_id, :usuario_id, :modalidad, :institucion, :carrera, :semestre, :nivel_estudios, :estado)
                ON DUPLICATE KEY UPDATE institucion = VALUES(institucion), carrera = VALUES(carrera),
                    semestre = VALUES(semestre), nivel_estudios = VALUES(nivel_estudios), estado = VALUES(estado)";
        return $pdo->prepare($sql)->execute([
            'evento_id' => $eventoId, 'usuario_id' => $usuarioId, 'modalidad' => $modalidad,
            'institucion' => $datos['institucion'] ?? null, 'carrera' => $datos['carrera'] ?? null,
            'semestre' => $datos['semestre'] ?? null, 'nivel_estudios' => $datos['nivel_estudios'] ?? null,
            'estado' => $datos['estado'] ?? 'activo',
        ]);
    }

    public static function participacionActual(int $eventoId, int $usuarioId): ?array {
        $stmt = Database::conectar()->prepare('SELECT * FROM eventos_participaciones WHERE evento_id = ? AND usuario_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$eventoId, $usuarioId]);
        return $stmt->fetch() ?: null;
    }

    public static function pendientesValidacion(int $eventoId): array {
        $sql = "SELECT ep.*, u.nombre_completo, u.correo FROM eventos_participaciones ep JOIN usuarios u ON u.id = ep.usuario_id WHERE ep.evento_id = ? AND ep.estado = 'pendiente_validacion' ORDER BY ep.creado_en";
        $stmt = Database::conectar()->prepare($sql); $stmt->execute([$eventoId]); return $stmt->fetchAll();
    }
}
