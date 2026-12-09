<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL CLI
// -----------------------------------------------------------------------------
if (php_sapi_name() !== "cli") {
  echo "Este script solo puede ejecutarse desde la linea de comandos (CLI).\n";
  exit(1);
}

require_once dirname(__DIR__) . "/config.php";

// -----------------------------------------------------------------------------
// SECCIÓN: PARSEO DE ARGUMENTOS Y UTILIDADES DE CONSOLA
// -----------------------------------------------------------------------------
$arguments    = $_SERVER["argv"] ?? [];
$is_fresh     = in_array("--fresh", $arguments, true);
$is_status    = in_array("--status", $arguments, true);
$is_dry_run   = in_array("--dry-run", $arguments, true);
$is_force     = in_array("--force", $arguments, true) || in_array("-f", $arguments, true);
$no_color     = in_array("--no-color", $arguments, true);
$show_help    = in_array("--help", $arguments, true) || in_array("-h", $arguments, true);
$target_file  = null;

foreach ($arguments as $arg) {
  if (str_starts_with($arg, "--file=")) {
    $target_file = basename(trim(substr($arg, 7)));
  }
}

/**
 * Aplica formato de color ANSI al texto de consola si el entorno lo soporta.
 *
 * @param string $text Texto a mostrar.
 * @param string $color Nombre del color (green, red, yellow, cyan, bold, muted).
 * @param bool $disabled Desactiva códigos ANSI cuando es true.
 * @return string Texto formateado para terminal.
 */
function cli_color($text, $color = "default", $disabled = false) {
  if ($disabled) {
    return $text;
  }

  $codes = [
    "green"  => "\033[32m",
    "red"    => "\033[31m",
    "yellow" => "\033[33m",
    "cyan"   => "\033[36m",
    "bold"   => "\033[1m",
    "muted"  => "\033[90m",
  ];

  if (!isset($codes[$color])) {
    return $text;
  }

  return $codes[$color] . $text . "\033[0m";
}

/**
 * Imprime un encabezado estándar de sección en la consola.
 *
 * @param string $title Título del bloque.
 * @param bool $no_color Desactiva colores ANSI.
 * @return void
 */
function cli_header($title, $no_color = false) {
  $line = str_repeat("=", 62);
  echo cli_color($line, "muted", $no_color) . "\n";
  echo " " . cli_color($title, "bold", $no_color) . "\n";
  echo cli_color($line, "muted", $no_color) . "\n";
}

if ($show_help) {
  cli_header("Herramienta de Migraciones CLI - " . APP_NAME, $no_color);
  echo "Uso:\n";
  echo "  php cli/migration.php [opciones]\n\n";
  echo "Opciones:\n";
  echo "  --status          Muestra el estado de cada archivo SQL (ejecutada / pendiente).\n";
  echo "  --fresh           Elimina todas las tablas y ejecuta todas las migraciones desde cero.\n";
  echo "  --file=<archivo>  Ejecuta unicamente el archivo indicado (ej. --file=03_users.sql).\n";
  echo "  --dry-run         Simula la ejecucion sin modificar la base de datos.\n";
  echo "  --force, -f       Omite la confirmacion interactiva de --fresh.\n";
  echo "  --no-color        Desactiva los colores ANSI en la salida.\n";
  echo "  --help, -h        Muestra este mensaje de ayuda.\n\n";
  echo "Ejemplos:\n";
  echo "  php cli/migration.php --status\n";
  echo "  php cli/migration.php\n";
  echo "  php cli/migration.php --dry-run\n";
  echo "  php cli/migration.php --fresh --force\n";
  echo "  php cli/migration.php --file=02_roles.sql\n\n";
  exit(0);
}

// -----------------------------------------------------------------------------
// SECCIÓN: CONEXIÓN Y TABLA DE CONTROL DE MIGRACIONES
// -----------------------------------------------------------------------------

/**
 * Conecta al servidor MySQL y asegura la existencia de la base de datos configurada.
 *
 * @param bool $no_color Desactiva colores ANSI en mensajes de error.
 * @return PDO Instancia PDO conectada a la base de datos.
 */
