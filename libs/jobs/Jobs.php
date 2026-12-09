<?php

/**
 * Jobs
 *
 * Gestor de trabajos asíncronos y colas de tareas en base de datos con soporte
 * para reintentos con backoff exponencial, recuperación de trabajos atascados,
 * estadísticas y depuración automática.
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class Jobs {

  /**
   * Registro de manejadores de trabajos en memoria.
   */
  private static $handlers = [];

  /**
   * Carga los manejadores de trabajos desde el directorio especificado.
   *
   * @param string $directory Ruta del directorio de trabajos.
   * @return void
   */
  public static function load($directory) {
    if (is_dir($directory)) {
      $files = glob(rtrim($directory, "/\\") . "/*.php");
      if (is_array($files)) {
        foreach ($files as $file) {
          require_once $file;
        }
      }
    }
  }

  /**
   * Registra un manejador para un tipo de trabajo específico.
   *
   * @param string $name Nombre identificador del trabajo.
   * @param callable $handler Función o callback a ejecutar.
   * @return void
   */
  public static function register($name, $handler) {
    self::$handlers[$name] = $handler;
  }

  /**
   * Devuelve la lista de nombres de manejadores registrados.
   *
   * @return array Nombres de jobs registrados.
   */
  public static function handlers() {
    return array_keys(self::$handlers);
  }

  /**
   * Despacha un nuevo trabajo a la cola en base de datos.
   *
   * @param string $name Nombre identificador del trabajo.
   * @param array $payload Datos o parámetros requeridos por el trabajo.
   * @param string $queue Nombre de la cola de procesamiento.
   * @param int $delay_seconds Segundos de espera antes de estar disponible.
   * @param PDO|null $connect Conexión PDO opcional.
   * @return int ID del trabajo registrado.
   */
  public static function dispatch($name, $payload = [], $queue = "default", $delay_seconds = 0, $connect = null) {
    if (!$connect) {
      $connect = DataBase::connect();
    }

    $delay        = max(0, intval($delay_seconds));
    $available_at = date("Y-m-d H:i:s", time() + $delay);
    $payload_json = json_encode($payload, JSON_UNESCAPED_UNICODE);

    $query = "INSERT INTO jobs (job_queue, job_name, job_payload, job_status, job_available_at)
              VALUES (:queue, :name, :payload, 'pending', :available_at)";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":queue", $queue);
    $stmt->bindParam(":name", $name);
    $stmt->bindParam(":payload", $payload_json);
    $stmt->bindParam(":available_at", $available_at);
    $stmt->execute();

    return intval($connect->lastInsertId());
  }

  /**
   * Ejecuta un trabajo registrado de forma directa e inmediata sin pasar por la cola.
   *
   * @param string $name Nombre del trabajo.
   * @param array $payload Parámetros para la ejecución.
   * @param PDO|null $connect Conexión PDO opcional.
   * @return array Resultado de la ejecución.
   */
  public static function run($name, $payload = [], $connect = null) {
    if (!$connect) {
      $connect = DataBase::connect();
    }

    if (!isset(self::$handlers[$name])) {
      return [
        "success" => false,
        "job"     => $name,
        "error"   => "No existe un manejador registrado para el trabajo: " . $name,
      ];
    }

    $start_time = microtime(true);

    try {
      ob_start();
      $result = call_user_func(self::$handlers[$name], $payload, $connect);
      $echoed = ob_get_clean();

      $output   = is_string($result) ? $result : (!empty($echoed) ? trim($echoed) : "Trabajo finalizado.");
      $duration = round(microtime(true) - $start_time, 4);

      return [
        "success"  => true,
        "job"      => $name,
        "duration" => $duration . "s",
        "output"   => $output,
      ];
    } catch (Throwable $e) {
      if (ob_get_level() > 0) {
        ob_end_clean();
      }
      $duration = round(microtime(true) - $start_time, 4);

      return [
        "success"  => false,
        "job"      => $name,
        "duration" => $duration . "s",
        "error"    => $e->getMessage(),
      ];
    }
  }

  /**
   * Recupera trabajos atascados en estado 'running' tras un fallo o timeout del worker.
   *
   * @param int $timeout_minutes Minutos máximos permitidos en estado 'running'.
   * @param int $max_attempts Máximo de intentos antes de marcar como fallido definitivo.
   * @param PDO|null $connect Conexión PDO opcional.
   * @return int Cantidad de trabajos recuperados o marcados como fallidos.
   */
  public static function recover_stuck($timeout_minutes = 15, $max_attempts = 3, $connect = null) {
    if (!$connect) {
      $connect = DataBase::connect();
    }

    $timeout_minutes = max(1, intval($timeout_minutes));
    $max_attempts    = max(1, intval($max_attempts));
    $cutoff          = date("Y-m-d H:i:s", time() - ($timeout_minutes * 60));

    // Reencolar trabajos atascados que aún tienen intentos disponibles
    $query_retry = "UPDATE jobs
                    SET job_status = 'pending',
                        job_reserved_at = NULL,
                        job_available_at = NOW(),
                        job_error = 'Recuperado automáticamente por timeout del worker.'
                    WHERE job_status = 'running'
                      AND job_reserved_at IS NOT NULL
                      AND job_reserved_at < :cutoff
                      AND job_attempts < :max_attempts";
    $stmt_retry = $connect->prepare($query_retry);
    $stmt_retry->bindParam(":cutoff", $cutoff);
    $stmt_retry->bindParam(":max_attempts", $max_attempts);
    $stmt_retry->execute();
    $recovered = $stmt_retry->rowCount();

    // Marcar como fallidos definitivos los que ya agotaron sus intentos
    $query_fail = "UPDATE jobs
                   SET job_status = 'failed',
                       job_reserved_at = NULL,
                       job_error = 'Timeout del worker tras agotar el máximo de intentos.'
                   WHERE job_status = 'running'
                     AND job_reserved_at IS NOT NULL
                     AND job_reserved_at < :cutoff
                     AND job_attempts >= :max_attempts";
    $stmt_fail = $connect->prepare($query_fail);
    $stmt_fail->bindParam(":cutoff", $cutoff);
    $stmt_fail->bindParam(":max_attempts", $max_attempts);
    $stmt_fail->execute();

    return $recovered + $stmt_fail->rowCount();
  }

  /**
   * Procesa los trabajos pendientes acumulados en la cola de base de datos.
   *
   * @param string $queue Nombre de la cola a procesar.
   * @param int $limit Cantidad máxima de trabajos por lote.
   * @param PDO|null $connect Conexión PDO opcional.
   * @param int $max_attempts Máximo de intentos por trabajo antes de marcar como fallido.
   * @param int $retry_delay Segundos base para backoff exponencial entre reintentos.
   * @return array Resumen del procesamiento de la cola.
   */
  public static function work($queue = "default", $limit = 10, $connect = null, $max_attempts = 3, $retry_delay = 60) {
    if (!$connect) {
      $connect = DataBase::connect();
    }

    $limit        = max(1, intval($limit));
    $max_attempts = max(1, intval($max_attempts));
    $retry_delay  = max(5, intval($retry_delay));

    // Recuperar posibles jobs atascados antes de leer el lote
    $recovered = self::recover_stuck(15, $max_attempts, $connect);

    // Obtener trabajos pendientes disponibles
    $query = "SELECT * FROM jobs
              WHERE job_queue = :queue
                AND job_status = 'pending'
                AND job_available_at <= NOW()
              ORDER BY job_id ASC
              LIMIT " . $limit;
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":queue", $queue);
    $stmt->execute();
    $jobs = $stmt->fetchAll(PDO::FETCH_OBJ);

    $processed = 0;
    $retrying  = 0;
    $failed    = 0;
    $results   = [];

    foreach ($jobs as $job) {
      $job_id   = $job->job_id;
      $name     = $job->job_name;
      $attempts = intval($job->job_attempts) + 1;

      // Bloqueo atómico del trabajo para evitar ejecución duplicada
      $now_date   = date("Y-m-d H:i:s");
      $query_lock = "UPDATE jobs SET
                       job_status = 'running',
                       job_reserved_at = :now_date,
                       job_attempts = job_attempts + 1
                     WHERE job_id = :id AND job_status = 'pending'";
      $stmt_lock = $connect->prepare($query_lock);
      $stmt_lock->bindParam(":now_date", $now_date);
      $stmt_lock->bindParam(":id", $job_id);
      $stmt_lock->execute();

      if ($stmt_lock->rowCount() === 0) {
        continue;
      }

      $payload    = json_decode($job->job_payload ?? "", true) ?: [];
      $start_time = microtime(true);

      if (!isset(self::$handlers[$name])) {
        $err_msg = "Manejador no registrado para el job: " . $name;
        self::fail_job($job_id, $err_msg, $connect);
        $failed++;
        $results[] = [
          "id"       => $job_id,
          "job"      => $name,
          "attempt"  => $attempts,
          "status"   => "failed",
          "duration" => "0s",
          "error"    => $err_msg,
        ];
        continue;
      }

      try {
        ob_start();
        $res    = call_user_func(self::$handlers[$name], $payload, $connect);
        $echoed = ob_get_clean();

        $output   = is_string($res) ? $res : (!empty($echoed) ? trim($echoed) : "Completado con éxito.");
        $duration = round(microtime(true) - $start_time, 4);

        $query_ok = "UPDATE jobs SET job_status = 'completed', job_reserved_at = NULL, job_error = NULL WHERE job_id = :id";
        $stmt_ok  = $connect->prepare($query_ok);
        $stmt_ok->bindParam(":id", $job_id);
        $stmt_ok->execute();

        $processed++;
        $results[] = [
          "id"       => $job_id,
          "job"      => $name,
          "attempt"  => $attempts,
          "status"   => "completed",
          "duration" => $duration . "s",
          "output"   => $output,
        ];
      } catch (Throwable $e) {
        if (ob_get_level() > 0) {
          ob_end_clean();
        }
        $duration = round(microtime(true) - $start_time, 4);
        $err_msg  = mb_substr($e->getMessage(), 0, 2000);

        if ($attempts < $max_attempts) {
          $backoff_seconds = $retry_delay * pow(2, $attempts - 1);
          $next_run        = date("Y-m-d H:i:s", time() + intval($backoff_seconds));
          self::release_job($job_id, $err_msg, $next_run, $connect);
          $retrying++;
          $results[] = [
            "id"       => $job_id,
            "job"      => $name,
            "attempt"  => $attempts,
            "status"   => "retrying",
            "next_run" => $next_run,
            "duration" => $duration . "s",
            "error"    => $err_msg,
          ];
        } else {
          self::fail_job($job_id, $err_msg, $connect);
          $failed++;
          $results[] = [
            "id"       => $job_id,
            "job"      => $name,
            "attempt"  => $attempts,
            "status"   => "failed",
            "duration" => $duration . "s",
            "error"    => $err_msg,
          ];
        }
      }
    }

    // Depuración de trabajos antiguos finalizados
    self::clean(7, $connect);

    return [
      "queue"     => $queue,
      "recovered" => $recovered,
      "total"     => count($jobs),
      "processed" => $processed,
      "retrying"  => $retrying,
      "failed"    => $failed,
      "timestamp" => date("Y-m-d H:i:s"),
      "details"   => $results,
    ];
  }

  /**
   * Reencola trabajos fallidos para volver a intentarlos.
   *
   * @param int|null $job_id ID específico o null para todos los fallidos.
   * @param string|null $queue Filtrar por nombre de cola opcional.
   * @param PDO|null $connect Conexión PDO opcional.
   * @return int Cantidad de trabajos reencolados.
   */
  public static function retry_failed($job_id = null, $queue = null, $connect = null) {
    if (!$connect) {
      $connect = DataBase::connect();
    }

    $where  = ["job_status = 'failed'"];
    $params = [];

    if ($job_id !== null) {
      $where[]       = "job_id = :id";
      $params[":id"] = intval($job_id);
    }

    if ($queue !== null && $queue !== "") {
      $where[]          = "job_queue = :queue";
      $params[":queue"] = $queue;
    }

    $query = "UPDATE jobs
              SET job_status = 'pending',
                  job_attempts = 0,
                  job_reserved_at = NULL,
                  job_available_at = NOW(),
                  job_error = NULL
              WHERE " . implode(" AND ", $where);
    $stmt = $connect->prepare($query);
    foreach ($params as $key => $val) {
      $stmt->bindValue($key, $val);
    }
    $stmt->execute();

    return $stmt->rowCount();
  }

  /**
   * Obtiene métricas actuales de la cola de trabajos agrupadas por estado.
   *
   * @param string|null $queue Nombre de cola opcional; null para todas.
   * @param PDO|null $connect Conexión PDO opcional.
   * @return array Contadores por estado y lista de manejadores registrados.
   */
  public static function stats($queue = null, $connect = null) {
    if (!$connect) {
      $connect = DataBase::connect();
    }

    $counts = [
      "pending"   => 0,
      "running"   => 0,
      "completed" => 0,
      "failed"    => 0,
    ];

    if ($queue !== null && $queue !== "") {
      $query = "SELECT job_status, COUNT(*) as total FROM jobs WHERE job_queue = :queue GROUP BY job_status";
      $stmt  = $connect->prepare($query);
      $stmt->bindParam(":queue", $queue);
    } else {
      $query = "SELECT job_status, COUNT(*) as total FROM jobs GROUP BY job_status";
      $stmt  = $connect->prepare($query);
    }

    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_OBJ);

    foreach ($rows as $row) {
      if (isset($counts[$row->job_status])) {
        $counts[$row->job_status] = intval($row->total);
      }
    }

    return [
      "queue"     => $queue ?: "all",
      "counts"    => $counts,
      "handlers"  => self::handlers(),
      "timestamp" => date("Y-m-d H:i:s"),
    ];
  }

  /**
   * Libera un trabajo fallido temporalmente para reintento con backoff.
   *
   * @param int $job_id ID del trabajo.
   * @param string $error Mensaje de error capturado.
   * @param string $available_at Fecha y hora del próximo intento.
   * @param PDO $connect Conexión PDO.
   * @return void
   */
  private static function release_job($job_id, $error, $available_at, $connect) {
    $query = "UPDATE jobs
              SET job_status = 'pending',
                  job_reserved_at = NULL,
                  job_available_at = :available_at,
                  job_error = :err
              WHERE job_id = :id";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":available_at", $available_at);
    $stmt->bindParam(":err", $error);
    $stmt->bindParam(":id", $job_id);
    $stmt->execute();
  }

  /**
   * Marca un trabajo como fallido definitivo registrando el mensaje de error.
   *
   * @param int $job_id ID del trabajo.
   * @param string $error Mensaje de error capturado.
   * @param PDO $connect Conexión PDO.
   * @return void
   */
  private static function fail_job($job_id, $error, $connect) {
    $query = "UPDATE jobs SET job_status = 'failed', job_reserved_at = NULL, job_error = :err WHERE job_id = :id";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":err", $error);
    $stmt->bindParam(":id", $job_id);
    $stmt->execute();
  }

  /**
   * Elimina trabajos completados o fallidos con más de los días indicados.
   *
   * @param int $days Días de retención.
   * @param PDO|null $connect Conexión PDO opcional.
   * @return int Cantidad de registros eliminados.
   */
  public static function clean($days = 7, $connect = null) {
    if (!$connect) {
      $connect = DataBase::connect();
    }

    $days       = max(0, intval($days));
    $limit_date = date("Y-m-d H:i:s", strtotime("-" . $days . " days"));
    $query      = "DELETE FROM jobs WHERE job_status IN ('completed', 'failed') AND job_updated < :limit_date";
    $stmt       = $connect->prepare($query);
    $stmt->bindParam(":limit_date", $limit_date);
    $stmt->execute();

    return $stmt->rowCount();
  }
}
