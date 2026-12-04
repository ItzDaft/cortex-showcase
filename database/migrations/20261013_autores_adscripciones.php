<?php
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2))->load();
require_once dirname(__DIR__, 2) . '/config/database.php';
$pdo = Database::conectar();
$pdo->exec("CREATE TABLE IF NOT EXISTS resumen_coautores (
    id INT AUTO_INCREMENT PRIMARY KEY, resumen_id INT NOT NULL, nombre VARCHAR(255) NOT NULL, orden INT NOT NULL DEFAULT 1,
    UNIQUE KEY resumen_coautor_orden (resumen_id, orden), KEY idx_resumen_coautor (resumen_id),
    CONSTRAINT fk_resumen_coautor FOREIGN KEY (resumen_id) REFERENCES resumenes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS resumen_adscripciones (
    id INT AUTO_INCREMENT PRIMARY KEY, resumen_id INT NOT NULL, adscripcion VARCHAR(500) NOT NULL, orden INT NOT NULL DEFAULT 1,
    UNIQUE KEY resumen_adscripcion_orden (resumen_id, orden), KEY idx_resumen_adscripcion (resumen_id),
    CONSTRAINT fk_resumen_adscripcion FOREIGN KEY (resumen_id) REFERENCES resumenes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$resumenes = $pdo->query("SELECT id, coautores, adscripcion1, adscripcion2 FROM resumenes")->fetchAll();
$coautor = $pdo->prepare("INSERT IGNORE INTO resumen_coautores (resumen_id, nombre, orden) VALUES (?, ?, ?)");
$adscripcion = $pdo->prepare("INSERT IGNORE INTO resumen_adscripciones (resumen_id, adscripcion, orden) VALUES (?, ?, ?)");
foreach ($resumenes as $resumen) {
    $ordenCoautor = 1;
    foreach (preg_split('/[\r\n]+/', (string)$resumen['coautores']) as $nombre) { if (trim($nombre) !== '') $coautor->execute([$resumen['id'], trim($nombre), $ordenCoautor++]); }
    $ordenAdscripcion = 1;
    foreach ([$resumen['adscripcion1'], $resumen['adscripcion2']] as $valor) { if (trim((string)$valor) !== '') $adscripcion->execute([$resumen['id'], trim($valor), $ordenAdscripcion++]); }
}
echo "Migración de autores y adscripciones aplicada.\n";
