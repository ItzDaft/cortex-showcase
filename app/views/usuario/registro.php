<div class="container auth-shell">
    <div>
        <p class="text-uppercase text-primary fw-semibold small text-center mb-2">Crea tu acceso</p>
        <h1 class="h2 mb-4 text-center">Registro de nuevo usuario</h1>
        
        <div id="mensaje" class="mb-3"></div>

        <div class="card auth-card">
            <div class="card-body">
                <form id="registroForm">
                    <?php CSRFHelper::getTokenInput(); ?>
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre Completo:</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>

                    <div class="mb-3">
                        <label for="correo" class="form-label">Correo Electrónico:</label>
                        <input type="email" class="form-control" id="correo" name="correo" required>
                    </div>

                    <div class="mb-3">
                        <label for="contrasena" class="form-label">Contraseña:</label>
                        <input type="password" class="form-control" id="contrasena" name="contrasena" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirmar_contrasena" class="form-label">Confirmar Contraseña:</label>
                        <input type="password" class="form-control" id="confirmar_contrasena" name="confirmar_contrasena" required>
                        <div id="mensaje_contrasena" class="form-text text-danger"></div>
                    </div>

                    <p class="form-text mb-4">Después de crear tu cuenta podrás elegir el evento y tu forma de participación.</p>

                    <div class="d-grid">
                                        <button type="submit" id="submitBtn" class="btn btn-primary">Registrarme</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    const registroForm = document.getElementById('registroForm');
    const mensajeDiv = document.getElementById('mensaje');
    const csrfToken = '<?php echo $_SESSION["csrf_token"]; ?>';
    const baseUrl = '<?php echo BASE_URL; ?>';
    const submitBtn = document.getElementById('submitBtn');
    const originalButtonText = submitBtn.innerHTML;
    const contrasena = document.getElementById('contrasena');
const confirmarContrasena = document.getElementById('confirmar_contrasena');
const mensajeContrasena = document.getElementById('mensaje_contrasena');

function validarContrasenas() {
    if (confirmarContrasena.value === "") {
        mensajeContrasena.textContent = "";
        return false;
    }
    if (contrasena.value !== confirmarContrasena.value) {
        mensajeContrasena.textContent = "Las contraseñas no coinciden";
        return false;
    } else {
        mensajeContrasena.textContent = "";
        return true;
    }
}
contrasena.addEventListener('input', validarContrasenas);
confirmarContrasena.addEventListener('input', validarContrasenas);
    
registroForm.addEventListener('submit', function(event) {
        if(!validarContrasenas()) {
            event.preventDefault();
            confirmarContrasena.focus()
            return;
        }
        event.preventDefault();
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm"></span> Registrando...`;
        const formData = new FormData(this);
        const datos = {
            nombre: formData.get('nombre'),
            correo: formData.get('correo'),
            contrasena: formData.get('contrasena'),
            csrf_token: csrfToken

        };

        fetch(`${baseUrl}usuario/registrar`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(datos)
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(errorData => {
                    throw new Error(errorData.error);
                });
            }
            return response.json();
        })
        .then(data => {
            window.location.href = data.redirect_url || `${baseUrl}usuario/perfil`;
        })
        .catch(error => {
            mensajeDiv.innerHTML = `<div class="alert alert-danger">${error.message}</div>`;
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalButtonText;
        });
    });
</script>
