# Guía Operativa para Agentes de IA (AGENTS.md)

Este documento define la arquitectura, normas operativas, estándares de desarrollo y restricciones técnicas obligatorias para cualquier agente de inteligencia artificial que interactúe o modifique el repositorio MeruStart.

## 1. Identidad y Propósito del Proyecto

MeruStart es una base de desarrollo para aplicaciones web y sistemas de gestión administrativa basada en PHP 8.5+ nativo y modular, acompañada de la interfaz de administración PiruAdmin construida sobre Bootstrap 5 (con soporte nativo para temas claro y oscuro sin recarga).

### Ficha Técnica
- Lenguaje: PHP 8.5+ (estilo dinámico y limpio).
- Base de Datos: MySQL / MariaDB (motor InnoDB, cotejamiento utf8mb4).
- Estilo y Maquetación: Bootstrap 5 personalizado, Bootstrap Icons (BI).
- Servidor Local: PiruWamp en Windows (`http://meru-start.test`).
- Control de Versiones: Git con flujo de commits semánticos.

## 2. Estructura de Directorios

El proyecto organiza su arquitectura de manera desacoplada en los siguientes directorios clave:

- `config.php`: Constantes globales del sistema (nombre de app, URLs, credenciales de base de datos y zona horaria).
- `index.php`, `nosotros.php`, `contacto.php`, `404.php`: Páginas públicas del frontend con acceso directo por archivo `.php`.
- `includes/`: Núcleo operativo del sistema.
  - `core.php`: Inicializador del framework, constantes de rutas (`PATH_*`), manejo de sesiones y arranque de `$connect`.
  - `DataBase.php`: Clase de conexión PDO con soporte para Fluent API y patrón Singleton.
  - `template_engine.php`: Motor de vistas parciales (`render_partial`) y captura de scripts/estilos (`script_start`, `style_start`).
  - `access.php`: Helpers de autenticación y control de acceso basado en roles (`current_user`, `is_role`, `is_superadmin`, `is_admin`, `is_user`, `check_role_access`).
  - `clean.php`: Funciones de sanitización de entradas contra vulnerabilidades XSS.
  - `Sidebar.php`: Helper para determinar el estado activo y desplegado de los enlaces en la barra lateral.
  - `functions.php`: Funciones de persistencia de opciones en base de datos (`get_option`, `update_option`) y utilidades.
- `xontrol/`: Panel de administración PiruAdmin.
  - `dashboard.php`: Vista de inicio del panel administrativo.
  - `login.php` y `logout.php`: Flujo de autenticación con bloqueo por fuerza bruta y token persistente.
  - `users/`: Módulo CRUD de usuarios con asignación de roles y suplantación autorizada (`login-as.php`). Los administradores estándar solo pueden visualizar y gestionar usuarios con rol `Usuario` (no pueden ver los datos del Superadministrador ni de otros administradores); únicamente el Superadministrador (`user_id = 1`) puede ver, crear, editar o eliminar usuarios con rol `Administrador`.
  - `settings/`: Módulo de configuración de identidad de marca, formatos de fecha y SMTP (acceso exclusivo para el Superadministrador: usuario único con `user_id = 1` y rol `Administrador`).
  - `account/`: Gestión de perfil personal y cambio de contraseña.
  - `components/`: Demostraciones interactivas de las librerías del sistema.
  - `_partials/`: Elementos estructurales del panel (`head.php`, `navbar.php`, `sidebar.php`, `footer.php`).
  - `_components/`: Componentes reutilizables como `breadcrumb.php` y `pagination.php`.
  - `_static/`: Assets compilados, fuentes tipográficas y plugins de interfaz.
- `front/`: Recursos del sitio público.
  - `_partials/`: Encabezados y pies de página públicos.
  - `_static/`: Hojas de estilo y scripts del frontend.
- `database/`: Scripts SQL estructurados por orden de ejecución (`01_base.sql`, `02_roles.sql`, `03_users.sql`).
- `cli/`: Utilidades para terminal (`migration.php` con soporte para `--fresh`).
- `cron/`: Manejador de tareas programadas y worker continuo de cola de trabajos (`cron/index.php --watch`).
- `libs/`: Librerías auxiliares internas organizadas por carpeta (`jobs/Jobs.php`, `uploader/`, `notifier/`, `security/`, `qrcode/`, `barcode/`, `php-mailer/`).
- `storage/`: Directorio de almacenamiento de uploads, avatares, logos y favicons generados.
- `.agents/`: Reglas de estilo y workflows automatizados del entorno de desarrollo.

## 3. Reglas Generales de Código y Formato

