# Cortex - Sistema de Gestión de Congresos y Conferencias (CCTI 2025)

**Cortex** es una plataforma web desarrollada en **PHP nativo** bajo una arquitectura **MVC** (Modelo-Vista-Controlador), diseñada específicamente para la gestión integral de congresos, simposios y eventos académicos (como el CCTI 2025). Permite administrar todo el ciclo de vida de las propuestas científicas, desde el envío y revisión por pares hasta la validación de pagos, gestión de artículos completos (*extensos*) y publicación de memorias.

> **En producción:** Cortex operó como la plataforma oficial del **CCTI 2025** (FASBIT, UABJO): registro de participantes, revisión por pares de resúmenes y extensos, validación de pagos y constancias.
>
> Este repositorio es una **copia de portafolio**: se publicó sin historial y sin datos de participantes. La base de datos incluye solo la estructura y los catálogos.


---

## 🚀 Características Principales

*   **Gestión Multi-Rol (RBAC)**: Roles diferenciados para *Administradores*, *Coordinadores de Área*, *Revisores de Resúmenes*, *Revisores de Extensos*, *Revisores de Pagos* y *Autores / Participantes*.
*   **Ciclo de Resúmenes**: Envío de propuestas, validación de áreas temáticas y dictamen (Aceptado/Rechazado) con generación automática de órdenes de pago y registros de artículos completos.
*   **Gestión de Artículos Completos (Extensos)**: Carga de documentos, validación de formato por coordinadores, asignación de doble ciego a revisores, formularios de evaluación detallada, firma digital y carga de PDF firmado.
*   **Módulo Financiero y de Pagos**: Carga de comprobantes de transferencia/depósito por parte de los usuarios, validación con aprobación/rechazo y opciones de condonación con auditoría.
*   **Seguridad Robusta**: Protección contra ataques CSRF, control de acceso basado en sesiones y consultas PDO seguras contra inyecciones SQL.
*   **Notificaciones y Reportes**: Envío automatizado de correos transaccionales vía PHPMailer y generación de reportes y constancias en PDF con FPDF.

---

## 🛠️ Pila Tecnológica

*   **Backend**: PHP 8.x (POO, PDO)
*   **Base de Datos**: MySQL / MariaDB
*   **Dependencias (Composer)**:
    *   `vlucas/phpdotenv` (Manejo de variables de entorno `.env`)
    *   `phpmailer/phpmailer` (Correos transaccionales SMTP)
*   **Librerías Embebidas**: FPDF 1.8.6 (Generación de PDFs)

---

## 📦 Instalación y Configuración Local

1. **Clonar el repositorio y ubicarte en el proyecto**:
   ```bash
   cd cortex
   ```

2. **Instalar dependencias con Composer**:
   ```bash
   composer install
   ```

3. **Configurar el entorno**:
   Copia `.env.example` a `.env` y llena tus credenciales locales:
   ```env
   DB_HOST=localhost
   DB_USER=root
   DB_PASS=tu_contrasena
   DB_NAME=fasbited_ccti25
   MAIL_HOST=smtp.tuservidor.com
   MAIL_USER=tu_correo@dominio.com
   MAIL_PASS=tu_password
   ```

4. **Importar la Base de Datos**:
   Importa `database/schema.sql` (estructura + catálogos de roles y áreas temáticas, sin datos de usuarios) y luego `database/extenso_version_final.sql`.

5. **Iniciar el Servidor de Desarrollo**:
   ```bash
   php -S localhost:8000 -t public
   ```
   Abre `http://localhost:8000` en tu navegador.

---

## 📚 Documentación Adicional

Para consultar la documentación técnica integral con diagramas de flujo, diccionario de base de datos, catálogo de endpoints y reglas de negocio, consulta:
*   [DOCUMENTACION_TECNICA_EXHAUSTIVA.md](./DOCUMENTACION_TECNICA_EXHAUSTIVA.md) (Documentación Técnica Completa y Exhaustiva)
*   [DOCUMENTACION_TECNICA.md](./DOCUMENTACION_TECNICA.md) (Guía Rápida de Arquitectura)

---

## 👤 Autor

**Dario Enrique Lucas Cortez** — diseño, desarrollo y despliegue. [github.com/ItzDaft](https://github.com/ItzDaft)