function get_migration_connection($no_color = false) {
  $tz        = defined("APP_TIMEZONE") && !empty(APP_TIMEZONE) ? APP_TIMEZONE : "America/Lima";
  $now       = new DateTime("now", new DateTimeZone($tz));
  $tz_offset = $now->format("P");

  $options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    PDO::ATTR_EMULATE_PREPARES   => false,
  ];

  try {
    $server_dsn     = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET;
    $server_connect = new PDO($server_dsn, DB_USER, DB_PASS, $options);
    $server_connect->exec("SET time_zone = '{$tz_offset}'");

    $create_db_query = "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET " . DB_CHARSET . " COLLATE " . DB_CHARSET . "_unicode_ci;";
    $server_connect->exec($create_db_query);

    $db_dsn  = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $connect = new PDO($db_dsn, DB_USER, DB_PASS, $options);
    $connect->exec("SET time_zone = '{$tz_offset}'");

    return $connect;
  } catch (PDOException $e) {
    echo cli_color("[ERROR]", "red", $no_color) . " No se pudo conectar a la base de datos: " . $e->getMessage() . "\n";
    exit(1);
  }
}

/**
 * Crea la tabla de historial de migraciones si aún no existe.
 *
 * @param PDO $connect Conexión PDO activa.
 * @return void
 */
function ensure_migrations_table($connect) {
  $query = "CREATE TABLE IF NOT EXISTS migrations (
    migration_id INT AUTO_INCREMENT PRIMARY KEY,
    migration_file VARCHAR(255) NOT NULL UNIQUE,
    migration_batch INT NOT NULL DEFAULT 1,
    migration_executed DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
  $connect->exec($query);

  // Compatibilidad con tablas migrations previas sin columna migration_batch
  $check_query = "SHOW COLUMNS FROM migrations LIKE 'migration_batch'";
  $check_stmt  = $connect->prepare($check_query);
  $check_stmt->execute();
  if (!$check_stmt->fetch(PDO::FETCH_OBJ)) {
    $connect->exec("ALTER TABLE migrations ADD COLUMN migration_batch INT NOT NULL DEFAULT 1 AFTER migration_file;");
  }
}

/**
 * Obtiene el mapa de migraciones ya registradas en la base de datos.
 *
 * @param PDO $connect Conexión PDO activa.
 * @return array Mapa asociativo [nombre_archivo => objeto_migracion].
 */
function get_executed_migrations($connect) {
  $query = "SELECT migration_file, migration_batch, migration_executed FROM migrations ORDER BY migration_id ASC";
  $stmt  = $connect->prepare($query);
  $stmt->execute();
  $rows = $stmt->fetchAll(PDO::FETCH_OBJ);

  $executed = [];
  foreach ($rows as $row) {
    $executed[$row->migration_file] = $row;
  }

  return $executed;
}

/**
 * Calcula el siguiente número de lote (batch) de migraciones.
 *
 * @param PDO $connect Conexión PDO activa.
 * @return int Número de lote siguiente.
 */
function get_next_batch($connect) {
  $query = "SELECT MAX(migration_batch) AS max_batch FROM migrations";
  $stmt  = $connect->prepare($query);
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_OBJ);

  return intval($row->max_batch ?? 0) + 1;
}

/**
 * Registra una migración ejecutada en la tabla migrations.
 *
 * @param PDO $connect Conexión PDO activa.
 * @param string $file_name Nombre del archivo SQL ejecutado.
 * @param int $batch Número de lote actual.
 * @return void
 */
function record_migration($connect, $file_name, $batch) {
  $query = "INSERT INTO migrations (migration_file, migration_batch)
            VALUES (:file, :batch)
            ON DUPLICATE KEY UPDATE migration_batch = :batch_update, migration_executed = CURRENT_TIMESTAMP";
  $stmt  = $connect->prepare($query);
  $stmt->bindParam(":file", $file_name);
  $stmt->bindParam(":batch", $batch);
  $stmt->bindParam(":batch_update", $batch);
  $stmt->execute();
}

