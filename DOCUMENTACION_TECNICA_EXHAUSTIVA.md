# DOCUMENTACIÓN TÉCNICA EXHAUSTIVA - SISTEMA CORTEX
## Sistema Integral de Gestión de Congresos, Arbitraje Científico y Memorias Académicas (CCTI 2025)

---

## 1. INTRODUCCIÓN Y VISIÓN GENERAL DEL SISTEMA

### 1.1 Propósito y Alcance
**Cortex** es una plataforma web desarrollada en **PHP nativo** bajo una arquitectura **MVC (Modelo-Vista-Controlador)** personalizada, diseñada con el propósito de centralizar, automatizar y auditar todos los procesos operativos, académicos, financieros y editoriales del **Congreso de Ciencia, Tecnología e Innovación (CCTI 2025)** y eventos científicos afines.

El sistema cubre integralmente las siguientes fases del ciclo de vida académico:
1. **Registro y Clasificación de Participantes**: Autores, Asistentes con Cartel, Asistentes Generales (Estudiantes y Profesionistas), Revisores y Coordinadores.
2. **Ciclo de Recepción y Arbitraje de Resúmenes (Abstracts)**: Carga de propuestas con metadatos estructurados, validación de área temática por coordinadores, asignación por pares y emisión de dictámenes (Aceptado/Rechazado) con derecho a reenvío único por corrección.
3. **Módulo de Finanzas y Control de Pagos**: Emisión automática de órdenes de pago basadas en el rol y dictamen, carga de comprobantes digitales, validación financiera (Aprobado/Rechazado), soporte de condonación de pagos por comités y conciliación contable.
4. **Ciclo de Revisión por Pares Ciegos de Artículos Extensos (Full Papers)**: Filtro inicial de formato editorial, asignación a doble revisor ciego, rúbrica estandarizada de 6 reactivos técnicos, algoritmo de cálculo de consenso por mayoría/unanimidad/conflicto, emisión y carga de dictámenes firmados en PDF.
5. **Carga y Preparación Editorial de Versiones Finales (Camera-Ready)**: Recepción de archivos editables (`.doc`/`.docx`) con autores, adscripciones e ilustraciones finales para envío a revista indexada.
6. **Generación de Reportes y Memorias**: Exportación de datos analíticos a CSV con compatibilidad Excel (BOM UTF-8), dashboards interactivos y generación dinámica de dictámenes en PDF con FPDF.

---

### 1.2 Matriz de Roles y Control de Acceso (RBAC)

El sistema implementa un control de acceso basado en roles (**Role-Based Access Control - RBAC**) gestionado mediante la tabla pivote `usuario_roles`. Los roles y sus responsabilidades son:

| ID Rol | Nombre del Rol | Responsabilidades y Permisos en el Sistema |
| :---: | :--- | :--- |
| **1** | **Administrador** | Control total de la plataforma: gestión de usuarios, asignación de roles, activación/desactivación de cuentas, supervisión global de resúmenes, extensos y pagos, condonación de pagos, envío de correos masivos, regeneración de credenciales y exportación de reportes analíticos/memorias. |
| **2** | **Revisor** | Dictaminación preliminar de resúmenes científicos asignados según su área temática de adscripción. |
| **3** | **Revisor de Extenso** (Histórico) | Rol base para la evaluación de versiones iniciales de artículos extensos. |
| **4** | **Autor** | Envío de resúmenes científicos, carga de artículos completos (extensos), consulta de dictámenes, carga de versiones corregidas, carga de comprobantes de pago y envío de la versión final editable (`.docx`). |
| **5** | **Coordinador / Coordinador de Área** | Supervisión de resúmenes por área temática, validación de pertinencia de área, asignación de revisores a resúmenes y extensos, supervisión de tiempos de revisión, aprobación de formatos y gestión de versiones finales para revista. |
| **6** | **Revisor de Pagos** | Panel financiero especializado: revisión de comprobantes bancarios subidos por participantes, aprobación, rechazo con observaciones y condonación de adeudos con trazabilidad. |
| **7** | **Asistente con Cartel** | Envío de resúmenes bajo la modalidad de póster/cartel científico y gestión de pagos asociados a dicha modalidad. |
| **8** | **Revisor de Extensos** | Evaluador científico especializado con perfil curricular completo (SNI, ORCID, especialidad); realiza la evaluación doble ciego de artículos extensos con formulario estructurado y firma de dictamen. |

---

## 2. ARQUITECTURA DEL SOFTWARE Y PATRONES DE DISEÑO

Cortex está construido sin sobrecargar dependencias de frameworks externos pesados (como Laravel o Symfony), lo que garantiza máxima velocidad de ejecución, portabilidad en servidores compartidos (cPanel / Apache / IIS) y bajo consumo de memoria.

```
+-------------------------------------------------------------------------------+
|                                NAVEGADOR WEB                                  |
|         (Bootstrap 5.3, Bootstrap Icons, SweetAlert2, DataTables, ChartJS)    |
+-------------------------------------------------------------------------------+
                                      |  HTTP Requests (GET, POST JSON/FormData)
                                      v
+-------------------------------------------------------------------------------+
|                      FRONT CONTROLLER (public/index.php)                      |
|  - Carga de Entorno (.env vía Dotenv)                                         |
|  - Manejo de Sesión (session_start)                                           |
|  - Verificación Global Anti-CSRF (CSRFHelper)                                 |
|  - Enrutador MVC Dinámico (Controlador / Método / Parámetros)                 |
+-------------------------------------------------------------------------------+
                                      |
         +----------------------------+----------------------------+
         v                                                         v
+---------------------------------+               +---------------------------------+
|      CONTROLADORES (app/controllers)    |               |         HELPERS Y LIBS          |
| - UsuarioController             |               | - CSRFHelper (Tokens Seguros)   |
| - ResumenController             |               | - MailHelper (PHPMailer SMTP)   |
| - ExtensoController             |               | - FPDF 1.8.6 (Generador PDF)    |
| - PagoController                |               +---------------------------------+
| - AdministradorController       |                                |
| - CoordinadorController         |                                |
| - RevisorController             |                                |
| - RevisorExtensosController     |                                |
| - RevisorPagosController        |                                |
| - ReporteController             |                                |
| - ArchivoController             |                                |
| - PasswordResetController       |                                |
+---------------------------------+                                |
         |                                                         |
         v                                                         v
+---------------------------------+               +---------------------------------+
|       MODELOS (app/models)      |               |     VISTAS (app/views/)         |
| - Usuario, Resumen, Extenso     |<--------------| - Layout (header / footer)      |
| - EvaluacionExtenso, Pago       |  Renderizado  | - Módulos por Rol y Acción      |
| - Revision, AreaTematica        |               +---------------------------------+
+---------------------------------+
         |
         v (Consultas Preparadas PDO)
+-------------------------------------------------------------------------------+
|                     BASE DE DATOS RELACIONAL (MySQL 8 / MariaDB)              |
|        fasbited_ccti25: tablas relacionales con integridad referencial        |
+-------------------------------------------------------------------------------+
```

### 2.1 Patrones de Diseño Implementados

1. **Front Controller**:
   Un único archivo de entrada (`public/index.php`) intercepta todas las peticiones entrantes. Gestiona la configuración del entorno, inicializa la sesión, ejecuta la verificación de seguridad anti-CSRF para solicitudes `POST`, resuelve la URL recibida y despacha la ejecución al controlador y acción correspondientes.
2. **Modelo-Vista-Controlador (MVC)**:
   - **Controladores (`app/controllers/`)**: Contienen la lógica de orquestación, validación de permisos por rol, parsing de entradas y despacho de respuestas (HTML o JSON).
   - **Modelos (`app/models/`)**: Encapsulan la lógica de negocio, cálculos de plazos, validaciones de consenso y la interacción con la base de datos a través de sentencias SQL preparadas con PDO.
   - **Vistas (`app/views/`)**: Plantillas en PHP/HTML encargadas de la renderización del frontend con diseño responsivo.
