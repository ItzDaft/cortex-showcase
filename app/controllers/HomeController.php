<?php

class HomeController {
    public function index() {
        if (isset($_SESSION['usuario_id'])) {
            $roles = $_SESSION['usuario_roles'] ?? [];
            // El inicio de las cuentas internas siempre es su espacio de trabajo.
            // Así no aterrizan en tarjetas de inscripción de participantes.
            if (in_array('Administrador', $roles, true)) {
                redirect('administrador/dashboard');
                return;
            }
            if (in_array('Coordinador de Area', $roles, true)) {
                redirect('revisor/dashboard');
                return;
            }
            if (in_array('Coordinador', $roles, true)) {
                redirect('coordinador/dashboard');
                return;
            }
            if (in_array('Revisor de Pagos', $roles, true)) {
                redirect('revisorPagos/dashboard');
                return;
            }
            if (in_array('Revisor de Extensos', $roles, true)) {
                redirect('revisorExtensos/dashboard');
                return;
            }
        }

        $root = dirname(dirname(__DIR__)); 

    require_once $root . '/app/views/layout/header.php';
    require_once $root . '/app/views/home.php';
    require_once $root . '/app/views/layout/footer.php';
    }
}
