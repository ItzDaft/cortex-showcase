<?php

class UsuarioController {

public function registrar() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        $datos = json_decode(file_get_contents('php://input'), true);

        if (empty($datos['nombre']) || empty($datos['correo']) || empty($datos['contrasena'])) {
            http_response_code(400); echo json_encode(['error' => 'Todos los campos son obligatorios.']); return;
        }
        if (Usuario::buscarPorCorreo($datos['correo'])) {
            http_response_code(409); echo json_encode(['error' => 'El correo ya está registrado.']); return;
        }

        $usuario = new Usuario();
        $usuario->nombre_completo = trim($datos['nombre']);
        $usuario->correo = trim($datos['correo']);
        $usuario->contrasena = $datos['contrasena'];
        $usuario->institucion_procedencia = $datos['institucion'] ?? null;

        if ($usuario->guardar()) {
            $nuevoUsuario = Usuario::buscarPorCorreo($usuario->correo);
            $_SESSION['usuario_id'] = $nuevoUsuario['id'];
            $_SESSION['usuario_nombre'] = $nuevoUsuario['nombre_completo'];
            $_SESSION['usuario_roles'] = [];
            $asunto = "Bienvenido a Cortex - CCETI 2027";
            $cuerpo = "<h1>¡Hola, {$usuario->nombre_completo}!</h1>
                       <p>Tu cuenta ya está lista. Completa tu participación desde tu perfil.</p>
                       <p>¡Estamos encantados de tenerte con nosotros!</p>";

            MailHelper::enviarCorreo($usuario->correo, $usuario->nombre_completo, $asunto, $cuerpo);     
            http_response_code(201);
            echo json_encode(['mensaje' => 'Cuenta creada con éxito.', 'redirect_url' => BASE_URL . 'usuario/perfil']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Ocurrió un error al registrar el usuario.']);
        }
    } else {
        CSRFHelper::generateToken();

        $roles = []; 
        require_once BACKEND_ROOT . '/app/views/layout/header.php';
        require_once BACKEND_ROOT . '/app/views/usuario/registro.php';
        require_once BACKEND_ROOT . '/app/views/layout/footer.php';
    }
}

    /**
     * Maneja el inicio de sesión de un usuario.
     */