- Indentación: Siempre 2 espacios de tabulación en todos los lenguajes (PHP, HTML, CSS, JS, SQL, MD).
- Idioma: Respuestas, documentación, comentarios y commits redactados en español.
- Comillas: Usar comillas dobles (`"`) por defecto para cadenas de texto. Usar comillas simples (`'`) únicamente cuando la sintaxis o el contexto lo requieran (por ejemplo, literales en SQL).
- Sin Emojis: Queda prohibido el uso de emojis en código, comentarios, archivos Markdown o interfaces de usuario.
- Separadores Markdown: Queda prohibido el uso de separadores horizontales (`---`) en archivos Markdown.

## 4. Reglas Obligatorias de PHP

- Apertura: Todo archivo PHP debe iniciar con `<?php`.
- Tipado Dinámico: No declarar type hints en parámetros ni retornos de funciones o métodos.
- Prohibición de Type Casting: Queda terminantemente prohibido el uso de casteo explícito como `(int)`, `(integer)`, `(string)`, `(bool)`, `(boolean)`, `(float)`, `(double)`, `(array)` y `(object)`. La lectura y asignación de datos debe ser dinámica.
- Nomenclatura:
  - Variables y funciones: estrictamente en `snake_case`.
  - Clases: estrictamente en `PascalCase`.
  - Constantes: estrictamente en `UPPER_SNAKE_CASE`.
- Estructura de Llaves: La llave de apertura `{` debe ubicarse en la misma línea de la declaración.
- Legibilidad: Evitar código minificado o sentencias `if` de una sola línea sin bloques legibles.
- Seguridad y Escapado: No utilizar `htmlspecialchars()`. La sanitización se realiza en la recepción de datos mediante las funciones de `includes/clean.php`.
- Redirecciones: Toda redirección se debe efectuar mediante `header("Location: ...")` seguido obligatoriamente de `exit();`. No emplear funciones envolventes.

### Estándar de Comentarios
- Funciones: Toda función debe estar precedida por un bloque DocBlock `/** ... */` indicando descripción, `@param` y `@return`.
- Segmentación Semántica: Los bloques lógicos principales deben separarse mediante encabezados con el siguiente formato exacto:
```php
// -----------------------------------------------------------------------------
// SECCIÓN: NOMBRE DESCRIPTIVO
// -----------------------------------------------------------------------------
```

## 5. Consultas a Base de Datos (PDO)

Toda interacción con la base de datos mediante PDO debe cumplir estrictamente las siguientes pautas:

- Variable de Consulta: La cadena SQL debe almacenarse en una variable llamada `$query`.
- Conexión Global: La conexión activa se inicializa en `includes/core.php` y reside en la variable `$connect`. Está prohibido volver a declarar `$connect = DataBase::connect();` en controladores o vistas que ya incluyan `core.php`.
- Prohibición de Global: No utilizar `global $connect;`. Si una función aislada requiere acceso a la base de datos, debe solicitar la conexión mediante `DataBase::connect()`.
- Sentencias Preparadas: Se debe asignar a `$stmt` con `$connect->prepare($query)`.
- Vinculación de Parámetros: Utilizar `$stmt->bindParam(":param", $variable)` o `$stmt->bindValue(":param", $valor)`.
- Recuperación de Registros: Realizar la extracción siempre como objeto usando `PDO::FETCH_OBJ`:
  - Fila única: `$stmt->fetch(PDO::FETCH_OBJ)`.
  - Múltiples filas: `$stmt->fetchAll(PDO::FETCH_OBJ)`.

Ejemplo estándar:
```php
$query = "SELECT * FROM users WHERE user_id = :id AND user_deleted IS NULL LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $id);
$stmt->execute();
$user  = $stmt->fetch(PDO::FETCH_OBJ);
```

## 6. Sanitización Obligatoria de Entradas

Toda variable proveniente del exterior (`$_POST`, `$_GET`, `$_COOKIE`) debe procesarse con el módulo `includes/clean.php` antes de cualquier validación o inserción:

- Texto plano e identificadores: `clean_input($_POST["campo"])`.
- Correos electrónicos: `clean_email($_POST["email"])`.
- Textareas sin HTML: `clean_textarea($_POST["descripcion"])`.
- Editores enriquecidos / HTML: `clean_html($_POST["contenido"])`.
- Arreglos: `clean_array($_POST["datos"])`.

## 7. Estándares de Diseño y UI (PiruAdmin)

