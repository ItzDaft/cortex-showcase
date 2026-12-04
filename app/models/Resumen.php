<?php

class Resumen {
    public ?int $id;
    public int $autor_id;
    public string $titulo;
    public ?string $autor_principal;
    public ?string $coautores;
    public string $resumen_texto;
    public int $area_id;
    public string $estatus;
    public ?string $fecha_envio;
    public int $intento_envio;
    public ?string $adscripcion1;
    public ?string $adscripcion2;
    public ?string $palabras_clave;
    public ?int $evento_id = null;
    public array $lista_coautores = [];
    public array $lista_adscripciones = [];

    private $pdo;

    public function __construct() {
        $this->pdo = Database::conectar();
    }

    /**
     * Guarda un nuevo resumen o actualiza uno existente (borrador).
     * @return bool Devuelve true si la operación fue exitosa, false en caso contrario.
     */
public function guardar(): bool {
    try {
        if (empty($this->id)) {
            $sql = "INSERT INTO resumenes (autor_id, autor_principal, titulo, coautores, resumen_texto, area_id, estatus, intento_envio, fecha_envio, palabras_clave, adscripcion1, adscripcion2, evento_id) 
                    VALUES (:autor_id, :autor_principal, :titulo, :coautores, :resumen_texto, :area_id, :estatus, :intento_envio, :fecha_envio, :palabras_clave, :adscripcion1, :adscripcion2, :evento_id)";
            
            $stmt = $this->pdo->prepare($sql);

            $stmt->bindParam(':autor_id', $this->autor_id);

        } else {
            $sql = "UPDATE resumenes SET 
                        autor_principal = :autor_principal, 
                        titulo = :titulo, 
                        coautores = :coautores, 
                        resumen_texto = :resumen_texto, 
                        area_id = :area_id, 
                        estatus = :estatus,
                        intento_envio = :intento_envio, 
                        fecha_envio = :fecha_envio,
                        palabras_clave = :palabras_clave,
                        adscripcion1 = :adscripcion1,
                        adscripcion2 = :adscripcion2
                
                    WHERE id = :id";
            
            $stmt = $this->pdo->prepare($sql);

            $stmt->bindParam(':id', $this->id);
        }

        $stmt->bindParam(':autor_principal', $this->autor_principal);
        $stmt->bindParam(':titulo', $this->titulo);
        $stmt->bindParam(':coautores', $this->coautores);
        $stmt->bindParam(':resumen_texto', $this->resumen_texto);
        $stmt->bindParam(':area_id', $this->area_id);
        $stmt->bindParam(':estatus', $this->estatus);
        $stmt->bindParam(':intento_envio', $this->intento_envio);
        $stmt->bindParam(':fecha_envio', $this->fecha_envio);
        $stmt->bindParam(':palabras_clave', $this->palabras_clave);
        $stmt->bindParam(':adscripcion1', $this->adscripcion1);
        $stmt->bindParam(':adscripcion2', $this->adscripcion2);
        if (empty($this->id)) $stmt->bindParam(':evento_id', $this->evento_id);

        if (empty($this->id)) {
            $stmt->bindParam(':autor_id', $this->autor_id);
        } else {
            $stmt->bindParam(':id', $this->id);
        }
        $guardado = $stmt->execute();
        if (!$guardado) return false;
        if (empty($this->id)) $this->id = (int)$this->pdo->lastInsertId();
        $this->sincronizarPersonasYAdscripciones();
        return true;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return false;
    }
}

    private function sincronizarPersonasYAdscripciones(): void {
        if (!$this->id) return;
        $this->pdo->prepare('DELETE FROM resumen_coautores WHERE resumen_id = ?')->execute([$this->id]);
        $this->pdo->prepare('DELETE FROM resumen_adscripciones WHERE resumen_id = ?')->execute([$this->id]);
        $insertCoautor = $this->pdo->prepare('INSERT INTO resumen_coautores (resumen_id, nombre, orden) VALUES (?, ?, ?)');
        foreach (array_values(array_filter($this->lista_coautores, fn($valor) => trim((string)$valor) !== '')) as $i => $nombre) $insertCoautor->execute([$this->id, trim($nombre), $i + 1]);
        $insertAdscripcion = $this->pdo->prepare('INSERT INTO resumen_adscripciones (resumen_id, adscripcion, orden) VALUES (?, ?, ?)');
        foreach (array_values(array_filter($this->lista_adscripciones, fn($valor) => trim((string)$valor) !== '')) as $i => $adscripcion) $insertAdscripcion->execute([$this->id, trim($adscripcion), $i + 1]);
    }

    /**
     * Busca todos los resúmenes de un autor específico.
     * @param int $autor_id El ID del autor.
     * @return array Un array con los resúmenes del autor.
     */
    public static function buscarPorAutor(int $autor_id, ?int $eventoId = null): array {
        $pdo = Database::conectar();
        $sql = "SELECT * FROM resumenes WHERE autor_id = :autor_id" . ($eventoId ? ' AND evento_id = :evento_id' : '') . " ORDER BY fecha_ultima_modificacion DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($eventoId ? ['autor_id' => $autor_id, 'evento_id' => $eventoId] : ['autor_id' => $autor_id]);
        return $stmt->fetchAll();
    }
    
