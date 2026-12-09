# Memoria del Proyecto MeruStart (MEMORY.md)

Este archivo actúa como memoria técnica persistente para registrar el estado, las entidades, la arquitectura y las decisiones de diseño adoptadas en el proyecto MeruStart.

## 1. Ficha Técnica y Configuración del Entorno

- Nombre de la Aplicación: MeruStart
- Versionado: Formato `AAAA-MM-NN` centralizado en `VERSION` y `CHANGELOG.md`
- Lenguaje: PHP 8.5+ (estilo dinámico y limpio)
- Dominio Local de Desarrollo: `http://meru-start.test` (PiruWamp / VirtualHost)
- Ruta Física del Proyecto: `C:\PiruWamp\www\meru-start`
- Motor de Base de Datos: MySQL 8.x / MariaDB
- Nombre de Base de Datos: `meru-start`
- Usuario de Base de Datos: `root` (sin contraseña en entorno local)
- Puerto: 3306
- Conjunto de Caracteres: `utf8mb4`
- Zona Horaria Configurada: `America/Lima`

## 2. Mapa Arquitectónico del Repositorio

### Constantes Globales del Sistema (`includes/core.php`)
- `APP_NAME`: Nombre de la aplicación (valor por defecto: "MeruStart").
- `APP_URL`: URL base del proyecto (`http://meru-start.test`).
- `XONTROL_URL`: URL del panel de control administrativo (`http://meru-start.test/xontrol`).
- `PATH_ROOT`: Ruta absoluta a la raíz del repositorio (`C:\PiruWamp\www\meru-start`).
- `PATH_INCLUDES`: Ruta a la carpeta de componentes del núcleo (`includes/`).
- `PATH_FRONT`: Ruta al módulo del sitio web público (`front/`).
- `PATH_XONTROL`: Ruta al módulo del panel de administración (`xontrol/`).
- `PATH_STORAGE`: Ruta al directorio de archivos persistentes y subidas (`storage/`).

### Directorios y Responsabilidades
- `config.php`: Definición de credenciales de base de datos, entorno (`development` / `production`) y zona horaria.
- `index.php`, `nosotros.php`, `contacto.php`, `404.php`: Páginas públicas del frontend con acceso directo por archivo `.php` en raíz.
- `includes/`: Componentes esenciales del framework:
  - `core.php`: Arranque de sesión, reporte de errores condicional, carga de constantes y de la conexión `$connect`.
  - `DataBase.php`: Proveedor de conexión PDO con configuración fluida y patrón Singleton (`DataBase::connect()`).
  - `template_engine.php`: Gestor de plantillas parciales (`render_partial`) y acumulador en buffers para cabeceras y pie de página (`style_start`, `style_end`, `script_start`, `script_end`, `render_styles`, `render_scripts`).
  - `access.php`: Funciones de sesión y privilegios: `current_user()`, `current_user_role()`, `is_role()`, `is_superadmin()`, `is_admin()`, `is_user()`, `check_role_access()`.
  - `clean.php`: Módulo de sanitización contra ataques XSS para campos de texto, emails, textareas y colecciones.
  - `Sidebar.php`: Evalúa la URL o el script en ejecución para marcar enlaces activos y desplegar menús laterales.
  - `functions.php`: Gestor de opciones en base de datos (`get_option`, `get_all_options`, `update_option`), generador de combinaciones de nombres de usuario (`get_display_name_options`) y rate limiting de inicio de sesión.
- `xontrol/`: Panel administrativo PiruAdmin.
  - `dashboard.php`: Página de inicio del panel de control con métricas, gráficos estadísticos y accesos rápidos.
  - `login.php`: Controlador y vista de autenticación con protección de fuerza bruta (máximo 5 intentos y 15 minutos de bloqueo por IP), opción de recordar sesión mediante cookie con token y alternancia visual de contraseña.
  - `logout.php`: Cierre seguro de sesión y revocación del token de cookie.
  - `users/`: Módulo de gestión de usuarios con listado paginado, búsqueda compuesta, filtros por rol y estado, creación, edición, borrado lógico y funcionalidad de suplantación (`login-as.php` y `revert-login.php`). Los administradores estándar únicamente pueden visualizar y gestionar cuentas con rol `Usuario` (tienen restringida la visualización del Superadministrador y demás administradores); únicamente el Superadministrador (`user_id = 1`) puede visualizar, crear, editar o eliminar usuarios con rol `Administrador`.
  - `settings/`: Configuración global del sitio (identidad visual con DropImg, formatos de fecha/hora y servidor SMTP; de acceso exclusivo para el Superadministrador con `user_id = 1`).
  - `account/`: Apartado personal de usuario para edición de datos de perfil (`profile.php`) y cambio de clave (`password.php`).
  - `components/`: Catálogo interactivo de demostración de librerías del sistema (WYSIWYG, Notifier, UploadImage, Barcode, QRCode, Cifrado, AntiXSS).
  - `_partials/`: Elementos comunes de la interfaz administrativa (`head.php`, `navbar.php`, `sidebar.php`, `footer.php`).
  - `_components/`: Subcomponentes de UI (`breadcrumb.php`, `pagination.php`).