3. **Singleton de Conexión a Base de Datos**:
   La clase `Database` (`config/database.php`) implementa el patrón Singleton a través de un método estático `conectar()`, reutilizando una única instancia de `PDO` por ciclo de vida de la petición para optimizar recursos.
4. **Data Access Object (DAO) / Active Record Híbrido**:
   Los modelos representan tanto las entidades (`Usuario`, `Resumen`, `Extenso`) con sus propiedades públicas como los métodos estáticos y de instancia para ejecutar transacciones seguras (`guardar()`, `buscarPorId()`, `actualizarEstatus()`).
5. **Secure File Streaming (Storage Abstraction)**:
   El controlador `ArchivoController` funciona como proxy seguro para servir documentos alojados en la carpeta privada `uploads/`, verificando que el usuario tenga sesión activa y validando tipos MIME antes de enviar el contenido al navegador.

---

## 3. ESTRUCTURA COMPLETA DEL DIRECTORIO DE TRABAJO

```text
cortex/
├── .env                              # Archivo de configuración de variables de entorno
├── .gitignore                        # Reglas de exclusión para Git
├── composer.json                     # Definición de dependencias Composer
├── composer.lock                     # Bloqueo de versiones de librerías
├── README.md                         # Resumen del proyecto e instrucciones básicas
├── DOCUMENTACION_TECNICA.md          # Documento de arquitectura general
├── DOCUMENTACION_TECNICA_EXHAUSTIVA.md# Documentación técnica integral (este archivo)
├── database/schema.sql               # Esquema y catálogos (sin datos personales)
│
├── app/                              # Directorio principal de la aplicación
│   ├── controllers/                  # Controladores del sistema
│   │   ├── AdministradorController.php   # Panel Admin, analíticas, exportaciones, gestión global
│   │   ├── ArchivoController.php         # Servidor seguro de archivos adjuntos y comprobantes
│   │   ├── CoordinadorController.php     # Gestión de resúmenes y asignaciones temáticas
│   │   ├── ExtensoController.php         # Carga, reenvío y versión final de extensos por autores
│   │   ├── HomeController.php            # Página de bienvenida y dashboard según rol
│   │   ├── PagoController.php            # Subida de comprobantes y consulta de estado de pago
│   │   ├── PasswordResetController.php   # Recuperación de contraseñas vía token por correo
│   │   ├── ReporteController.php         # Generación de dictámenes oficiales en PDF (FPDF)
│   │   ├── ResumenController.php         # Envío, corrección y listado de propuestas de resumen
│   │   ├── RevisorController.php         # Panel de Coordinadores de Área y supervisión
│   │   ├── RevisorExtensosController.php # Evaluación y firma de artículos extensos
│   │   ├── RevisorPagosController.php    # Panel de validación de comprobantes y condonaciones
│   │   └── UsuarioController.php         # Autenticación, registro, perfil y contraseñas
│   │
│   ├── helpers/                      # Clases de utilidades transversales
│   │   ├── CSRFHelper.php                # Generación y validación de tokens anti-CSRF
│   │   └── MailHelper.php                # Wrapper de PHPMailer para despacho de correos SMTP
│   │
│   ├── lib/                          # Librerías embebidas
│   │   └── fpdf186/                      # FPDF versión 1.8.6 para generación de documentos PDF
│   │       ├── fpdf.php
│   │       └── font/
│   │
│   ├── models/                       # Capa de datos y lógica de negocio
│   │   ├── AreaTematica.php              # Catálogo de áreas científicas
│   │   ├── EvaluacionExtenso.php         # Evaluaciones, veredictos, firmas y consenso
│   │   ├── Extenso.php                   # Artículos extensos, versiones y entregables finales
│   │   ├── Pago.php                      # Órdenes de pago, comprobantes, condonaciones y finanzas
│   │   ├── Resumen.php                   # Propuestas de resúmenes, metadatos y estatus
│   │   ├── Revision.php                  # Revisiones individuales de resúmenes
│   │   └── Usuario.php                   # Cuentas, roles, perfiles de revisor y seguridad
│   │
│   └── views/                        # Vistas organizadas por módulo y rol
│       ├── admin/                        # Vistas del Administrador (dashboard, usuarios, pagos, reportes)
│       ├── coordinador/                  # Vistas de Coordinación general
│       ├── extenso/                      # Vistas para subir y reenviar extensos y versión final
│       ├── layout/                       # Estructura común (header.php, footer.php)
│       ├── pago/                         # Vistas de pagos de usuario
│       ├── password/                     # Vistas de solicitud y cambio de contraseña
│       ├── resumen/                      # Vistas de creación, reenvío y listado de resúmenes
│       ├── revisor/                      # Vistas del Coordinador de Área y supervisión
│       ├── revisor_extensos/             # Vistas de evaluación, rúbrica, perfil y firma
│       ├── revisor_pagos/                # Vistas de revisión financiera de comprobantes
│       ├── usuario/                      # Vistas de login, registro y perfil
│       └── home.php                      # Vista de inicio dinámica con accesos rápidos
│
├── config/                           # Configuraciones globales
│   ├── app.php                       # Constantes de URL y funciones de redirección
│   └── database.php                  # Conexión Singleton con PDO a MySQL
│
├── core/                             # Componentes del núcleo
│   └── Router.php                    # Router de respaldo
│
├── database/                         # Scripts de migraciones incrementales
│   └── extenso_version_final.sql     # Script DDL para la tabla de versiones finales
│
├── public/                           # Raíz web pública accesible por el servidor web
│   ├── .htaccess                     # Reglas mod_rewrite para Apache
│   ├── web.config                    # Reglas URL Rewrite para IIS
│   ├── index.php                     # Punto de entrada único (Front Controller)
│   └── assets/                       # Recursos estáticos (CSS, JS, imágenes, logos)
│       ├── docs/
│       └── img/
│
├── uploads/                          # Directorio de almacenamiento de archivos privados
│   ├── evaluaciones_firmadas/        # PDFs de dictámenes firmados por los revisores
│   ├── extensos/                     # PDFs de las versiones de artículos extensos
│   ├── extensos_finales/             # Archivos editables .doc/.docx finales para la revista
│   ├── pagos/                        # Comprobantes bancarios en JPG, PNG o PDF
│   └── revisores_perfil/             # Fotos de perfil y comprobantes de acreditación SNI
│
└── vendor/                           # Dependencias gestionadas por Composer
    ├── autoload.php
    ├── phpmailer/
    └── vlucas/
```

---

## 4. MODELO DE DATOS Y ESQUEMA DE BASE DE DATOS

La base de datos relacional `fasbited_ccti25` está diseñada bajo principios de normalización e integridad referencial en motor **InnoDB** con codificación `utf8mb4`.

### 4.1 Diagrama Entidad-Relación (ERD)

