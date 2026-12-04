<?php
// Las rutas internas permanecen en el mismo dominio y protocolo de la página actual.
// Así funcionan tanto en el servidor publicado como en un entorno local.
define('BASE_URL', '/backend/public/');
function redirect($ruta) {
    header('Location: ' . BASE_URL . $ruta);
    exit;
}
