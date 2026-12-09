<?php

// -----------------------------------------------------------------------------
// SECCIÓN: CLASE DE CONEXIÓN A BASE DE DATOS (FLUENT API / SINGLETON)
// -----------------------------------------------------------------------------

class DataBase {

  /**
   * Instancia única de la clase DataBase.
   */
  private static $instance = null;

  /**
   * Instancia de la conexión PDO activa.
   */
  private $pdo = null;

  /**
   * Parámetros de conexión configurables de forma fluida.
   */
  private $host = DB_HOST;
  private $port = DB_PORT;
  private $name = DB_NAME;
  private $user = DB_USER;
  private $pass = DB_PASS;
  private $charset = DB_CHARSET;
  private $timezone = null;

  /**
   * Constructor público para permitir inicialización fluida o directa.
   */
  public function __construct() {
    self::$instance = $this;
  }

  /**
   * Obtiene la instancia compartida (Singleton) de DataBase.
   *
   * @return DataBase Instancia actual.
   */
  public static function get_instance() {
    if (self::$instance === null) {
      self::$instance = new self();
    }
    return self::$instance;
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: CONFIGURACIÓN FLUENT
  // ---------------------------------------------------------------------------

  /**
   * Define el host del servidor de base de datos.
   *
   * @param string $host Dirección o IP del host.
   * @return self
   */
  public function host($host) {
    $this->host = $host;
    return $this;
  }

  /**
   * Define el puerto de conexión.
   *
   * @param string|int $port Puerto de conexión.
   * @return self
   */
  public function port($port) {
    $this->port = $port;
    return $this;
  }

  /**
   * Define el nombre de la base de datos.
   *
   * @param string $name Nombre de la base de datos.
   * @return self
   */
  public function name($name) {
    $this->name = $name;
    return $this;
  }

  /**
   * Define el usuario de conexión.
   *
   * @param string $user Usuario de la base de datos.
   * @return self
   */
  public function user($user) {
    $this->user = $user;
    return $this;
  }

  /**
   * Define la contraseña de conexión (alias de password).
   *
   * @param string $pass Contraseña de la base de datos.
   * @return self
   */
  public function pass($pass) {
    $this->pass = $pass;
    return $this;
  }

  /**
   * Define la contraseña de conexión.
   *
   * @param string $password Contraseña de la base de datos.
   * @return self
   */
  public function password($password) {
    $this->pass = $password;
    return $this;
  }

  /**
   * Define el juego de caracteres (charset).
   *
   * @param string $charset Charset de conexión.
   * @return self
   */
  public function charset($charset) {
    $this->charset = $charset;
    return $this;
  }

  /**
   * Define una zona horaria específica para la conexión.
   *
   * @param string $timezone Identificador de zona horaria.
   * @return self
   */
  public function timezone($timezone) {
    $this->timezone = $timezone;
    return $this;
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: GESTIÓN DE CONEXIÓN
  // ---------------------------------------------------------------------------

  /**
   * Establece y retorna la conexión PDO según los parámetros configurados.
   *
   * @return PDO Instancia de conexión PDO.
   */
  public function get_connection() {
    if ($this->pdo !== null) {
      return $this->pdo;
    }

    $tz        = $this->timezone ?? (defined("APP_TIMEZONE") && !empty(APP_TIMEZONE) ? APP_TIMEZONE : date_default_timezone_get());
    $now       = new DateTime("now", new DateTimeZone($tz));
    $tz_offset = $now->format("P");

    $dsn     = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->name . ";charset=" . $this->charset;
    $options = [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
      $this->pdo = new PDO($dsn, $this->user, $this->pass, $options);
      $this->pdo->exec("SET time_zone = '{$tz_offset}'");
      return $this->pdo;
    } catch (PDOException $e) {
      if (defined("APP_ENV") && APP_ENV === "development") {
        die("Error de conexion a la base de datos: " . $e->getMessage());
      } else {
        die("Error interno al intentar conectar con la base de datos.");
      }
    }
  }

  /**
   * Alias de get_connection en formato camelCase.
   *
   * @return PDO Instancia de conexión PDO.
   */
  public function getConnection() {
    return $this->get_connection();
  }

  /**
   * Retorna la conexión PDO nativa de manera estática.
   *
   * @return PDO Instancia de conexión PDO activa.
   */
  public static function connect() {
    return self::get_instance()->get_connection();
  }

  /**
   * Cierra y limpia la conexión activa de PDO.
   *
   * @return void
   */
  public static function disconnect() {
    if (self::$instance !== null) {
      self::$instance->pdo = null;
      self::$instance      = null;
    }
  }
}