```mermaid
erDiagram
    USUARIOS ||--o{ USUARIO_ROLES : "posee"
    ROLES ||--o{ USUARIO_ROLES : "asignado_a"
    AREAS_TEMATICAS ||--o{ USUARIOS : "adscribe"
    AREAS_TEMATICAS ||--o{ RESUMENES : "clasifica"
    
    USUARIOS ||--o{ RESUMENES : "autor_de"
    USUARIOS ||--o{ REVISIONES : "dictamina"
    USUARIOS ||--o{ PAGOS : "realiza"
    USUARIOS ||--o{ EVALUACIONES_EXTENSOS : "evalua"
    USUARIOS ||--o| REVISORES_EXTENSOS_PERFIL : "perfil_academico"
    
    RESUMENES ||--o{ REVISIONES : "recibe"
    RESUMENES ||--o| EXTENSOS : "origina"
    RESUMENES ||--o{ PAGOS : "factura"
    
    EXTENSOS ||--o{ EXTENSO_VERSIONES : "versionado_en"
    EXTENSOS ||--o| EXTENSO_VERSION_FINAL : "entrega_final"
    
    EXTENSO_VERSIONES ||--o{ EVALUACIONES_EXTENSOS : "evaluado_en"
    
    USUARIOS {
        int id PK
        string nombre_completo
        string correo UK
        string contrasena
        string institucion_procedencia
        int area_id FK
        tinyint activo
        timestamp fecha_registro
    }
    
    ROLES {
        int id PK
        string nombre_rol UK
    }
    
    USUARIO_ROLES {
        int usuario_id PK, FK
        int rol_id PK, FK
    }
    
    AREAS_TEMATICAS {
        int id PK
        string nombre_area
        text descripcion
    }
    
    RESUMENES {
        int id PK
        int autor_id FK
        string autor_principal
        string titulo
        text coautores
        text resumen_texto
        int area_id FK
        string estatus
        int intento_envio
        timestamp fecha_envio
        timestamp fecha_ultima_modificacion
        string palabras_clave
        string adscripcion1
        string adscripcion2
    }
    
    REVISIONES {
        int id PK
        int resumen_id FK
        int revisor_id FK
        string veredicto
        text comentarios
        timestamp fecha_asignacion
        timestamp fecha_revision
    }
    
    PAGOS {
        int id PK
        int usuario_id FK
        int resumen_id FK
        decimal monto
        string tipo_pago
        string comprobante_ruta
        string estatus_pago
        int revisor_pago_id FK
        timestamp fecha_carga
        timestamp fecha_revision_pago
        text comentarios_rechazo
    }
    
    EXTENSOS {
        int id PK
        int resumen_id FK, UK
        string estatus_extenso
        text comentarios_formato
    }
    
    EXTENSO_VERSIONES {
        int id PK
        int extenso_id FK
        int intento
        string archivo_ruta
        timestamp fecha_subida
    }
    
    EVALUACIONES_EXTENSOS {
        int id PK
        int extenso_version_id FK
        int revisor_id FK
        json respuestas_formulario
        text observaciones_generales
        string veredicto
        text argumento_rechazo
        string pdf_firmado_ruta
        string estatus_evaluacion
        text comentarios_coordinador
        timestamp fecha_asignacion
        timestamp fecha_evaluacion
    }
    
    EXTENSO_VERSION_FINAL {
        int id PK
        int extenso_id FK, UK
        string archivo_ruta
        timestamp fecha_envio
    }
    
    REVISORES_EXTENSOS_PERFIL {
        int id PK
        int usuario_id FK, UK
        string grado_academico
        string afiliacion_institucional
        string cargo_actual
        string area_especialidad
        string orcid
        string google_scholar_id
        string comprobante_sni_ruta
        string foto_ruta
        tinyint acepta_terminos
        timestamp fecha_registro
    }
    
    PASSWORD_RESETS {
        int id PK
        string email
        string token
        timestamp created_at
    }
```

---

### 4.2 Diccionario Exhaustivo de Datos

#### 1. Tabla: `usuarios`
Almacena las cuentas de usuario de todos los perfiles de la plataforma.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción y Restricciones |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria identificadora del usuario. |
| `nombre_completo` | `VARCHAR(150)` | NO | | Nombre y apellidos del usuario. |
| `correo` | `VARCHAR(100)` | NO | | Correo electrónico único para inicio de sesión y notificaciones. |
| `contrasena` | `VARCHAR(255)` | NO | | Hash de contraseña generado con `password_hash(PASSWORD_BCRYPT)`. |
| `institucion_procedencia` | `VARCHAR(150)` | SÍ | NULL | Universidad, centro de investigación o empresa del participante. |
| `area_id` | `INT` | SÍ | NULL | Clave foránea referenciando `areas_tematicas(id)`. |
| `activo` | `TINYINT(1)` | NO | 1 | Indicador de estado para borrado lógico (1 = Activo, 0 = Desactivado). |
| `fecha_registro` | `TIMESTAMP` | NO | CURRENT_TIMESTAMP | Fecha y hora de creación de la cuenta. |

#### 2. Tabla: `roles`
Catálogo de roles del sistema.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria del rol. |
| `nombre_rol` | `VARCHAR(50)` | NO | | Nombre descriptivo del rol (ej. `Administrador`, `Autor`, `Revisor de Extensos`). |

#### 3. Tabla: `usuario_roles`
Tabla asociativa de relación muchos a muchos entre usuarios y roles.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `usuario_id` | `INT` | NO | | Clave foránea a `usuarios(id)`. ON DELETE CASCADE. |
| `rol_id` | `INT` | NO | | Clave foránea a `roles(id)`. ON DELETE CASCADE. |
| *PK Compuesta* | `(usuario_id, rol_id)` | NO | | Clave primaria compuesta para prevenir duplicidad. |

#### 4. Tabla: `areas_tematicas`
Catálogo de áreas de conocimiento del congreso.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria del área. |
| `nombre_area` | `VARCHAR(100)` | NO | | Nombre del área temática (ej. *Tecnologías inteligentes*, *Fibras ópticas*). |
| `descripcion` | `TEXT` | NO | | Alcance temático y descripción del área. |

#### 5. Tabla: `resumenes`
Almacena las propuestas de resúmenes enviadas por autores y ponentes.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria del resumen. |
| `autor_id` | `INT` | NO | | Clave foránea a `usuarios(id)`. |
| `autor_principal` | `VARCHAR(150)` | SÍ | NULL | Nombre del ponente o autor principal. |
| `titulo` | `VARCHAR(255)` | NO | | Título oficial de la propuesta científica. |
| `coautores` | `TEXT` | SÍ | NULL | Lista de coautores delimitados por comas o saltos de línea. |
| `resumen_texto` | `TEXT` | NO | | Contenido textual del resumen (máximo 1500 caracteres). |
| `area_id` | `INT` | NO | | Clave foránea a `areas_tematicas(id)`. |
| `estatus` | `ENUM(...)` | NO | 'Pendiente de Asignacion' | Valores: `'Pendiente de Asignacion'`, `'En Revision'`, `'Aceptado'`, `'Rechazado'`. |
| `intento_envio` | `INT` | NO | 1 | Contador de intentos de envío (1 = Envío inicial, 2 = Corrección tras rechazo). |
| `fecha_envio` | `TIMESTAMP` | SÍ | NULL | Fecha y hora en que se completó el envío. |
| `fecha_ultima_modificacion` | `TIMESTAMP` | NO | CURRENT_TIMESTAMP ON UPDATE | Marca temporal de última modificación. |
| `palabras_clave` | `VARCHAR(255)` | SÍ | NULL | Palabras clave separadas por comas. |
| `adscripcion1` | `VARCHAR(255)` | SÍ | NULL | Institución o laboratorio de adscripción principal. |
| `adscripcion2` | `VARCHAR(255)` | SÍ | NULL | Institución o facultad de adscripción secundaria. |

#### 6. Tabla: `revisiones`
Registros de dictámenes de resúmenes emitidos por revisores o coordinadores.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria de la revisión. |
| `resumen_id` | `INT` | NO | | Clave foránea a `resumenes(id)`. |
| `revisor_id` | `INT` | NO | | Clave foránea a `usuarios(id)`. |
| `veredicto` | `ENUM(...)` | NO | 'Pendiente' | Valores: `'Pendiente'`, `'Aceptado'`, `'Rechazado'`. |
| `comentarios` | `TEXT` | SÍ | NULL | Retroalimentación cualitativa para el autor. |
| `fecha_asignacion` | `TIMESTAMP` | NO | CURRENT_TIMESTAMP | Fecha en que fue asignado el resumen al revisor. |
| `fecha_revision` | `TIMESTAMP` | SÍ | NULL | Fecha en que el revisor emitió su dictamen. |

