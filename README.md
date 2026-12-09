# MeruStart

Base de desarrollo modular en PHP nativo para aplicaciones web y sistemas de gestion administrativa, integrada con el panel **PiruAdmin** sobre Bootstrap 5 y soporte nativo para tema claro y oscuro.

## Caracteristicas Principales

- Arquitectura modular en PHP 8.5+ sin dependencias pesadas ni frameworks complejos.
- Acceso directo por archivo `.php` en el sitio publico (`index.php`, `nosotros.php`, `contacto.php`, `404.php`).
- Panel de administracion (`xontrol/`) con autenticacion, control de acceso por roles, bloqueo por fuerza bruta, gestion de usuarios, configuracion de marca/SMTP y perfil de cuenta.
- Conexion a base de datos MySQL/MariaDB mediante PDO (`includes/DataBase.php`).
- Motor ligero de vistas parciales y captura de estilos/scripts (`includes/template_engine.php`).
- Sanitizacion de entradas contra XSS (`includes/clean.php`).
- Librerias integradas para carga de imagenes con conversion a WebP (`UploadImage`), carga de archivos (`UploadFile`), generacion de favicons (`FaviconGenerator`), notificaciones flash (`Notifier`), cifrado (`Cipher`), codigos QR (`QRCode`), codigos de barras (`BarcCode`), correo (`PHPMailer`) y cola de tareas (`Jobs`).
- Herramienta CLI para migraciones de base de datos (`cli/migration.php`) y ejecutor de tareas programadas (`cron/index.php`).

## Requisitos

- PHP 8.5 o superior (con extensiones `pdo_mysql`, `gd` o `imagick`, `mbstring`).
- MySQL o MariaDB (motor InnoDB, cotejamiento `utf8mb4`).
- Servidor web Apache con soporte `.htaccess` (por ejemplo PiruWamp, XAMPP o Laragon).

## Instalacion

1. Clonar el repositorio en el directorio del servidor web:
   ```powershell
   git clone https://github.com/pirulug/meru-start.git
   cd meru-start
   ```
2. Crear el archivo de configuracion local a partir de la plantilla:
   ```powershell
   copy config.example.php config.php
   ```
3. Editar `config.php` con la URL del entorno y las credenciales de MySQL/MariaDB:
   ```php
   const APP_NAME = "MeruStart";
   const APP_URL  = "http://meru-start.test";
   const APP_ENV  = "development";

   const DB_HOST    = "127.0.0.1";
   const DB_PORT    = "3306";
   const DB_CHARSET = "utf8mb4";
   const DB_NAME    = "meru-start";
   const DB_USER    = "root";
   const DB_PASS    = "";

   const APP_TIMEZONE = "America/Lima";
   ```
4. Ejecutar las migraciones desde la terminal para crear la base de datos y las tablas iniciales:
   ```powershell
   php cli/migration.php
   ```
   Para reiniciar todas las tablas desde cero:
   ```powershell
   php cli/migration.php --fresh
   ```

## Estructura del Proyecto

- `config.example.php`: Plantilla de configuracion global y credenciales de base de datos.
- `index.php`, `nosotros.php`, `contacto.php`, `404.php`: Paginas publicas del frontend con acceso directo por archivo `.php`.
- `front/`: Parciales (`_partials/`) y recursos estaticos (`_static/`) del sitio publico.
- `xontrol/`: Panel administrativo PiruAdmin (`dashboard.php`, `login.php`, `logout.php`, `users/`, `settings/`, `account/`, `components/`, `_partials/`, `_components/`, `_static/`).
- `includes/`: Nucleo del sistema (`core.php`, `DataBase.php`, `template_engine.php`, `access.php`, `Sidebar.php`, `clean.php`, `functions.php`).
- `libs/`: Librerias auxiliares (`jobs/`, `uploader/`, `notifier/`, `security/`, `qrcode/`, `barcode/`, `fpdf/`, `php-mailer/`).
- `database/`: Scripts SQL ordenados (`01_base.sql`, `02_roles.sql`, `03_users.sql`).
- `cli/`: Scripts de linea de comandos (`migration.php`).
- `cron/`: Ejecutor de trabajos en segundo plano y tareas programadas (`index.php`, `jobs/`).
- `storage/`: Almacenamiento de archivos subidos, avatares, logotipos y favicons.
- `VERSION` y `CHANGELOG.md`: Control de versiones en formato `AAAA-MM-NN` e historial de cambios.

## Uso del Panel y Worker de Tareas

- Sitio publico: `APP_URL/index.php`
- Panel administrativo: `APP_URL/xontrol/login.php`
- Worker continuo de tareas en desarrollo local:
  ```powershell
  php cron/index.php --watch
  ```
- Ejecucion puntual desde crontab:
  ```bash
  * * * * * php /ruta/al/proyecto/cron/index.php
  ```

## Uso de Graphify (Grafo de Conocimiento)

El proyecto incluye el skill de **Graphify** en `.agents/skills/graphify/` para analizar la arquitectura, dependencias y relaciones entre archivos mediante un grafo de conocimiento local en `graphify-out/` (ignorado en Git y bloqueado en `.htaccess`).

### 1. Instalacion (Python 3.10+)

```powershell
pip install graphifyy
```

Opcional para indexar tambien archivos `.sql`:

```powershell
pip install "graphifyy[sql]"
```

### 2. Generar o actualizar el grafo

Desde la raiz del proyecto:

```powershell
graphify update .
```

Si `graphify` no esta en el `PATH` de Windows, ejecutalo con la ruta de scripts de Python (por ejemplo `C:\Users\<usuario>\AppData\Roaming\Python\Python315\Scripts\graphify.exe update .`).

Esto genera en `graphify-out/`:
- `graph.json`: grafo estructural del codigo.
- `graph.html`: mapa visual interactivo (puedes abrirlo en el navegador).
- `GRAPH_REPORT.md`: resumen de comunidades y nodos principales.

### 3. Consultas utiles desde terminal o chat

- Desde el chat con agente (skill `/graphify`):
  - `/graphify query "como funciona la autenticacion"`
  - `/graphify path "login.php" "DataBase"`
  - `/graphify explain "UploadImage"`
  - `/graphify --update`
- Desde terminal:
  ```powershell
  graphify query "como funciona la autenticacion"
  graphify explain "UploadImage"
  graphify hook install
  ```

## Documentacion Adicional

- `CHANGELOG.md`: Registro cronologico de cambios y versiones.
- `AGENTS.md`: Convenciones de codigo, arquitectura y estandares de desarrollo del repositorio.
