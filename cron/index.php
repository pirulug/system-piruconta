<?php

/**
 * Ejecutor de Jobs vía Cron / Hosting / Worker Local
 * MeruStart - PiruAdmin
 *
 * Modo Worker continuo (Desarrollo Local):
 *   php cron/index.php --watch
 *   php cron/index.php --watch --sleep=2 --queue=default
 *
 * Comandos de mantenimiento CLI:
 *   php cron/index.php --status
 *   php cron/index.php --retry-failed
 *   php cron/index.php --clean=7
 *
 * Configuración en Crontab / cPanel de Hosting:
 *   * * * * * php /ruta/al/proyecto/cron/index.php
 *   * * * * * php /ruta/al/proyecto/cron/index.php --queue=default --limit=20
 *
 * Invocación por URL (HTTP / Webhook / cPanel):
 *   GET /cron/index.php?token=<cron_token>
 *   GET /cron/index.php?token=<cron_token>&queue=default&limit=10
 */

require_once dirname(__DIR__) . "/includes/core.php";

$is_cli = (php_sapi_name() === "cli");

// -----------------------------------------------------------------------------
// SECCIÓN: FUNCIONES AUXILIARES DE LOCK Y LOG
// -----------------------------------------------------------------------------

/**
 * Registra una entrada de auditoría en storage/log/cron.log.
 *
 * @param string $message Mensaje descriptivo del evento.
 * @return void
 */
function cron_write_log($message) {
  $log_dir = PATH_STORAGE . "/log";
  if (!is_dir($log_dir)) {
    mkdir($log_dir, 0755, true);
  }

  $line = "[" . date("Y-m-d H:i:s") . "] " . $message . PHP_EOL;
  file_put_contents($log_dir . "/cron.log", $line, FILE_APPEND | LOCK_EX);
}

/**
 * Adquiere un bloqueo exclusivo no bloqueante para evitar ejecuciones simultáneas.
 *
 * @param string $lock_name Identificador del lock (ej. nombre de cola o job).
 * @return resource|false Recurso de archivo bloqueado o false si ya está en ejecución.
 */
function cron_acquire_lock($lock_name) {
  $log_dir = PATH_STORAGE . "/log";
  if (!is_dir($log_dir)) {
    mkdir($log_dir, 0755, true);
  }

  $safe_name = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $lock_name);
  $lock_path = $log_dir . "/cron_" . $safe_name . ".lock";
  $handle    = fopen($lock_path, "c+");

  if ($handle === false) {
    return false;
  }

  if (!flock($handle, LOCK_EX | LOCK_NB)) {
    fclose($handle);
    return false;
  }

  ftruncate($handle, 0);
  fwrite($handle, strval(getmypid()));
  fflush($handle);

  return $handle;
}

/**
 * Libera un bloqueo previamente adquirido por cron_acquire_lock().
 *
 * @param resource|false $handle Recurso de archivo bloqueado.
 * @return void
 */