- Compatibilidad Claro / Oscuro: Los elementos deben respetar las variables de tema de Bootstrap 5. Queda prohibido el uso de clases estáticas de fondo y texto como `.bg-white`, `.bg-light`, `.bg-dark`, `.text-white` o `.text-dark`. Emplear `.bg-body`, `.text-body`, `.text-body-secondary`, `.bg-primary-subtle`, etc.
- Prohibición de Sombras: Queda prohibido el uso de `box-shadow` y de clases como `.shadow`, `.shadow-sm` o `.shadow-lg`. La delimitación de contenedores debe lograrse mediante bordes nativos o contraste de fondos.
- Cards Limpias: Las tarjetas `.card` ya cuentan con radio y borde predeterminados. No aplicar `.shadow`, `.border` ni `.rounded` sobre el contenedor `.card`.
- Iconos: Es obligatorio el uso exclusivo de Bootstrap Icons (`bi bi-*`). No utilizar FontAwesome ni etiquetas SVG incrustadas.
- Botones de Acción: Todo botón de acción debe incluir clase `text-uppercase fw-bold text-nowrap` y un icono a la izquierda con margen (`me-1` o `me-2`). En tablas de datos, el tamaño debe ser obligatoriamente `btn-sm`.
- Espaciado Vertical: Toda separación entre bloques, cards o filas debe utilizar estrictamente `mb-3` o `g-3`. Queda prohibido el uso de `mb-4`, `mb-5` o separaciones superiores.
- Inputs de Contraseña: Utilizar el atributo booleano `data-pr-toggle-password` directamente sobre el input sin envoltorios `input-group`:
```html
<input type="password" class="form-control" id="user_password" name="user_password" data-pr-toggle-password>
```
- Prohibición de Iconos Prepend: Queda prohibido el uso de `.input-group` con iconos decorativos al inicio del campo. Los inputs deben ser directos con su respectivo `<label class="form-label">`.

### Estructura de Formularios y Botonera de Acción
- Organización en dos columnas: `col-lg-8` para datos principales y `col-lg-4` para recursos multimedia, estados y roles.
- Ubicación de la Botonera Guardar / Cancelar: Debe situarse SIEMPRE fuera de las tarjetas `.card` y estrictamente FUERA del bloque `.row` (nunca dentro de una columna `col-*`), justo antes del cierre de `</form>`:
```html
<form method="POST" autocomplete="off">
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">...</div>
      <div class="card">...</div>
    </div>
    <div class="col-lg-4">
      <div class="card">...</div>
    </div>
  </div>

  <div class="bg-body p-3 rounded d-flex align-items-center justify-content-end gap-2 sticky-bottom mt-3">
    <a href="<?= XONTROL_URL ?>/modulo/index.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
      <i class="bi bi-x-lg me-2"></i>
      <span>Cancelar</span>
    </a>
    <button type="submit" class="btn btn-primary px-5 text-uppercase small fw-bold">
      <i class="bi bi-floppy me-2"></i>
      <span>Guardar Cambios</span>
    </button>
  </div>
</form>
```

### Estructura de Vistas de Listado CRUD
Todo listado debe organizarse en 3 bloques independientes (`bg-body p-3 rounded mb-3`):
1. Bloque Superior: Botón de acción principal alineado a la derecha, separador `<hr class="my-2">`, y formulario con filtros `form-select w-auto` más barra de búsqueda `input-group`.
2. Bloque Central: Contenedor responsivo `table-responsive` con `table table-hover align-middle table-sm m-0`. Encabezados con `th` en mayúsculas sin colores en `thead`. Celda de acciones con `<td class="text-end pe-3 text-nowrap"><div class="d-flex justify-content-end gap-1">`.
3. Bloque Inferior: Paginación independiente con clase `sticky-bottom`, leyenda de registros y enlaces de primera, anterior, números con elipsis, siguiente y última página.

## 8. Gestión de Imágenes y Archivos

- Frontend: Utilizar el plugin `DropImg` mediante atributos data (`data-dropimg`, `data-width`, `data-height`, `data-aspect`, `data-default`). No envolver en contenedores `d-flex` ni agregar textos explicativos manuales.
- Backend: Procesar las imágenes obligatoriamente con la clase `UploadImage` (`libs/uploader/UploadImage.php`). No utilizar `move_uploaded_file` directamente. Convertir los recursos a formato WebP.

## 9. Convenciones de Base de Datos y Archivos SQL

- Tablas: Nombradas en plural y en `snake_case` (`users`, `roles`, `options`, `jobs`).
- Columnas: Todas las columnas deben estar prefijadas con el nombre en singular de la tabla (`user_id`, `user_login`, `role_name`, `option_key`).
- Claves Foráneas: Integridad referencial explícita con `ON DELETE CASCADE ON UPDATE CASCADE`.
- Auditoría: Columnas estándar `<tabla>_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP` y `<tabla>_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
- Sintaxis: Palabras clave SQL y tipos de datos en MAYÚSCULAS. Motor `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;`.

## 10. Control de Versiones (Flujo de Commits)

Seguir el workflow de commits semánticos:
- Formato: `<tipo>(<alcance>): <resumen en imperativo>`
- Tipos estándar: `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`.
- Longitud máxima del resumen: 72 caracteres, iniciando con mayúscula y sin punto final.
- Agrupar los cambios de forma lógica y atómica en lugar de un único commit masivo.