// -----------------------------------------------------------------------------
// SECCIÓN: DESCUBRIMIENTO DE ARCHIVOS SQL
// -----------------------------------------------------------------------------
$database_path = dirname(__DIR__) . "/database";

if (!is_dir($database_path)) {
  echo cli_color("[ERROR]", "red", $no_color) . " El directorio de base de datos no existe: " . $database_path . "\n";
  exit(1);
}

$sql_files = glob($database_path . "/*.sql");
if (empty($sql_files)) {
  echo cli_color("[AVISO]", "yellow", $no_color) . " No se encontraron archivos .sql en: " . $database_path . "\n";
  exit(0);
}

sort($sql_files, SORT_NATURAL);

if ($target_file !== null) {
  $matched = [];
  foreach ($sql_files as $path) {
    if (basename($path) === $target_file) {
      $matched[] = $path;
    }
  }
  if (empty($matched)) {
    echo cli_color("[ERROR]", "red", $no_color) . " No se encontro el archivo especificado: " . $target_file . "\n";
    exit(1);
  }
  $sql_files = $matched;
}

$connect = get_migration_connection($no_color);
ensure_migrations_table($connect);

// -----------------------------------------------------------------------------
// SECCIÓN: COMANDO --status
// -----------------------------------------------------------------------------
if ($is_status) {
  $executed_map = get_executed_migrations($connect);

  cli_header("Estado de Migraciones - " . DB_NAME, $no_color);
  printf(" %-28s %-12s %-7s %-19s\n", "ARCHIVO", "ESTADO", "BATCH", "EJECUTADA");
  echo cli_color(str_repeat("-", 62), "muted", $no_color) . "\n";

  $pending_count = 0;
  foreach ($sql_files as $file_path) {
    $file_name = basename($file_path);
    if (isset($executed_map[$file_name])) {
      $info   = $executed_map[$file_name];
      $status = cli_color(str_pad("EJECUTADA", 12), "green", $no_color);
      echo " " . str_pad($file_name, 28) . " " . $status . " " . str_pad(strval($info->migration_batch), 7) . " " . $info->migration_executed . "\n";
    } else {
      $pending_count++;
      $status = cli_color(str_pad("PENDIENTE", 12), "yellow", $no_color);
      echo " " . str_pad($file_name, 28) . " " . $status . " " . str_pad("-", 7) . " -\n";
    }
  }

  echo cli_color(str_repeat("=", 62), "muted", $no_color) . "\n";
  echo " Total: " . count($sql_files) . " | Pendientes: " . $pending_count . "\n";
  exit(0);
}

// -----------------------------------------------------------------------------
// SECCIÓN: INICIO DE EJECUCIÓN Y MODO FRESH
// -----------------------------------------------------------------------------
$env_label = defined("APP_ENV") ? APP_ENV : "unknown";
cli_header("Migraciones CLI - " . DB_NAME . " (" . $env_label . ")", $no_color);

if ($is_dry_run) {
  echo cli_color("[DRY-RUN]", "cyan", $no_color) . " Modo simulacion activo: no se aplicaran cambios reales.\n\n";
}