- `front/`: Sitio web frontal.
  - `_partials/`: Cabecera y pie de página públicos (`head.php`, `header.php`, `footer.php`, `scripts.php`).
  - `_static/`: Hojas de estilo y scripts del frontend.
- `database/`: Scripts de estructura y datos iniciales en formato SQL estándar:
  - `01_base.sql`: Tablas `options` y `jobs`, más registros de configuración iniciales.
  - `02_roles.sql`: Tabla `roles` con perfiles "Administrador" y "Usuario".
  - `03_users.sql`: Tablas `users` y `usermeta` con usuarios predeterminados (admin y user) y sus contraseñas encriptadas con `password_hash()`.
- `cli/`:
  - `migration.php`: Script de consola para inicializar la base de datos y ejecutar las migraciones SQL en orden secuencial. Soporta el flag `--fresh` para reconstrucción completa.
- `cron/`:
  - `index.php`: Ejecutor de tareas cron y worker continuo (`--watch`, `--sleep=N`, `--job=nombre`, o por petición HTTP con validación de token).
  - `README.md`: Documentación de integración con crontab de hosting Linux y cPanel.
- `libs/`:
  - `jobs/Jobs.php`: Gestor de tareas en segundo plano (encolar, ejecutar en lote, procesar cola).
  - `notifier/Notifier.php`: Notificaciones flash mediante sesiones PHP integradas con SweetAlert2.
  - `uploader/UploadImage.php`: Procesamiento de imágenes (redimensión, conversión automática a WebP, variantes de tamaño).
  - `uploader/UploadFile.php`: Subida segura de archivos genéricos.
  - `uploader/FaviconGenerator.php`: Generador automático de paquetes de iconos (`favicon-32x32.png`, `android-chrome-192x192.png`, `site.webmanifest`).
  - `security/AntiXSS.php`: Motor de limpieza de código malicioso en entradas.
  - `security/Cipher.php`: Cifrado y descifrado bidireccional mediante AES-256-CBC.
  - `barcode/BarcCode.php`: Generación de códigos de barra (Code128, EAN13, etc.).
  - `qrcode/QRCode.php`: Generador de códigos QR con nivel de corrección de errores configurable.
  - `php-mailer/`: Librería para despacho de correos transaccionales por protocolo SMTP.
- `storage/`: Directorio de archivos cargados por los usuarios (fotos de perfil, logos del sitio, documentos adjuntos).

## 3. Modelo de Datos y Esquema de Tablas

### Tabla `options`
Almacena pares clave-valor de configuración global:
- `option_id`: Identificador numérico primario (INT AUTO_INCREMENT).
- `option_key`: Clave única de la opción (VARCHAR(100) UNIQUE).
- `option_value`: Valor textual de la opción (TEXT NULL).
- Claves principales predeterminadas:
  - `site_name`: "MeruStart"
  - `site_description`: Descripción general del sitio.
  - `site_keywords`: Palabras clave para motores de búsqueda.
  - `site_timezone`: "America/Lima"
  - `date_format`: Formato de fecha para la interfaz.
  - `time_format`: Formato de hora para la interfaz.
  - `datetime_format`: Formato combinado de fecha y hora.
  - `favicon`: JSON con las rutas de las diferentes resoluciones del favicon.
  - `white_logo`: Nombre del archivo de logotipo para tema claro.
  - `dark_logo`: Nombre del archivo de logotipo para tema oscuro.
  - `og_image`: Imagen de OpenGraph para redes sociales.
  - `smtp_host`, `smtp_email`, `smtp_password`, `smtp_port`, `smtp_encryption`: Parámetros de conexión de correo.
  - `currency_symbol`: Símbolo monetario ("S/").
  - `version`: Versión del sistema ("1.0").

### Tabla `roles`
Define los niveles de autorización de la plataforma:
- `role_id`: Clave primaria (INT AUTO_INCREMENT).
- `role_name`: Nombre del rol (VARCHAR(100)).
- `role_description`: Descripción de las funciones del rol (VARCHAR(200)).
- Jerarquía y perfiles predeterminados:
  - `role_id = 1`: "Administrador" (Rol administrativo general. El usuario con `user_id = 1` dentro de este rol es el **Superadministrador único**, con acceso exclusivo a la configuración del sistema en `xontrol/settings/`).
  - `role_id = 2`: "Usuario" (Usuario estándar del sistema con acceso operativo sin privilegios de configuración global).