#### 7. Tabla: `pagos`
Control financiero de cuotas de inscripción y publicación.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria del pago. |
| `usuario_id` | `INT` | NO | | Clave foránea a `usuarios(id)`. |
| `resumen_id` | `INT` | SÍ | NULL | Clave foránea a `resumenes(id)` si aplica a un trabajo. |
| `monto` | `DECIMAL(10,2)`| NO | | Monto monetario en MXN (ej. 300.00, 500.00, 1000.00, 0.00 condonado). |
| `tipo_pago` | `VARCHAR(100)` | NO | | Concepto (ej. *Publicacion de Resumen*, *Inscripción Asistente Estudiante*). |
| `comprobante_ruta` | `VARCHAR(255)` | SÍ | NULL | Nombre del archivo subido en `uploads/pagos/`. |
| `estatus_pago` | `ENUM(...)` | NO | 'Pendiente' | Valores: `'Pendiente'`, `'Aprobado'`, `'Rechazado'`. |
| `revisor_pago_id` | `INT` | SÍ | NULL | ID del usuario (`Revisor de Pagos` o `Admin`) que validó o condonó. |
| `fecha_carga` | `TIMESTAMP` | NO | CURRENT_TIMESTAMP | Fecha en que se subió el comprobante. |
| `fecha_revision_pago` | `TIMESTAMP` | SÍ | NULL | Fecha en que se aprobó, rechazó o condonó el pago. |
| `comentarios_rechazo`| `TEXT` | SÍ | NULL | Motivo de rechazo para corrección del comprobante. |

#### 8. Tabla: `extensos`
Entidad que representa el artículo extenso derivado de un resumen aceptado.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria del extenso. |
| `resumen_id` | `INT` | NO | | Clave foránea a `resumenes(id)`. Restricción UNIQUE. |
| `estatus_extenso` | `VARCHAR(50)` | NO | 'Pendiente de Filtro' | Estados: `'Pendiente de Filtro'`, `'Pendiente de Asignacion'`, `'En Revisión'`, `'Aceptado Final'`, `'Aceptado con Correcciones'`, `'Rechazado'`, `'Conflicto'`, `'Rechazado por Formato'`, `'Corregir extenso final'`. |
| `comentarios_formato` | `TEXT` | SÍ | NULL | Observaciones del coordinador sobre el formato general. |

#### 9. Tabla: `extenso_versiones`
Historial de archivos PDF subidos para cada artículo extenso.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria de la versión. |
| `extenso_id` | `INT` | NO | | Clave foránea a `extensos(id)`. |
| `intento` | `INT` | NO | 1 | Número correlativo de versión (v1, v2, v3...). |
| `archivo_ruta` | `VARCHAR(255)` | NO | | Nombre físico del archivo en `uploads/extensos/`. |
| `fecha_subida` | `TIMESTAMP` | NO | CURRENT_TIMESTAMP | Fecha de carga del documento. |

#### 10. Tabla: `evaluaciones_extensos`
Evaluaciones técnicas individuales por versión de extenso realizadas por revisores.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria de la evaluación. |
| `extenso_version_id` | `INT` | NO | | Clave foránea a `extenso_versiones(id)`. |
| `revisor_id` | `INT` | NO | | Clave foránea a `usuarios(id)`. |
| `respuestas_formulario`| `JSON` | SÍ | NULL | Objeto JSON con las respuestas (`si`/`no`) a las 6 preguntas de la rúbrica. |
| `observaciones_generales`| `TEXT` | SÍ | NULL | Retroalimentación técnica detallada (comentarios mayores/menores). |
| `veredicto` | `ENUM(...)` | SÍ | 'Pendiente' | Valores: `'Pendiente'`, `'Favorable y Publicable'`, `'Favorable con Correcciones'`, `'No Publicable'`. |
| `argumento_rechazo` | `TEXT` | SÍ | NULL | Justificación obligatoria en caso de dictamen *No Publicable*. |
| `pdf_firmado_ruta` | `VARCHAR(255)` | SÍ | NULL | Nombre del PDF oficial firmado cargado en `uploads/evaluaciones_firmadas/`. |
| `estatus_evaluacion` | `ENUM(...)` | SÍ | 'Pendiente' | Valores: `'Pendiente'`, `'Pendiente de Firma'`, `'Pendiente de Validación'`, `'Validada'`, `'Rechazada por Coordinador'`. |
| `comentarios_coordinador`| `TEXT`| SÍ | NULL | Comentarios del coordinador al validar el dictamen. |
| `fecha_asignacion` | `TIMESTAMP` | SÍ | CURRENT_TIMESTAMP | Fecha en que se asignó la evaluación al revisor. |
| `fecha_evaluacion` | `TIMESTAMP` | SÍ | NULL | Fecha en que el revisor emitió la evaluación. |

#### 11. Tabla: `extenso_version_final`
Almacena el entregable editable final (`.doc`/`.docx`) por extenso para envío a publicación en revista.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria. |
| `extenso_id` | `INT` | NO | | Clave foránea a `extensos(id)`. Restricción UNIQUE. |
| `archivo_ruta` | `VARCHAR(255)` | NO | | Nombre físico del archivo en `uploads/extensos_finales/`. |
| `fecha_envio` | `TIMESTAMP` | NO | CURRENT_TIMESTAMP ON UPDATE | Fecha de recepción o reemplazo de la versión final. |

#### 12. Tabla: `revisores_extensos_perfil`
Datos curriculares y acreditaciones científicas del revisor de artículos extensos.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria del perfil. |
| `usuario_id` | `INT` | NO | | Clave foránea a `usuarios(id)`. Restricción UNIQUE. |
| `grado_academico` | `VARCHAR(50)` | NO | | Doctorado, Maestría, Especialidad, etc. |
| `afiliacion_institucional` | `VARCHAR(150)` | NO | | Institución u organismo de adscripción. |
| `cargo_actual` | `VARCHAR(100)` | NO | | Cargo o nombramiento académico. |
| `area_especialidad` | `VARCHAR(150)` | NO | | Línea de investigación o especialidad técnica. |
| `orcid` | `VARCHAR(50)` | SÍ | NULL | Identificador ORCID (ej. `0000-0002-1825-0097`). |
| `google_scholar_id` | `VARCHAR(50)` | SÍ | NULL | ID de perfil en Google Scholar. |
| `comprobante_sni_ruta` | `VARCHAR(255)`| NO | | Nombre del comprobante PDF en `uploads/revisores_perfil/`. |
| `foto_ruta` | `VARCHAR(255)` | SÍ | NULL | Nombre de la imagen de fotografía en `uploads/revisores_perfil/`. |
| `acepta_terminos` | `TINYINT(1)` | NO | 0 | Confirmación de aceptación de términos y confidencialidad (1/0). |
| `fecha_registro` | `TIMESTAMP` | NO | CURRENT_TIMESTAMP | Fecha de registro del perfil. |

#### 13. Tabla: `password_resets`
Tokens temporales para recuperación segura de contraseñas.

| Campo | Tipo de Dato | Nulo | Por Defecto | Descripción |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT` | NO | AUTO_INCREMENT | Clave primaria. |
| `email` | `VARCHAR(100)` | NO | | Correo del solicitante. |
| `token` | `VARCHAR(64)` | NO | | Token criptográfico aleatorio de 32 bytes (`bin2hex`). |
| `created_at` | `TIMESTAMP` | NO | CURRENT_TIMESTAMP | Fecha de generación del token. |

---

## 5. FLUJOS DE TRABAJO Y LÓGICA DE NEGOCIO (WORKFLOWS)

### 5.1 Flujo 1: Registro, Autenticación y Carga de Órdenes de Pago

```mermaid
sequenceDiagram
    autonumber
    actor Usuario
    participant UC as UsuarioController
    participant ModelU as Modelo Usuario
    participant ModelP as Modelo Pago
    participant Mail as MailHelper (PHPMailer)

    Usuario->>UC: POST /usuario/registrar (nombre, correo, pass, tipo_registro)
    UC->>ModelU: buscarPorCorreo(correo)
    alt Correo ya registrado
        UC-->>Usuario: HTTP 409 Conflict ("Correo ya registrado")
    else Correo disponible
        UC->>ModelU: guardar() [Hasheo Bcrypt]
        UC->>ModelU: asignarRol(usuario_id, rol_id)
        alt tipo_registro = 'asistente_estudiante' (Monto: $300.00)
            UC->>ModelP: crearPagoInscripcion(usuario_id, "Inscripción Asistente Estudiante", 300.00)
        else tipo_registro = 'asistente_profesionista' (Monto: $1000.00)
            UC->>ModelP: crearPagoInscripcion(usuario_id, "Inscripción Asistente Profesionista", 1000.00)
        end
        UC->>Mail: enviarCorreo(correo, nombre, "Bienvenido al Cortex", HTML)
        UC-->>Usuario: HTTP 201 Created ("Usuario registrado con éxito")
    end