public function login() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        $datos = json_decode(file_get_contents('php://input'), true);

        $usuario = Usuario::buscarPorCorreo($datos['correo']);

        if ($usuario && $usuario['activo'] == 1 && password_verify($datos['contrasena'], $usuario['contrasena'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre_completo'];
            $_SESSION['usuario_roles'] = Usuario::obtenerRoles($usuario['id']);
            unset($_SESSION['evento_panel_id']);

            http_response_code(200);
            $rolesInternos = ['Administrador', 'Coordinador', 'Coordinador de Area', 'Revisor de Pagos', 'Revisor de Extensos'];
            $redirectUrl = array_intersect($_SESSION['usuario_roles'], $rolesInternos)
                ? BASE_URL . 'usuario/seleccionarEvento'
                : BASE_URL . 'usuario/perfil';
            echo json_encode([
                'mensaje' => 'Inicio de sesión exitoso.',
                'redirect_url' => $redirectUrl
            ]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Correo o contraseña incorrectos, o la cuenta está inactiva.']);
        }
    } else {
        CSRFHelper::generateToken();
        require_once BACKEND_ROOT . '/app/views/layout/header.php';
        require_once BACKEND_ROOT . '/app/views/usuario/login.php';
        require_once BACKEND_ROOT . '/app/views/layout/footer.php';
    }
}
/** Maneja el cierre de sesion */
    public function logout() {
        $_SESSION = array();

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        session_destroy();

        redirect('');
        exit;
    }
    /**
 * Muestra la página de perfil del usuario logueado.
 */
public function perfil() {
    if (!isset($_SESSION['usuario_id'])) {
        redirect('usuario/login');
        exit;
    }
    // Un usuario que ya cuenta con un rol debe entrar primero por el selector de
    // edición. La única excepción es una cuenta nueva, que aún necesita completar
    // su primera inscripción desde el perfil.
    $rolesInternos = ['Administrador', 'Coordinador', 'Coordinador de Area', 'Revisor de Pagos', 'Revisor de Extensos'];
    if (array_intersect($_SESSION['usuario_roles'] ?? [], $rolesInternos) && empty($_SESSION['evento_panel_id'])) {
        redirect('usuario/seleccionarEvento');
        return;
    }
    CSRFHelper::generateToken();
    $usuario = Usuario::buscarPorId($_SESSION['usuario_id']);
    $esPersonalInterno = (bool)array_intersect($_SESSION['usuario_roles'] ?? [], $rolesInternos);
    $eventoActual = Evento::seleccionado();
    $participacionActual = $eventoActual ? Evento::participacionActual((int)$eventoActual['id'], $_SESSION['usuario_id']) : null;
    // No mezclar el historial de 2025 dentro de una consulta de 2027. Solo se
    // muestra el historial si esa edición pasada es precisamente la elegida.
    $edicionesPasadas = ($eventoActual && $eventoActual['estado'] === 'pasado')
        ? array_values(array_filter(Evento::edicionesPasadasParaUsuario($_SESSION['usuario_id']), static fn($edicion) => (int)$edicion['id'] === (int)$eventoActual['id']))
        : [];
    foreach ($edicionesPasadas as &$edicion) {
        $edicion['resumenes'] = $edicion['participaciones'] ? Evento::resumenesHistoricos($_SESSION['usuario_id'], (int)$edicion['id']) : [];
    }
    
    require_once BACKEND_ROOT . '/app/views/layout/header.php';
    require_once BACKEND_ROOT . '/app/views/usuario/perfil.php';
    require_once BACKEND_ROOT . '/app/views/layout/footer.php';
}

/** Inscribe a un usuario en la edición actual. Los roles internos nunca llegan a este endpoint. */
public function seleccionarParticipacionEvento() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['error' => 'Inicia sesión para continuar.']); return; }
    $rolesInternos = ['Administrador', 'Coordinador', 'Coordinador de Area', 'Revisor de Pagos', 'Revisor de Extensos'];
    if (array_intersect(Usuario::obtenerRoles($_SESSION['usuario_id']), $rolesInternos)) {
        http_response_code(403);
        echo json_encode(['error' => 'Las cuentas de coordinación y revisión no pueden inscribirse como participantes.']);
        return;
    }
    $datos = json_decode(file_get_contents('php://input'), true) ?: [];
    $evento = Evento::actual();
    $modalidades = [
        'asistente_estudiante' => ['rol' => 5, 'pago' => ['Inscripción Asistente Estudiante', 300.00]],
        'asistente_profesionista' => ['rol' => 5],
        'autor' => ['rol' => 4],
        'cartel' => ['rol' => 7],
    ];
    $modalidad = $datos['modalidad'] ?? '';
    if (!$evento || !$evento['registro_abierto'] || (int)($datos['evento_id'] ?? 0) !== (int)$evento['id'] || !isset($modalidades[$modalidad])) {
        http_response_code(400); echo json_encode(['error' => 'La edición o modalidad seleccionada no está disponible.']); return;
    }
    if (Evento::participacionActual((int)$evento['id'], $_SESSION['usuario_id'])) {
        http_response_code(409); echo json_encode(['error' => 'Ya tienes una modalidad registrada para esta edición.']); return;
    }
    if (empty(trim($datos['institucion'] ?? '')) || ($modalidad === 'asistente_estudiante' && (empty(trim($datos['carrera'] ?? '')) || empty(trim($datos['semestre'] ?? ''))))) {
        http_response_code(400); echo json_encode(['error' => 'Completa los datos solicitados para esta modalidad.']); return;
    }
    try {
        $datos['estado'] = in_array($modalidad, ['asistente_estudiante', 'asistente_profesionista'], true) ? 'pendiente_validacion' : 'activo';
        Evento::inscribir((int)$evento['id'], $_SESSION['usuario_id'], $modalidad, $datos);
        Usuario::asignarRol($_SESSION['usuario_id'], $modalidades[$modalidad]['rol']);
        $_SESSION['usuario_roles'] = Usuario::obtenerRoles($_SESSION['usuario_id']);
        $_SESSION['evento_actual_id'] = (int)$evento['id'];
        $usuario = Usuario::buscarPorId($_SESSION['usuario_id']);
        Usuario::actualizar($_SESSION['usuario_id'], [
            'nombre_completo' => $usuario['nombre_completo'], 'correo' => $usuario['correo'],
            'institucion_procedencia' => trim($datos['institucion']), 'area_id' => $usuario['area_id']
        ]);
        echo json_encode(['mensaje' => 'Participación guardada.', 'redirect_url' => in_array($modalidad, ['autor','cartel'], true) ? BASE_URL . 'resumen/crear?evento_id=' . $evento['id'] : BASE_URL . 'usuario/perfil']);
    } catch (Throwable $e) { error_log($e->getMessage()); http_response_code(500); echo json_encode(['error' => 'No fue posible guardar tu participación.']); }
}