    /**
     * Busca un resumen específico por su ID.
     * @param int $id El ID del resumen.
     * @return mixed Los datos del resumen o false si no se encuentra.
     */
    public static function buscarPorId(int $id) {
        $pdo = Database::conectar();
        $sql = "SELECT * FROM resumenes WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch();
    }

    public static function coautores(int $resumenId): array {
        $stmt = Database::conectar()->prepare('SELECT nombre FROM resumen_coautores WHERE resumen_id = ? ORDER BY orden');
        $stmt->execute([$resumenId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function adscripciones(int $resumenId): array {
        $stmt = Database::conectar()->prepare('SELECT adscripcion FROM resumen_adscripciones WHERE resumen_id = ? ORDER BY orden');
        $stmt->execute([$resumenId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Busca resúmenes disponibles para ser revisados en un área específica.
     * Útil para la vista de coordinadores y revisores.
     * @param int $area_id El ID del área temática.
     * @return array Un array con los resúmenes pendientes.
     */
    public static function buscarPendientesPorArea(int $area_id): array {
        $pdo = Database::conectar();
        $sql = "SELECT * FROM resumenes WHERE area_id = :area_id AND estatus = 'Pendiente de Asignacion'";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':area_id', $area_id);
        $stmt->execute();
        return $stmt->fetchAll();
    }
/**
 * Busca resúmenes disponibles para ser revisados en un área específica,
 * que tengan menos de 3 revisores asignados.
 * @param int $area_id El ID del área temática.
 * @param int $revisor_id El ID del revisor para excluir resúmenes que ya ha reclamado.
 * @return array Una lista de resúmenes disponibles.
 */
public static function buscarDisponiblesPorArea(int $area_id, int $revisor_id, ?int $eventoId = null): array {
    $pdo = Database::conectar();
    $sql = "SELECT r.* FROM resumenes r
            LEFT JOIN (SELECT resumen_id, COUNT(*) as num_revisiones FROM revisiones GROUP BY resumen_id) as rev_counts
            ON r.id = rev_counts.resumen_id
            WHERE r.area_id = :area_id
            AND r.estatus = 'En Revision'
            AND (rev_counts.num_revisiones IS NULL OR rev_counts.num_revisiones < 1)
            AND r.id NOT IN (SELECT resumen_id FROM revisiones WHERE revisor_id = :revisor_id)" . ($eventoId ? ' AND r.evento_id = :evento_id' : '');
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute($eventoId ? ['area_id' => $area_id, 'revisor_id' => $revisor_id, 'evento_id' => $eventoId] : ['area_id' => $area_id, 'revisor_id' => $revisor_id]);
    return $stmt->fetchAll();
}
/**
 * Actualiza directamente el estatus de un resumen.
 * @param int $resumen_id El ID del resumen.
 * @param string $nuevo_estatus El nuevo estatus ('Aceptado' o 'Rechazado').
 * @return bool
 */
public static function actualizarEstatus(int $resumen_id, string $nuevo_estatus): bool {
    $pdo = Database::conectar();
    $sql_update = "UPDATE resumenes SET estatus = :estatus WHERE id = :id";
    $stmt_update = $pdo->prepare($sql_update);
    return $stmt_update->execute(['estatus' => $nuevo_estatus, 'id' => $resumen_id]);
}
/**
 * Cuenta los resúmenes agrupados por su estatus.
 * @return array Un array con el conteo por cada estatus.
 */
    public static function contarPorEstatus(?int $eventoId = null): array {
        $pdo = Database::conectar();
    $sql = "SELECT estatus, COUNT(*) as total FROM resumenes" . ($eventoId ? ' WHERE evento_id = :evento_id' : '') . " GROUP BY estatus";
    $stmt = $pdo->prepare($sql); $stmt->execute($eventoId ? ['evento_id' => $eventoId] : []);
    // PDO::FETCH_KEY_PAIR crea un array asociativo ['Estatus' => total]
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Obtiene todos los resúmenes con detalles del autor, área y revisores asignados.
 * @return array Una lista de todos los resúmenes.
 */
public static function obtenerTodosConDetalles(?int $eventoId = null): array {
    $pdo = Database::conectar();
    $sql = "SELECT 
                r.*, 
                u.nombre_completo as autor_nombre, 
                a.nombre_area,
                (SELECT GROUP_CONCAT(rl.nombre_rol SEPARATOR ', ') 
                 FROM usuario_roles ru 
                 JOIN roles rl ON ru.rol_id = rl.id 
                 WHERE ru.usuario_id = r.autor_id) as roles,
                GROUP_CONCAT(rev_user.nombre_completo SEPARATOR ', ') as revisores_asignados
            FROM resumenes r
            JOIN usuarios u ON r.autor_id = u.id
            JOIN areas_tematicas a ON r.area_id = a.id
            LEFT JOIN revisiones rev ON r.id = rev.resumen_id
            LEFT JOIN usuarios rev_user ON rev.revisor_id = rev_user.id
            " . ($eventoId ? ' WHERE r.evento_id = :evento_id ' : '') . " GROUP BY r.id
            ORDER BY r.id DESC";
    
    $stmt = $pdo->prepare($sql); $stmt->execute($eventoId ? ['evento_id' => $eventoId] : []);
    return $stmt->fetchAll();
}
/**
 * Cambia el estatus de un resumen a 'Pendiente de Asignacion'.
 * @param int $resumen_id El ID del resumen.
 * @return bool
 */
public static function devolverACoordinador(int $resumen_id): bool {
    $pdo = Database::conectar();
    $sql = "UPDATE resumenes SET estatus = 'Pendiente de Asignacion' WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute(['id' => $resumen_id]);
}
/**
 * Cuenta los resúmenes agrupados por área temática.
 * @return array Un array con el conteo por cada área.
 */
public static function contarPorArea(?int $eventoId = null): array {
    $pdo = Database::conectar();
    $sql = "SELECT a.nombre_area, COUNT(r.id) as total
            FROM areas_tematicas a
            LEFT JOIN resumenes r ON a.id = r.area_id" . ($eventoId ? ' AND r.evento_id = :evento_id' : '') . "
            " . ($eventoId ? ' WHERE a.evento_id = :evento_id2 ' : '') . "
            GROUP BY a.id
            ORDER BY a.nombre_area ASC";
    $stmt = $pdo->prepare($sql); $stmt->execute($eventoId ? ['evento_id' => $eventoId, 'evento_id2' => $eventoId] : []);
    // Devuelve un array asociativo ['Nombre del Área' => total]
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
/**
 * Gets the full details of a single summary by its ID.
 * @param int $id The ID of the summary.
 * @return mixed Array with summary details or false.
 */
public static function obtenerDetallesPorId(int $id) {
    $pdo = Database::conectar();
    $sql = "SELECT
                r.*,
                u.nombre_completo as autor_nombre,
                a.nombre_area,
                (SELECT GROUP_CONCAT(rl.nombre_rol) FROM usuario_roles ur JOIN roles rl ON ur.rol_id = rl.id WHERE ur.usuario_id = u.id) as autor_roles
            FROM resumenes r
            JOIN usuarios u ON r.autor_id = u.id
            JOIN areas_tematicas a ON r.area_id = a.id
            WHERE r.id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    return $stmt->fetch();
}
/**
 * Busca los resúmenes de un autor que ya pueden enviar su artículo extenso.
 * La condición es: resumen aceptado y pago de publicación aprobado.
 * @param int $autor_id El ID del autor.
 * @return array Una lista de resúmenes elegibles.
 */
public static function buscarParaEnvioExtenso(int $autor_id, ?int $eventoId = null): array {
    $pdo = Database::conectar();
    $sql = "SELECT r.id as resumen_id, r.titulo, e.id as extenso_id, e.estatus_extenso
            FROM resumenes r
            JOIN pagos p ON r.id = p.resumen_id
            JOIN extensos e ON r.id = e.resumen_id
            WHERE r.autor_id = :autor_id 
            AND r.estatus = 'Aceptado' 
            AND p.estatus_pago = 'Aprobado'" . ($eventoId ? ' AND r.evento_id = :evento_id' : '');

    $stmt = $pdo->prepare($sql);
    $stmt->execute($eventoId ? ['autor_id' => $autor_id, 'evento_id' => $eventoId] : ['autor_id' => $autor_id]);
    return $stmt->fetchAll();
}
public static function obtenerDatosPorMemorias(): array {
    $pdo = Database::conectar();

    $sql = "SELECT 
        res.id,
        MAX(res.autor_principal) AS autor_principal,
        MAX(res.coautores) AS coautores,
        MAX(res.adscripcion1) AS adscripcion1,
        MAX(res.adscripcion2) AS adscripcion2,
        MAX(res.titulo) AS titulo,
        MAX(res.resumen_texto) AS resumen_texto,
        MAX(res.palabras_clave) AS palabras_clave,
        MAX(u.correo) AS autor_correo, 
        CASE
            WHEN GROUP_CONCAT(r.nombre_rol) LIKE '%Autor%' THEN 'Extenso'
            WHEN GROUP_CONCAT(r.nombre_rol) LIKE '%Asistente con Cartel%' THEN 'Póster'
            ELSE 'Otro'
        END AS tipo_de_usuario,
        MAX(a.nombre_area) AS nombre_area
    FROM
        resumenes res
    JOIN
        usuarios u ON res.autor_id = u.id
    JOIN
        usuario_roles ur ON u.id = ur.usuario_id
    JOIN
        roles r ON ur.rol_id = r.id
    JOIN
        areas_tematicas a ON res.area_id = a.id
    WHERE
        r.nombre_rol IN ('Autor', 'Asistente con Cartel')
    GROUP BY
        res.id";

    $stmt = $pdo->query($sql);
    return $stmt->fetchAll(); 
}
}