```

---

### 5.2 Flujo 2: Ciclo de Vida del Resumen Científico

```mermaid
stateDiagram-v2
    [*] --> Pendiente_de_Asignacion : Autor envía resumen (Intento 1)
    
    Pendiente_de_Asignacion --> En_Revision : Coordinador valida Área Temática
    
    En_Revision --> Aceptado : Revisor emite veredicto 'Aceptado'
    En_Revision --> Rechazado : Revisor emite veredicto 'Rechazado'
    
    Aceptado --> Generacion_Pago : Sistema genera orden de pago ($1000 Autor / $500 Cartel)
    Generacion_Pago --> Creacion_Extenso : Si es Autor, se crea registro en tabla 'extensos'
    
    Rechazado --> Pendiente_de_Asignacion : Autor edita y reenvía (Intento 2)
    Rechazado --> [*] : Si fue rechazado en Intento 2 (Fin de ciclo)
```

**Reglas de negocio del Resumen:**
1. Longitud máxima del cuerpo del resumen: **1500 caracteres**.
2. Al registrarse un dictamen **Aceptado**:
   - Si el autor posee el rol `Autor`, se genera orden de pago por **$1,000.00 MXN** y se inicializa la entrada en `extensos`.
   - Si el autor posee el rol `Asistente con Cartel`, se genera orden de pago por **$500.00 MXN**.
3. Si el resumen es **Rechazado** en su primer intento (`intento_envio = 1`), el autor puede editarlo y reenviarlo (`intento_envio = 2`), purgando las revisiones previas y reingresando a `'Pendiente de Asignacion'`.

---

### 5.3 Flujo 3: Ciclo de Arbitraje Doble Ciego y Consenso de Artículos Extensos

```mermaid
sequenceDiagram
    autonumber
    actor Autor
    participant EC as ExtensoController
    actor Coordinador as Coordinador de Área
    actor Revisor1 as Revisor Extensos 1
    actor Revisor2 as Revisor Extensos 2
    participant ModelEE as EvaluacionExtenso
    participant ModelE as Extenso

    Autor->>EC: Subir PDF Extenso v1
    EC->>ModelE: Estatus: 'Pendiente de Filtro'
    
    Coordinador->>EC: Revisar formato general
    alt Formato con errores
        Coordinador->>EC: devolverExtensoPorFormato(comentarios)
        EC->>ModelE: Estatus: 'Rechazado por Formato'
    else Formato Aprobado
        Coordinador->>EC: aprobarFormatoExtenso()
        EC->>ModelE: Estatus: 'Pendiente de Asignacion'
        Coordinador->>EC: asignarRevisoresExtenso(Revisor1, Revisor2)
        EC->>ModelEE: asignarRevisores(version_id, [R1_id, R2_id])
        EC->>ModelE: Estatus: 'En Revisión'
    end

    par Evaluación Revisor 1
        Revisor1->>ModelEE: procesarEvaluacion(6 preguntas, observaciones, veredicto)
        alt Veredicto == 'Favorable y Publicable'
            Revisor1->>ModelEE: subirPdfFirmado(dictamen_firmado.pdf)
            ModelEE->>ModelEE: Estatus: 'Validada'
        else Veredicto != 'Favorable y Publicable'
            ModelEE->>ModelEE: Estatus: 'Validada'
        end
        ModelEE->>ModelEE: verificarConsenso(version_id)
    and Evaluación Revisor 2
        Revisor2->>ModelEE: procesarEvaluacion(6 preguntas, observaciones, veredicto)
        alt Veredicto == 'Favorable y Publicable'
            Revisor2->>ModelEE: subirPdfFirmado(dictamen_firmado.pdf)
            ModelEE->>ModelEE: Estatus: 'Validada'
        else Veredicto != 'Favorable y Publicable'
            ModelEE->>ModelEE: Estatus: 'Validada'
        end
        ModelEE->>ModelEE: verificarConsenso(version_id)
    end