public function seleccionarEventoPanel($eventoIdRuta = null) {
    $esNavegacion = $_SERVER['REQUEST_METHOD'] === 'GET';
    if (!$esNavegacion) header('Content-Type: application/json');
    if (!isset($_SESSION['usuario_id'])) { if ($esNavegacion) { redirect('usuario/login'); } http_response_code(401); echo json_encode(['error' => 'Acceso no autorizado.']); return; }
    $datos = $esNavegacion ? $_GET : (json_decode(file_get_contents('php://input'), true) ?: []);
    $eventoId = (int)($eventoIdRuta ?? $datos['evento_id'] ?? 0);
    $stmt = Database::conectar()->prepare('SELECT id FROM eventos WHERE id = ?'); $stmt->execute([$eventoId]);
    if (!$stmt->fetch()) { if ($esNavegacion) { redirect(''); } http_response_code(404); echo json_encode(['error' => 'Evento no encontrado.']); return; }
    $roles = Usuario::obtenerRoles($_SESSION['usuario_id']);
    $interno = array_intersect($roles, ['Administrador','Coordinador','Coordinador de Area','Revisor de Pagos','Revisor de Extensos']);
    $permitidos = Evento::disponiblesParaUsuario($_SESSION['usuario_id'], $roles);
    if (!array_filter($permitidos, static fn($evento) => (int)$evento['id'] === $eventoId)) { if ($esNavegacion) { redirect('usuario/seleccionarEvento'); } http_response_code(403); echo json_encode(['error' => 'No tienes acceso a esa edición.']); return; }
    $_SESSION['evento_panel_id'] = $eventoId;
    if ($esNavegacion) {
        $volver = trim((string)($datos['volver'] ?? ''));
        if ($volver === '' || str_contains($volver, '://') || str_contains($volver, '..')) {
            if (in_array('Administrador', $roles, true)) $volver = 'administrador/dashboard';
            elseif (in_array('Coordinador de Area', $roles, true)) $volver = 'revisor/dashboard';
            elseif (in_array('Coordinador', $roles, true)) $volver = 'coordinador/dashboard';
            elseif (in_array('Revisor de Pagos', $roles, true)) $volver = 'revisorPagos/dashboard';
            elseif (in_array('Revisor de Extensos', $roles, true)) $volver = 'revisorExtensos/dashboard';
            else $volver = 'usuario/perfil';
        }
        redirect($volver);
    }
    echo json_encode(['mensaje' => 'Evento seleccionado.']);
}

public function seleccionarEvento() {
    if (!isset($_SESSION['usuario_id'])) { redirect('usuario/login'); return; }
    CSRFHelper::generateToken();
    $eventosDisponibles = Evento::disponiblesParaUsuario($_SESSION['usuario_id'], $_SESSION['usuario_roles'] ?? []);
    require_once BACKEND_ROOT . '/app/views/layout/header.php';
    require_once BACKEND_ROOT . '/app/views/usuario/seleccionar_evento.php';
    require_once BACKEND_ROOT . '/app/views/layout/footer.php';
}