### Tabla `users`
Contiene las cuentas de acceso al sistema:
- `user_id`: Clave primaria (INT AUTO_INCREMENT). El registro con `user_id = 1` y rol Administrador es el **Superadministrador único** del sistema (protegido contra eliminación y desactivación).
- `user_login`: Nombre de usuario único para acceso (VARCHAR(255) UNIQUE).
- `user_password`: Hash de la contraseña generado con `password_hash()` y algoritmo BCRYPT.
- `user_nickname`: Alias secundario del usuario (VARCHAR(100)).
- `user_display_name`: Nombre visible en la interfaz (VARCHAR(150)).
- `user_email`: Correo electrónico único del usuario (VARCHAR(255) UNIQUE).
- `role_id`: Clave foránea que referencia a `roles(role_id)` con eliminación y actualización en cascada.
- `user_status`: Estado de la cuenta (TINYINT, 1 para activo, 0 para suspendido).
- `user_image`: Nombre del archivo de avatar en `storage/uploads/user/` (predeterminado: "default.webp").
- `user_created`: Fecha y hora de creación del registro.
- `user_updated`: Fecha y hora de la última modificación.
- `user_deleted`: Marca temporal para borrado lógico (DATETIME NULL). Si contiene fecha, el registro se considera eliminado.
- `user_last_login`: Fecha y hora del último acceso al sistema.

### Tabla `usermeta`
Almacén de atributos complementarios de usuarios y estado de seguridad:
- `usermeta_id`: Clave primaria (INT AUTO_INCREMENT).
- `user_id`: Clave foránea que referencia a `users(user_id)` (puede ser NULL para metadatos globales o por IP).
- `usermeta_key`: Nombre de la clave de metadato (VARCHAR(150)).
- `usermeta_value`: Contenido serializado o textual del metadato (TEXT NULL).
- Restricción única: `uniq_user_meta` en `(user_id, usermeta_key)`.
- Metadatos habituales:
  - `first_name`: Nombres del usuario.
  - `last_name`: Primer apellido.
  - `second_last_name`: Segundo apellido.
  - `remember_token`: Token criptográfico para la autenticación persistente por cookie.
  - `login_access`: Registro de historial de accesos.
  - `login_attempt_<hash>`: Almacena en `user_id = NULL` el conteo de fallos y marcas temporales de rate limiting por dirección IP.

### Tabla `jobs`
Gestiona la cola de tareas asíncronas:
- `job_id`: Clave primaria (INT AUTO_INCREMENT).
- `job_queue`: Nombre de la cola de procesamiento (VARCHAR(50), por defecto 'default').
- `job_name`: Identificador de la función o tarea a ejecutar (VARCHAR(150)).
- `job_payload`: Carga útil serializada en formato JSON (TEXT NULL).
- `job_attempts`: Conteo de reintentos ejecutados (TINYINT, por defecto 0).
- `job_status`: Estado del trabajo: 'pending', 'running', 'completed', 'failed'.
- `job_error`: Mensaje o traza del último error ocurrido durante la ejecución.
- `job_reserved_at`: Momento en que un worker toma el trabajo.
- `job_available_at`: Fecha y hora a partir de la cual el trabajo puede procesarse.
- `job_created` y `job_updated`: Marcas temporales de auditoría.

## 4. Convenciones Arquitectónicas y Reglas Establecidas

### Manejo de Base de Datos y Consultas
- Variable fija de sentencia: `$query`.
- Conexión global `$connect` inicializada únicamente en `includes/core.php`. Prohibido redeclarar la variable en controladores o vistas.
- En funciones que no heredan el ámbito, se obtiene la conexión mediante la llamada estática `DataBase::connect()`.
- Prohibición de `global $connect;`.
- Todas las consultas preparadas se parametrizan con `bindParam()` o `bindValue()`.
- Resultados recuperados siempre en formato de objeto con `PDO::FETCH_OBJ`.

### Filosofía PHP
- Dinamismo estricto: no se admiten declaraciones de tipos (type hints) en parámetros ni en el retorno de funciones.
- Prohibición de type casting explícito (`(int)`, `(string)`, `(bool)`, etc.).
- Comentarios semánticos organizados por bloques explicativos de intención.
- Redirecciones con `header("Location: ...")` y corte inmediato con `exit();`.

### Interfaz de Usuario y PiruAdmin
- Soporte simultáneo para temas claro y oscuro utilizando variables nativas de Bootstrap 5 (`bg-body`, `text-body`, etc.). Prohibido el uso de clases estáticas `.bg-white` o `.bg-dark`.
- Eliminación total de sombras (`.shadow*` y `box-shadow`).
- Iconografía homogénea basada exclusivamente en Bootstrap Icons (`bi bi-*`).
- Botones de acción siempre con mayúsculas y negrita (`text-uppercase fw-bold text-nowrap`) acompañados de su icono respectivo.
- Botoneras de acción (Guardar / Cancelar) ubicadas con clase `sticky-bottom` siempre fuera de los elementos `.card` y fuera de la rejilla `.row`.
- Campos de contraseña con el atributo `data-pr-toggle-password` directo, sin envoltorios decorativos.
- Prohibición de prefijos decorativos con iconos en campos de texto normales (sin `.input-group-text` prepend).
- Separación vertical unificada con `mb-3` y `g-3` en toda la interfaz.