```

#### Algoritmo de Cálculo de Consenso (`EvaluacionExtenso::verificarConsenso`)

El método normaliza los veredictos emitidos y ejecuta la siguiente lógica determinista al contar con $\ge 2$ evaluaciones validadas:

| Evaluación Revisor 1 | Evaluación Revisor 2 | Veredicto Resultante del Extenso | Acción / Notificación |
| :--- | :--- | :--- | :--- |
| *Favorable y Publicable* | *Favorable y Publicable* | **`Aceptado Final`** | Notificación por correo al autor invitándolo a subir la **Versión Final Editable** (`.doc`/`.docx`). |
| *Favorable y Publicable* | *Favorable con Correcciones* | **`Aceptado con Correcciones`** | El autor debe subir una nueva versión (v2) atendiendo observaciones. |
| *Favorable con Correcciones* | *Favorable con Correcciones* | **`Aceptado con Correcciones`** | El autor debe subir una nueva versión (v2) atendiendo observaciones. |
| *No Publicable* | *No Publicable* | **`Rechazado`** | Se notifica el rechazo definitivo del manuscrito. |
| *Favorable (cualquiera)* | *No Publicable* | **`Conflicto`** | Empate 1 vs 1. El coordinador asigna un **Tercer Revisor** de desempate. |

**Desempate con 3 o más revisores (Mayoría absoluta):**
- Si $Veredictos(No\ Publicable) > Veredictos(Publicables) \implies$ **`Rechazado`**.
- Si $Veredictos(Publicables) > Veredictos(No\ Publicable) \implies$ **`Aceptado con Correcciones`** (o **`Aceptado Final`** si el 100% es favorable sin recomendaciones).
- En empate $\implies$ **`Conflicto`**.

---

### 5.4 Flujo 4: Carga y Validación de Versión Final para Revista (`.doc` / `.docx`)

1. Al alcanzar el estatus **`Aceptado Final`**, se habilita en el panel del Autor la ruta `/extenso/subirFinal/{extenso_id}`.
2. El autor debe adjuntar el archivo editable (`.doc` o `.docx`) conteniendo:
   - Nombres completos de todos los autores y coautores.
   - Adscripciones institucionales completas.
   - Figuras y tablas en alta resolución.
3. El archivo es almacenado en `uploads/extensos_finales/` y registrado en la tabla `extenso_version_final`.
4. Si el coordinador solicita ajustes editoriales menores, cambia el estatus a **`Corregir extenso final`** con comentarios específicos; el autor puede reemplazar el documento sin perder el historial.

---

### 5.5 Flujo 5: Módulo Financiero, Auditoría y Condonación de Pagos

1. **Carga de Comprobante**: El usuario sube su comprobante bancario (JPG, PNG, PDF) vía `/pago/subirComprobante` o `/pago/subirComprobanteExistente`.
2. **Revisión Financiera**: El `Revisor de Pagos` o `Administrador` inspecciona el archivo y valida la transacción:
   - **Aprobado**: El usuario queda solvente; si es autor, se desbloquea el módulo de carga de extenso.
   - **Rechazado**: Se registra el motivo del rechazo y se envía un correo automático para que el usuario resuba el comprobante.
3. **Condonación de Pago**: El Administrador o Revisor de Pagos puede condonar una orden de pago vía `/administrador/condonarPago`:
   - El monto del pago se fija en **`$0.00 MXN`**.
   - El estatus se establece inmediatamente como **`Aprobado`**.
   - Se guarda el ID del revisor y la marca de tiempo de la condonación para fines de auditoría.
   - Se notifica al usuario por correo electrónico confirmando la condonación otorgada.

---

## 6. CATÁLOGO COMPLETO DE ENDPOINTS Y ENRUTAMIENTO

El sistema procesa URLs estructuradas en el formato: `BASE_URL + controlador/metodo/param1/param2`.

### 6.1 Módulo de Usuarios y Autenticación (`UsuarioController`)

| Ruta / Método | Verbo HTTP | Roles Permitidos | Parámetros / Payload | Código HTTP | Descripción |
| :--- | :---: | :---: | :--- | :---: | :--- |
| `usuario/login` | GET | Público | Ninguno | 200 | Muestra el formulario de inicio de sesión. |
| `usuario/login` | POST | Público | `{"correo", "contrasena"}` | 200 / 400 | Valida credenciales e inicia variables de sesión. |
| `usuario/registrar` | GET | Público | Ninguno | 200 | Muestra el formulario de registro multi-perfil. |
| `usuario/registrar` | POST | Público | `{"nombre", "correo", "contrasena", "tipo_registro", "institucion"}` | 201 / 400 / 409 | Crea la cuenta de usuario y asigna rol/orden de pago. |
| `usuario/logout` | GET / POST | Autenticado | Ninguno | 302 Redirect | Destruye la sesión PHP y borra cookies. |
| `usuario/perfil` | GET | Autenticado | Ninguno | 200 | Muestra la vista de perfil de usuario. |
| `usuario/actualizarPerfil` | POST | Autenticado | `{"nombre_completo", "correo", "institucion_procedencia", "area_id"}` | 200 / 500 | Actualiza los datos generales de la cuenta. |
| `usuario/cambiarContrasena` | POST | Autenticado | `{"contrasena_actual", "nueva_contrasena"}` | 200 / 401 | Modifica la contraseña tras validar la actual. |

---

### 6.2 Módulo de Resúmenes Científicos (`ResumenController`)

| Ruta / Método | Verbo HTTP | Roles Permitidos | Parámetros / Payload | Código HTTP | Descripción |
| :--- | :---: | :---: | :--- | :---: | :--- |
| `resumen/crear` | GET | Autor / Cartel | Ninguno | 200 | Muestra el formulario para redactar un resumen. |
| `resumen/crear` | POST | Autor / Cartel | `{"titulo", "autor_principal", "coautores", "resumen_texto", "area_id", "palabras_clave", "adscripcion1", "adscripcion2"}` | 201 / 400 | Registra una nueva propuesta científica. |
| `resumen/misResumenes` | GET | Autor / Cartel | Ninguno | 200 | Panel del autor con el listado y estatus de sus resúmenes. |
| `resumen/listarPorAutor` | GET | Autor / Cartel | Ninguno | 200 JSON | Retorna en JSON los resúmenes del usuario logueado. |
| `resumen/vistaReenviar/{id}` | GET | Autor | `id` (Resumen ID) | 200 | Formulario para editar un resumen rechazado en intento 1. |
| `resumen/procesarReenvio/{id}` | POST | Autor | `id`, JSON con datos corregidos | 200 / 403 | Guarda la versión corregida e incrementa a intento 2. |
| `resumen/misExtensos` | GET | Autor | Ninguno | 200 | Panel del autor para gestionar artículos extensos. |

---

### 6.3 Módulo de Artículos Extensos (`ExtensoController`)

| Ruta / Método | Verbo HTTP | Roles Permitidos | Parámetros / Payload | Código HTTP | Descripción |
| :--- | :---: | :---: | :--- | :---: | :--- |
| `extenso/enviar/{id}` | GET | Autor | `id` (Extenso ID) | 200 | Vista para subir la primera versión del extenso (PDF). |
| `extenso/procesarEnvio/{id}`| POST | Autor | `id`, `multipart/form-data` (`archivo_extenso`) | 200 / 400 | Sube el PDF inicial y fija estatus en *Pendiente de Filtro*. |
| `extenso/reenviar/{id}` | GET | Autor | `id` (Extenso ID) | 200 | Vista para subir una nueva versión corregida (PDF). |
| `extenso/procesarReenvio/{id}`| POST | Autor | `id`, `multipart/form-data` (`archivo_extenso`) | 200 / 400 | Guarda la nueva versión y replica asignaciones previas. |
| `extenso/subirFinal/{id}` | GET | Autor | `id` (Extenso ID) | 200 | Vista para subir el documento final editable (`.docx`). |
| `extenso/procesarSubidaFinal/{id}` | POST | Autor | `id`, `multipart/form-data` (`archivo_extenso`) | 200 / 400 | Guarda o reemplaza el `.docx` en `extenso_version_final`. |

---

### 6.4 Módulo de Coordinación y Revisión de Área (`CoordinadorController` / `RevisorController`)

| Ruta / Método | Verbo HTTP | Roles Permitidos | Parámetros / Payload | Código HTTP | Descripción |
| :--- | :---: | :---: | :--- | :---: | :--- |
| `coordinador/dashboard` | GET | Coordinador / Admin | Ninguno | 200 | Panel con resúmenes pendientes de validación temática. |
| `coordinador/validarArea` | POST | Coordinador / Admin | `{"resumen_id", "area_id"}` | 200 / 409 | Valida el área y autoasigna al Coordinador de Área. |
| `revisor/dashboard` | GET | Coord. de Área / Admin | Ninguno | 200 | Dashboard principal del Coordinador de Área. |
| `revisor/evaluar/{id}` | GET | Coord. de Área | `id` (Resumen ID) | 200 | Vista para evaluar y emitir dictamen de un resumen. |
| `revisor/enviarEvaluacion` | POST | Coord. de Área | `{"resumen_id", "veredicto", "comentarios"}` | 200 / 400 | Dictamina el resumen y dispara órdenes de pago/extensos. |
| `revisor/gestionExtensos` | GET | Coord. de Área / Admin | Ninguno | 200 | Panel centralizado para gestionar el ciclo de extensos. |
| `revisor/aprobarFormatoExtenso` | POST | Coord. de Área / Admin | `{"extenso_id"}` | 200 / 400 | Aprueba el formato preliminar del extenso. |
| `revisor/devolverExtensoPorFormato` | POST | Coord. de Área / Admin | `{"extenso_id", "comentarios"}` | 200 / 400 | Devuelve el extenso al autor por fallas de formato. |
| `revisor/asignarRevisoresExtenso` | POST | Coord. de Área / Admin | `{"extenso_id", "revisores_ids": [id1, id2]}` | 200 / 400 | Asigna 2 revisores doble ciego al extenso. |
| `revisor/asignarTercerRevisor` | POST | Coord. de Área / Admin | `{"extenso_version_id", "revisor_id"}` | 200 / 400 | Asigna revisor de desempate en caso de conflicto. |
| `revisor/supervisionEvaluaciones` | GET | Coord. de Área / Admin | Ninguno | 200 | Supervisión de plazos, atrasos e historial de revisiones. |
| `revisor/enviarRecordatorio` | POST | Coord. de Área / Admin | `{"evaluacion_id"}` | 200 / 400 | Envía correo de recordatorio de plazo a un revisor. |
| `revisor/gestionRevisores` | GET | Coord. de Área / Admin | Ninguno | 200 | Directorio de revisores y monitoreo de su carga actual. |
| `revisor/extensosFinales` | GET | Coord. de Área / Admin | Ninguno | 200 | Gestión y validación de versiones finales `.docx`. |
| `revisor/devolverExtensoFinal` | POST | Coord. de Área / Admin | `{"extenso_id", "comentarios"}` | 200 / 400 | Solicita correcciones a la versión final para revista. |

---

### 6.5 Módulo de Revisores de Extensos (`RevisorExtensosController`)

| Ruta / Método | Verbo HTTP | Roles Permitidos | Parámetros / Payload | Código HTTP | Descripción |
| :--- | :---: | :---: | :--- | :---: | :--- |
| `revisorExtensos/completarPerfil`| GET | Revisor Extensos | Ninguno | 200 | Formulario obligatorio de registro curricular y SNI. |
| `revisorExtensos/guardarPerfil` | POST | Revisor Extensos | `multipart/form-data` (datos, SNI en PDF, foto) | 200 / 400 | Guarda datos curriculares y activa la cuenta del revisor. |
| `revisorExtensos/dashboard` | GET | Revisor Extensos | Ninguno | 200 | Listado de extensos asignados pendientes y completados. |
| `revisorExtensos/evaluar/{id}` | GET | Revisor Extensos | `id` (Evaluacion ID) | 200 | Rúbrica estructurada de 6 reactivos para evaluar. |
| `revisorExtensos/procesarEvaluacion/{id}` | POST | Revisor Extensos | `id`, respuestas p1..p6, observaciones, veredicto | 200 / 400 | Guarda el veredicto técnico del revisor. |
| `revisorExtensos/firmar/{id}` | GET | Revisor Extensos | `id` (Evaluacion ID) | 200 | Vista para descargar dictamen en PDF y subirlo firmado. |
| `revisorExtensos/subirPdfFirmado/{id}` | POST | Revisor Extensos | `id`, `multipart/form-data` (`pdf_firmado`) | 200 / 400 | Sube el PDF firmado y activa la verificación de consenso. |
| `revisorExtensos/guardarBorradorEvaluacion/{id}` | POST | Revisor Extensos | `id`, campos de formulario | 200 | Guarda temporalmente las respuestas sin dictaminar. |

---

### 6.6 Módulo Financiero y Administración (`PagoController` / `RevisorPagosController` / `AdministradorController`)

| Ruta / Método | Verbo HTTP | Roles Permitidos | Parámetros / Payload | Código HTTP | Descripción |
| :--- | :---: | :---: | :--- | :---: | :--- |
| `pago/index` | GET | Autenticado | Ninguno | 200 | Panel del participante con sus órdenes de pago activas. |
| `pago/subirComprobante` | POST | Autenticado | `multipart/form-data` (`comprobante`, monto, concepto)| 201 / 400 | Registra un nuevo pago con comprobante adjunto. |
| `pago/subirComprobanteExistente` | POST | Autenticado | `multipart/form-data` (`pago_id`, `comprobante`) | 200 / 400 | Adjunta comprobante a una orden existente. |
| `revisorPagos/dashboard` | GET | Revisor Pagos / Admin | Ninguno | 200 | Bandeja de pagos pendientes de validación. |
| `revisorPagos/procesarPago` | POST | Revisor Pagos / Admin | `{"pago_id", "nuevo_estatus", "comentarios"}` | 200 / 400 | Aprueba o rechaza el pago notificando por correo. |
| `administrador/dashboard` | GET | Administrador | Ninguno | 200 | Dashboard con estadísticas globales de resúmenes. |
| `administrador/usuarios` | GET | Administrador | Ninguno | 200 | Módulo integral de gestión y filtrado de usuarios. |
| `administrador/crearUsuario` | POST | Administrador | `{"nombre", "correo", "rol_id", "institucion", "area_id"}` | 201 / 409 | Crea usuario y envía credenciales temporales por correo. |
| `administrador/actualizarUsuario/{id}` | POST | Administrador | `id`, `{"detalles": {...}, "roles_ids": [...]}` | 200 | Modifica datos y roles de cualquier usuario. |
| `administrador/eliminarUsuario/{id}` | POST | Administrador | `id` | 200 | Desactiva lógicamente una cuenta (`activo = 0`). |
| `administrador/reactivarUsuario/{id}` | POST | Administrador | `id` | 200 | Reactiva una cuenta desactivada (`activo = 1`). |
| `administrador/condonarPago` | POST | Admin / Revisor Pagos | `pago_id`, `csrf_token` | 200 / 403 | Condonación de pago a $0.00 con auditoría. |
| `administrador/reportes` | GET | Administrador | Ninguno | 200 | Panel con gráficas y analíticas financieras. |
| `administrador/listarPagosReportes` | GET / POST | Admin / Revisor Pagos | Parámetros DataTables (`start`, `length`, `from`, `to`)| 200 JSON | Endpoint Server-Side para la tabla de finanzas. |
| `administrador/exportarPagos` | POST | Administrador | `{"roles": [], "estatus": []}` | 200 CSV | Exporta reporte contable a CSV con formato Excel. |
| `administrador/exportarAutoresParaMemorias` | GET / POST | Administrador | Ninguno | 200 CSV | Exporta autores, coautores y adscripciones a CSV. |
| `administrador/exportarMemoriasExtensos` | GET | Administrador | `?area_id=` (opcional) | 200 CSV | Matriz completa de dictámenes por versión de extenso. |
| `administrador/enviarCorreoMasivo` | POST | Administrador | `roles[]`, `asunto`, `cuerpo`, `adjunto` (opcional) | 200 | Envío masivo de correos vía SMTP con adjuntos. |
| `administrador/enviarCredencialesMasivas` | POST | Administrador | `{"rol_id"}` | 200 | Regenera contraseñas y las notifica masivamente por rol. |

---

### 6.7 Módulo de Reportes PDF y Archivos Seguros (`ReporteController` / `ArchivoController` / `PasswordResetController`)

| Ruta / Método | Verbo HTTP | Roles Permitidos | Parámetros / Payload | Código HTTP | Descripción |
| :--- | :---: | :---: | :--- | :---: | :--- |
| `reporte/generarEvaluacionPDF/{id}` | GET | Revisor autor de la evaluación | `id` (Evaluacion ID) | 200 PDF | Genera el documento oficial PDF Formato PU/07. |
| `archivo/ver/{tipo}/{archivo}` | GET | Autenticado | `tipo`, `archivo` | 200 Stream | Descarga o visualización inline segura de archivos. |
| `passwordReset/vistaSolicitud` | GET | Público | Ninguno | 200 | Formulario para ingresar correo y solicitar token. |
| `passwordReset/enviarEnlace` | POST | Público | `{"correo"}` | 200 | Genera token criptográfico y envía enlace por correo. |
| `passwordReset/vistaRestablecer/{token}` | GET | Público | `token` | 200 | Formulario para ingresar la nueva contraseña. |
| `passwordReset/restablecerContrasena` | POST | Público | `{"token", "nueva_contrasena"}` | 200 / 400 | Actualiza la contraseña en la base de datos y purga el token. |

---

## 7. SEGURIDAD, INTEGRIDAD Y PROTECCIÓN DE DATOS

El sistema incorpora múltiples barreras de seguridad para proteger la información contra vulnerabilidades comunes (OWASP Top 10):

```
+-----------------------------------------------------------------------------------+
|                            CAPAS DE SEGURIDAD DE CORTEX                           |
+-----------------------------------------------------------------------------------+
| 1. Protección Anti-CSRF: Tokens criptográficos bin2hex(random_bytes(32)) en POST |
| 2. Prevención de Inyección SQL: Consultas parametrizadas con PDO en todos los Modelos |
| 3. Hashing de Contraseñas: Algoritmo BCRYPT con salting automático                |
| 4. Sanitización y Streaming Seguro de Archivos (MIME Type verification + basename)|
| 5. Control de Acceso por Roles (RBAC Middleware en cada método de Controlador)   |
| 6. Control de Sesiones Seguras: Destrucción de cookies en logout y regeneración   |
+-----------------------------------------------------------------------------------+
```

### 7.1 Protección contra Falsificación de Peticiones en Sitios Cruzados (CSRF)
- En cada sesión activa se genera un token pseudoaleatorio criptográficamente seguro (`bin2hex(random_bytes(32))`) mediante `CSRFHelper::generateToken()`.
- En el Front Controller (`public/index.php`), **toda solicitud `POST`** es interceptada obligatoriamente para verificar el token recibido (ya sea en `$_POST['csrf_token']` o en el cuerpo JSON) mediante `hash_equals()`. Si el token es inválido o está ausente, se aborta la ejecución con código HTTP `403 Forbidden`.

### 7.2 Prevención de Inyección SQL
- Todas las operaciones de lectura y escritura a la base de datos se realizan exclusivamente a través de **sentencias preparadas (`PDO::prepare`)** con vinculación explícita de parámetros (`bindParam` / `execute([params])`).
- La emulación de consultas preparadas está explícitamente deshabilitada en la configuración (`PDO::ATTR_EMULATE_PREPARES => false`).

### 7.3 Hashing Seguro de Contraseñas
- El almacenamiento de credenciales nunca se hace en texto plano. Se utiliza la función nativa `password_hash($contrasena, PASSWORD_BCRYPT)` y la autenticación se verifica con `password_verify($contrasena, $hash)`.

### 7.4 Seguridad en la Carga y Acceso a Archivos
1. **Aislamiento del directorio**: La carpeta `uploads/` se encuentra fuera del alcance público directo y su acceso está intermediado por `ArchivoController::ver()`.
2. **Validación estricta de extensiones y tipos MIME**: Se utiliza `finfo_open(FILEINFO_MIME_TYPE)` para comprobar el contenido real del archivo en el servidor, evitando archivos ejecutables camuflados.
3. **Ofuscación y nombres únicos**: Los nombres de archivo se renombran al guardarse en disco con prefijos de entidad, identificadores numéricos y marcas de tiempo (`time()`) para evitar colisiones y sobrescritura maliciosa.
4. **Protección contra Path Traversal**: Uso estricto de `basename()` en todos los nombres de archivo manipulados.

---

## 8. GENERACIÓN DE REPORTES, CONCILIACIÓN Y EXPORTACIÓN

### 8.1 Generación de Dictámenes PDF (`ReporteController`)
- Utiliza la librería **FPDF 1.8.6**.
- Se implementó un conversor de caracteres mediante `iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text)` que reemplaza la función obsoleta `utf8_decode()` de versiones anteriores de PHP, garantizando compatibilidad total con **PHP 8.2 y PHP 8.3**.
- Renderiza el **Formato Oficial PU/07** con logotipo institucional, datos de identificación del extenso, tabla con las 6 preguntas evaluadas, observaciones generales, valoración global y espacio para la firma autógrafa digitalizada del revisor.

### 8.2 Exportación de Memorias y Finanzas en CSV
- Todos los scripts de exportación (`exportarPagos`, `exportarAutoresParaMemorias`, `exportarMemoriasExtensos`) agregan al inicio del archivo la secuencia Byte Order Mark (**BOM UTF-8**: `\xEF\xBB\xBF`). Esto garantiza que caracteres especiales del español (acentos, diéresis, `ñ`) se visualicen correctamente en **Microsoft Excel** sin errores de codificación.
- La exportación de memorias de extensos genera una **matriz dinámica de columnas** calculada según el número máximo de versiones e intentos que haya tenido cada artículo en la base de datos.

---

## 9. GUÍA DE INSTALACIÓN, CONFIGURACIÓN Y PUESTA EN MARCHA

### 9.1 Requisitos del Sistema
- **Servidor Web**: Apache 2.4+ (con `mod_rewrite` habilitado) o Microsoft IIS 10+ (con módulo *URL Rewrite*).
- **PHP**: Versión 8.0, 8.1, 8.2 o superior con las extensiones:
  - `pdo_mysql`
  - `mbstring`
  - `fileinfo`
  - `iconv`
  - `json`
  - `openssl`
- **Base de Datos**: MySQL 8.0+ o MariaDB 10.5+.
- **Gestor de Paquetes**: Composer 2.x.

---

### 9.2 Instalación Paso a Paso

#### Paso 1: Clonar el proyecto y posicionarse en la raíz
```bash
git clone <url-del-repositorio> cortex
cd cortex
```

#### Paso 2: Instalar las dependencias de Composer
```bash
composer install --no-dev --optimize-autoloader
```

#### Paso 3: Configuración del archivo de entorno `.env`
Cree un archivo `.env` en la raíz del proyecto (al mismo nivel que `composer.json`):

```ini
# Configuración de Base de Datos
DB_HOST=localhost
DB_USER=cortex_user
DB_PASS=CortexPass2025!
DB_NAME=fasbited_ccti25