public function subirComprobanteEstudiante() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['error' => 'Acceso no autorizado.']); return; }
    $evento = Evento::actual(); $participacion = $evento ? Evento::participacionActual((int)$evento['id'], $_SESSION['usuario_id']) : null;
    if (!$participacion || $participacion['modalidad'] !== 'asistente_estudiante') { http_response_code(400); echo json_encode(['error' => 'No tienes una inscripción estudiantil pendiente.']); return; }
    if (!isset($_FILES['comprobante_estudiante']) || $_FILES['comprobante_estudiante']['error'] !== UPLOAD_ERR_OK) { http_response_code(400); echo json_encode(['error' => 'Adjunta tu credencial, constancia o comprobante.']); return; }
    $archivo = $_FILES['comprobante_estudiante']; $tipos = ['image/jpeg','image/png','application/pdf'];
    if (!in_array(mime_content_type($archivo['tmp_name']), $tipos, true)) { http_response_code(400); echo json_encode(['error' => 'Solo se aceptan JPG, PNG o PDF.']); return; }
    $directorio = BACKEND_ROOT . '/uploads/estudiantes/'; if (!is_dir($directorio)) mkdir($directorio, 0755, true);
    $nombre = 'estudiante_' . $_SESSION['usuario_id'] . '_' . time() . '.' . pathinfo($archivo['name'], PATHINFO_EXTENSION);
    if (!move_uploaded_file($archivo['tmp_name'], $directorio . $nombre)) { http_response_code(500); echo json_encode(['error' => 'No se pudo guardar el archivo.']); return; }
    Database::conectar()->prepare("UPDATE eventos_participaciones SET comprobante_estudiante_ruta = ?, estado = 'pendiente_validacion' WHERE id = ?")->execute([$nombre, $participacion['id']]);
    echo json_encode(['mensaje' => 'Documento enviado para validación.']);
}

/**
 * (API) Actualiza los datos del perfil (nombre, institución).
 */
public function actualizarPerfil() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['usuario_id'])) {
        http_response_code(401); echo json_encode(['error' => 'Acceso no autorizado.']); return;
    }

    $datos = json_decode(file_get_contents('php://input'), true);
    $usuario_id = $_SESSION['usuario_id'];
    
    // Preparamos los datos para el método 'actualizar' que ya teníamos
    $datos_actualizar = [
        'nombre_completo' => $datos['nombre_completo'],
        'correo' => $datos['correo'], // Aunque no se cambie, el método lo espera
        'institucion_procedencia' => $datos['institucion_procedencia'],
        'area_id' => $datos['area_id'] // Lo mismo para area_id
    ];

    if (Usuario::actualizar($usuario_id, $datos_actualizar)) {
        // Actualizamos el nombre en la sesión para que se refleje inmediatamente en el header
        $_SESSION['usuario_nombre'] = $datos['nombre_completo'];
        echo json_encode(['mensaje' => 'Perfil actualizado correctamente.']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'No se pudo actualizar el perfil.']);
    }
}

/**
 * (API) Cambia la contraseña del usuario.
 */
public function cambiarContrasena() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['usuario_id'])) {
        http_response_code(401); echo json_encode(['error' => 'Acceso no autorizado.']); return;
    }

    $datos = json_decode(file_get_contents('php://input'), true);
    $usuario_id = $_SESSION['usuario_id'];

    $usuario = Usuario::buscarPorId($usuario_id);

    if (!$usuario || !password_verify($datos['contrasena_actual'], $usuario['contrasena'])) {
        http_response_code(401);
        echo json_encode(['error' => 'La contraseña actual es incorrecta.']);
        return;
    }
    
    if (Usuario::cambiarContrasena($usuario_id, $datos['nueva_contrasena'])) {
        echo json_encode(['mensaje' => 'Contraseña cambiada con éxito.']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'No se pudo cambiar la contraseña.']);
    }
}

}