function cron_release_lock($handle) {
  if (is_resource($handle)) {
    flock($handle, LOCK_UN);
    fclose($handle);
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: SEGURIDAD HTTP
// -----------------------------------------------------------------------------
if (!$is_cli) {
  header("Content-Type: application/json; charset=UTF-8");
  $token       = clean_input($_GET["token"] ?? $_POST["token"] ?? "");
  $saved_token = get_option("cron_token", "");
  $is_admin_ok = !empty($_SESSION["user_id"]) && is_admin();
  $is_token_ok = ($saved_token !== "" && $token !== "" && hash_equals($saved_token, $token));

  if (!$is_admin_ok && !$is_token_ok) {
    http_response_code(403);
    echo json_encode([
      "success" => false,
      "message" => $saved_token === ""
        ? "Acceso denegado: configura la opción 'cron_token' para invocación HTTP."
        : "Acceso no autorizado al cron de jobs.",
    ], JSON_UNESCAPED_UNICODE);
    exit();
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: CARGA DE JOBS MODULARES
// -----------------------------------------------------------------------------
Jobs::load(__DIR__ . "/jobs");

// -----------------------------------------------------------------------------
// SECCIÓN: PARSEO DE PARÁMETROS Y FLAGS
// -----------------------------------------------------------------------------
$job_name      = null;
$queue_name    = "default";
$batch_limit   = 10;
$max_attempts  = 3;
$is_watch      = false;
$is_status     = false;
$is_retry      = false;
$clean_days    = null;
$sleep_seconds = 3;

if ($is_cli) {
  $args = $_SERVER["argv"] ?? [];
  foreach ($args as $arg) {
    if (str_starts_with($arg, "--job=")) {
      $job_name = trim(substr($arg, 6));
    } elseif (str_starts_with($arg, "--queue=")) {
      $val = trim(substr($arg, 8));
      if ($val !== "") {
        $queue_name = $val;
      }
    } elseif (str_starts_with($arg, "--limit=")) {
      $val = intval(substr($arg, 8));
      if ($val > 0) {
        $batch_limit = $val;
      }
    } elseif (str_starts_with($arg, "--max-attempts=")) {
      $val = intval(substr($arg, 15));
      if ($val > 0) {
        $max_attempts = $val;
      }
    } elseif ($arg === "--watch" || $arg === "--work" || $arg === "--daemon" || $arg === "-w") {
      $is_watch = true;
    } elseif ($arg === "--status") {
      $is_status = true;
    } elseif ($arg === "--retry-failed") {
      $is_retry = true;
    } elseif (str_starts_with($arg, "--clean=")) {
      $clean_days = max(0, intval(substr($arg, 8)));
    } elseif (str_starts_with($arg, "--sleep=")) {
      $sleep_val     = intval(substr($arg, 8));
      $sleep_seconds = $sleep_val > 0 ? $sleep_val : 3;
    }
  }
} else {
  $job_name    = !empty($_GET["job"]) ? clean_input($_GET["job"]) : null;
  $queue_name  = !empty($_GET["queue"]) ? clean_input($_GET["queue"]) : "default";
  $batch_limit = !empty($_GET["limit"]) ? max(1, intval($_GET["limit"])) : 10;
  $is_status   = !empty($_GET["status"]);
}

// -----------------------------------------------------------------------------
// SECCIÓN: COMANDOS DE CONSULTA Y MANTENIMIENTO
// -----------------------------------------------------------------------------
if ($is_status) {
  $result = Jobs::stats($queue_name === "all" ? null : $queue_name, $connect);
  echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . ($is_cli ? "\n" : "");
  exit();
}

if ($is_cli && $is_retry) {
  $retried = Jobs::retry_failed(null, $queue_name === "all" ? null : $queue_name, $connect);
  cron_write_log("Reencolados {$retried} trabajo(s) fallido(s) en cola '{$queue_name}'.");
  echo json_encode([
    "success" => true,
    "queue"   => $queue_name,
    "retried" => $retried,
  ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
  exit();
}

if ($is_cli && $clean_days !== null) {
  $deleted = Jobs::clean($clean_days, $connect);
  cron_write_log("Limpieza manual: {$deleted} trabajo(s) eliminados (> {$clean_days} días).");
  echo json_encode([
    "success" => true,
    "days"    => $clean_days,
    "deleted" => $deleted,
  ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: MODO WORKER CONTINUO (DESARROLLO LOCAL)
// -----------------------------------------------------------------------------
if ($is_cli && $is_watch) {
  $lock_key    = $job_name ? "watch_job_" . $job_name : "watch_queue_" . $queue_name;
  $lock_handle = cron_acquire_lock($lock_key);

  if ($lock_handle === false) {
    echo "Ya existe un worker activo ejecutando '{$lock_key}'.\n";
    exit(1);
  }

  set_time_limit(0);

  echo "=========================================================\n";
  echo " " . APP_NAME . " - Queue Worker Activo (Modo Local / Watch)\n";
  echo " Fecha inicio: " . date("Y-m-d H:i:s") . "\n";
  echo " Intervalo: Cada {$sleep_seconds} segundo(s)\n";
  if ($job_name) {
    echo " Tarea continua asignada: {$job_name}\n";
  } else {
    echo " Cola asignada: {$queue_name} (lote: {$batch_limit}, intentos: {$max_attempts})\n";
  }
  echo " Presiona Ctrl + C para detener el worker.\n";
  echo "=========================================================\n\n";

  while (true) {
    // Asegurar reconexión de base de datos en procesos de larga duración
    try {
      $connect->query("SELECT 1");
    } catch (Throwable $e) {
      $connect = DataBase::connect();
    }

    if ($job_name) {
      $result = Jobs::run($job_name, [], $connect);
      $now    = date("Y-m-d H:i:s");
      if (!empty($result["success"])) {
        echo "[{$now}] Job '{$job_name}' ({$result['duration']}): " . ($result["output"] ?? "OK") . "\n";
      } else {
        $err = $result["error"] ?? "Fallo en ejecución";
        echo "[{$now}] Job '{$job_name}' ERROR: {$err}\n";
        cron_write_log("Watch job '{$job_name}' ERROR: {$err}");
      }
    } else {
      $result = Jobs::work($queue_name, $batch_limit, $connect, $max_attempts);
      if (!empty($result["total"]) && $result["total"] > 0) {
        $now = date("Y-m-d H:i:s");
        echo "[{$now}] Cola '{$queue_name}': {$result['processed']} ok, {$result['retrying']} reintento, {$result['failed']} fallidos (Total: {$result['total']})\n";
        cron_write_log("Cola '{$queue_name}': {$result['processed']} ok, {$result['retrying']} reintento, {$result['failed']} fallidos");
        if (!empty($result["details"])) {
          foreach ($result["details"] as $detail) {
            $status_tag = strtoupper($detail["status"]);
            $msg        = $detail["output"] ?? ($detail["error"] ?? "");
            echo "  -> [#{$detail['id']} {$detail['job']} intento {$detail['attempt']} {$detail['duration']}] {$status_tag}: {$msg}\n";
          }
        }
      }
    }

    sleep($sleep_seconds);
  }

  cron_release_lock($lock_handle);
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: EJECUCIÓN PUNTUAL (CRON / HTTP) CON LOCK ANTI-SOLAPAMIENTO
// -----------------------------------------------------------------------------
$lock_key    = $job_name ? "job_" . $job_name : "queue_" . $queue_name;
$lock_handle = cron_acquire_lock($lock_key);

if ($lock_handle === false) {
  $result = [
    "success"   => true,
    "skipped"   => true,
    "lock"      => $lock_key,
    "message"   => "Ejecución omitida: ya existe una instancia procesando '{$lock_key}'.",
    "timestamp" => date("Y-m-d H:i:s"),
  ];
} else {
  if ($job_name) {
    $result = Jobs::run($job_name, [], $connect);
    if (empty($result["success"])) {
      cron_write_log("Cron job '{$job_name}' ERROR: " . ($result["error"] ?? "Fallo"));
    }
  } else {
    $result = Jobs::work($queue_name, $batch_limit, $connect, $max_attempts);
    if (!empty($result["total"]) || !empty($result["recovered"])) {
      cron_write_log("Cron cola '{$queue_name}': {$result['processed']} ok, {$result['retrying']} reintento, {$result['failed']} fallidos, {$result['recovered']} recuperados");
    }
  }

  cron_release_lock($lock_handle);
}

// -----------------------------------------------------------------------------
// SECCIÓN: SALIDA
// -----------------------------------------------------------------------------
if ($is_cli) {
  echo "=========================================================\n";
  echo " " . APP_NAME . " - Ejecutor de Jobs (Cron)\n";
  echo " Fecha: " . date("Y-m-d H:i:s") . "\n";
  echo "=========================================================\n";
  echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
  echo "=========================================================\n";
} else {
  echo json_encode($result, JSON_UNESCAPED_UNICODE);
}
exit();