if ($is_fresh) {
  if (!$is_force && !$is_dry_run) {
    echo cli_color("[ADVERTENCIA]", "yellow", $no_color) . " --fresh eliminara TODAS las tablas de '" . DB_NAME . "'.\n";
    echo "Escribe 'SI' para continuar: ";
    $confirm = strtoupper(trim(fgets(STDIN) ?: ""));
    if ($confirm !== "SI") {
      echo cli_color("[CANCELADO]", "yellow", $no_color) . " Operacion abortada por el usuario.\n";
      exit(0);
    }
    echo "\n";
  }

  echo cli_color("[FRESH]", "cyan", $no_color) . " Eliminando tablas y vistas existentes...\n";

  try {
    $query   = "SELECT table_name, table_type FROM information_schema.tables WHERE table_schema = :db_name";
    $stmt    = $connect->prepare($query);
    $db_name = DB_NAME;
    $stmt->bindParam(":db_name", $db_name);
    $stmt->execute();
    $tables = $stmt->fetchAll(PDO::FETCH_OBJ);

    if (!empty($tables)) {
      if (!$is_dry_run) {
        $connect->exec("SET FOREIGN_KEY_CHECKS = 0;");
      }

      foreach ($tables as $table) {
        $table_name = $table->table_name ?? $table->TABLE_NAME;
        $table_type = $table->table_type ?? $table->TABLE_TYPE ?? "BASE TABLE";

        if (!$is_dry_run) {
          if ($table_type === "VIEW") {
            $connect->exec("DROP VIEW IF EXISTS `" . $table_name . "`;");
          } else {
            $connect->exec("DROP TABLE IF EXISTS `" . $table_name . "`;");
          }
        }
        echo "  - Eliminada: " . $table_name . ($is_dry_run ? " (simulado)" : "") . "\n";
      }

      if (!$is_dry_run) {
        $connect->exec("SET FOREIGN_KEY_CHECKS = 1;");
        ensure_migrations_table($connect);
      }
    } else {
      echo "  - No se encontraron tablas previas.\n";
    }

    echo cli_color("[FRESH]", "green", $no_color) . " Limpieza completada.\n\n";
  } catch (PDOException $e) {
    $connect->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo cli_color("[ERROR]", "red", $no_color) . " Fallo al limpiar la base de datos: " . $e->getMessage() . "\n";
    exit(1);
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: EJECUCIÓN DE MIGRACIONES PENDIENTES
// -----------------------------------------------------------------------------
$executed_map = ($is_fresh && $is_dry_run) ? [] : get_executed_migrations($connect);
$batch        = $is_dry_run ? 1 : get_next_batch($connect);
$total_start  = microtime(true);
$executed     = 0;
$skipped      = 0;

foreach ($sql_files as $file_path) {
  $file_name = basename($file_path);

  // Omitir si ya fue registrada (salvo ejecucion puntual con --file)
  if (!$is_fresh && $target_file === null && isset($executed_map[$file_name])) {
    echo cli_color("[OMITIDA]", "muted", $no_color) . " " . $file_name . " (ya ejecutada en batch #" . $executed_map[$file_name]->migration_batch . ")\n";
    $skipped++;
    continue;
  }

  $sql_content = file_get_contents($file_path);
  if (trim($sql_content) === "") {
    echo cli_color("[OMITIDA]", "yellow", $no_color) . " " . $file_name . " (archivo vacio)\n";
    $skipped++;
    continue;
  }

  if ($is_dry_run) {
    echo cli_color("[PENDIENTE]", "cyan", $no_color) . " " . $file_name . " (se ejecutaria)\n";
    $executed++;
    continue;
  }

  echo cli_color("[EJECUTANDO]", "cyan", $no_color) . " " . $file_name . " ... ";
  $file_start = microtime(true);

  try {
    $connect->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $connect->exec($sql_content);
    $connect->exec("SET FOREIGN_KEY_CHECKS = 1;");

    record_migration($connect, $file_name, $batch);
    $ms = round((microtime(true) - $file_start) * 1000, 1);

    echo cli_color("OK", "green", $no_color) . cli_color(" ({$ms} ms)", "muted", $no_color) . "\n";
    $executed++;
  } catch (PDOException $e) {
    $connect->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo cli_color("FALLO", "red", $no_color) . "\n";
    echo cli_color("[ERROR]", "red", $no_color) . " Error en " . $file_name . ":\n";
    echo "        " . $e->getMessage() . "\n\n";
    exit(1);
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: REPORTE FINAL
// -----------------------------------------------------------------------------
$total_ms = round((microtime(true) - $total_start) * 1000, 1);
echo "\n";
cli_header("Resumen de Migracion", $no_color);
echo " Base de datos: " . DB_NAME . "\n";
echo " Ejecutadas:    " . $executed . " | Omitidas: " . $skipped . " | Total: " . count($sql_files) . "\n";
echo " Tiempo total:  " . $total_ms . " ms\n";
echo cli_color(str_repeat("=", 62), "muted", $no_color) . "\n";
exit(0);