# Configuración de Servidor de Correo SMTP (PHPMailer)
MAIL_HOST=smtp.tudominio.com
MAIL_USER=ccti2025@tudominio.com
MAIL_PASS=TuPasswordSeguroSMTP!
```

#### Paso 4: Importar el esquema y datos de Base de Datos
Importe los archivos SQL en su servidor MySQL:
```bash
mysql -u cortex_user -p fasbited_ccti25 < database/schema.sql
mysql -u cortex_user -p fasbited_ccti25 < database/extenso_version_final.sql
```

#### Paso 5: Configurar permisos en el directorio de almacenamiento
Asegúrese de que el servidor web (ej. `www-data` en Linux o `IUSR`/`IIS_IUSRS` en Windows IIS) tenga permisos de lectura y escritura en la carpeta `uploads/` y sus subdirectorios:
```bash
chmod -R 775 uploads/
```
Estructura de subdirectorios requerida en `uploads/`:
- `uploads/evaluaciones_firmadas/`
- `uploads/extensos/`
- `uploads/extensos_finales/`
- `uploads/pagos/`
- `uploads/revisores_perfil/`

---

### 9.3 Configuración de Servidores Web

#### A. Configuración en Apache (`public/.htaccess`)
El archivo `.htaccess` ubicado en `public/` canaliza todas las peticiones que no correspondan a archivos estáticos existentes hacia `index.php`:
```apache
RewriteEngine On
RewriteBase /backend/public/

<FilesMatch "\.(jpg|jpeg|png|gif|css|js|ico|woff|woff2|ttf|svg|pdf)$">
    Require all granted
</FilesMatch>

RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php?url=$1 [QSA,L]
```

#### B. Configuración en Microsoft IIS (`public/web.config`)
```xml
<?xml version="1.0" encoding="UTF-8"?>
<configuration>
    <system.webServer>
        <rewrite>
            <rules>
                <rule name="MVC_Rewrite" stopProcessing="true">
                    <match url="^(.*)$" ignoreCase="false" />
                    <conditions logicalGrouping="MatchAll">
                        <add input="{REQUEST_FILENAME}" matchType="IsFile" ignoreCase="false" negate="true" />
                        <add input="{REQUEST_FILENAME}" matchType="IsDirectory" ignoreCase="false" negate="true" />
                    </conditions>
                    <action type="Rewrite" url="index.php?url={R:1}" />
                </rule>
            </rules>
        </rewrite>
    </system.webServer>
</configuration>
```

#### C. Servidor de Desarrollo Local (PHP Built-in Server)
Para desarrollo y pruebas locales rápidas:
```bash
php -S localhost:8000 -t public
```
Acceder a la aplicación en el navegador web: `http://localhost:8000`

---

## 10. MATRIZ DE CONFIGURACIÓN Y CONSTANTES DEL SISTEMA

| Parámetro / Constante | Archivo de Origen | Valor por Defecto / Comportamiento | Propósito |
| :--- | :--- | :--- | :--- |
| `BACKEND_ROOT` | `public/index.php` | `dirname(__DIR__)` | Ruta absoluta base del proyecto en el sistema de archivos. |
| `BASE_URL` | `config/app.php` | `https://{HOST}/backend/public/` | URL base para assets, redirecciones y links en correos. |
| `PLAZO_EVALUACION_EXTENSO_DIAS` | `EvaluacionExtenso.php` | `7` días naturales | Plazo asignado a revisores de extensos para emitir su evaluación antes de marcarse como vencido. |
| `DB_CHARSET` | `config/database.php` | `utf8mb4` | Codificación de caracteres para soporte total de emojis y caracteres especiales. |
| `SMTP Port` | `MailHelper.php` | `465` (SMTPS) | Puerto seguro SSL/TLS para el despacho de correos transaccionales. |

---

## 11. CONCLUSIÓN Y RESUMEN TÉCNICO

El sistema **Cortex** proporciona una solución integral, escalable y robusta para la gestión científica de congresos académicos. Su diseño basado en **PHP 8 MVC**, bajo acoplamiento, consultas preparadas, esquema relacional estructurado y mecanismos automatizados de consenso de arbitraje asegura la integridad operativa del evento, minimizando la intervención manual y garantizando la trazabilidad histórica de cada propuesta sometida.
