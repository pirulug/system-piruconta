<?php

require_once __DIR__ . "/Bootstrap.php";
require_once __DIR__ . "/SweetAlert2.php";
require_once __DIR__ . "/Toast.php";
require_once __DIR__ . "/Channel.php";

/**
 * Notifier
 *
 * Fachada estática y orquestador central del sistema de notificaciones flash basado en sesiones.
 * Expone atajos directos para alertas Bootstrap y canales fluidos para Bootstrap, Toast y SweetAlert2,
 * manteniendo retrocompatibilidad con Notifier::getInstance().
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class Notifier {

  private static $instance = null;

  /**
   * Constructor: asegura la inicialización de sesión para persistencia de mensajes.
   */
  public function __construct() {
    self::ensureSession();
    self::$instance = $this;
  }

  /**
   * Garantiza que la sesión de PHP esté iniciada antes de leer o escribir notificaciones.
   *
   * @return void
   */
  public static function ensureSession() {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }
  }

  /**
   * Obtiene la instancia compartida (retrocompatibilidad con versiones previas).
   *
   * @return Notifier
   */
  public static function getInstance() {
    if (self::$instance === null) {
      self::$instance = new self();
    }
    return self::$instance;
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: CANALES DE SALIDA
  // ---------------------------------------------------------------------------

  /**
   * Retorna el canal de alertas de Bootstrap 5.
   *
   * @return NotifierChannel
   */
  public static function bootstrap() {
    return new NotifierChannel("bootstrap");
  }

  /**
   * Retorna el canal de notificaciones flotantes Toast (Toastify / Bootstrap Toast).
   *
   * @return NotifierChannel
   */
  public static function toast() {
    return new NotifierChannel("toast");
  }

  /**
   * Retorna el canal de modales y alertas SweetAlert2 (alias corto).
   *
   * @return NotifierChannel
   */
  public static function swal() {
    return new NotifierChannel("sweetalert");
  }

  /**
   * Retorna el canal de modales y alertas SweetAlert2.
   *
   * @return NotifierChannel
   */
  public static function sweetalert() {
    return self::swal();
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: ATAJOS DIRECTOS (CANAL BOOTSTRAP POR DEFECTO)
  // ---------------------------------------------------------------------------

  /**
   * Encola una notificación de éxito en el canal Bootstrap.
   *
   * @param string $message Mensaje a mostrar.
   * @param string $title Título opcional.
   * @return NotifierChannel
   */
  public static function success($message, $title = "") {
    return self::bootstrap()->success($message, $title);
  }

  /**
   * Encola una notificación de peligro o error en el canal Bootstrap.
   *
   * @param string $message Mensaje a mostrar.
   * @param string $title Título opcional.
   * @return NotifierChannel
   */
  public static function danger($message, $title = "") {
    return self::bootstrap()->danger($message, $title);
  }

  /**
   * Alias de danger() en el canal Bootstrap.
   *
   * @param string $message Mensaje a mostrar.
   * @param string $title Título opcional.
   * @return NotifierChannel
   */
  public static function error($message, $title = "") {
    return self::bootstrap()->danger($message, $title);
  }

  /**
   * Encola una notificación de advertencia en el canal Bootstrap.
   *
   * @param string $message Mensaje a mostrar.
   * @param string $title Título opcional.
   * @return NotifierChannel
   */
  public static function warning($message, $title = "") {
    return self::bootstrap()->warning($message, $title);
  }

  /**
   * Encola una notificación informativa en el canal Bootstrap.
   *
   * @param string $message Mensaje a mostrar.
   * @param string $title Título opcional.
   * @return NotifierChannel
   */
  public static function info($message, $title = "") {
    return self::bootstrap()->info($message, $title);
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: CONSULTA Y LIMPIEZA
  // ---------------------------------------------------------------------------

  /**
   * Comprueba si existen notificaciones pendientes en un canal o en cualquiera de ellos.
   *
   * @param string|null $channel Canal específico (bootstrap, toast, sweetalert, swal) o null para todos.
   * @return bool
   */
  public static function any($channel = null) {
    self::ensureSession();

    if ($channel !== null) {
      $target = $channel === "swal" ? "sweetalert" : $channel;
      return !empty($_SESSION[$target]);
    }

    return !empty($_SESSION["bootstrap"])
      || !empty($_SESSION["toast"])
      || !empty($_SESSION["sweetalert"]);
  }

  /**
   * Obtiene los mensajes encolados sin eliminarlos de la sesión.
   *
   * @param string|null $channel Canal específico o null para todos.
   * @return array
   */
  public static function getMessages($channel = null) {
    self::ensureSession();

    if ($channel !== null) {
      $target = $channel === "swal" ? "sweetalert" : $channel;
      return $_SESSION[$target] ?? [];
    }

    return [
      "bootstrap"  => $_SESSION["bootstrap"] ?? [],
      "sweetalert" => $_SESSION["sweetalert"] ?? [],
      "toast"      => $_SESSION["toast"] ?? []
    ];
  }

  /**
   * Limpia las notificaciones pendientes de un canal específico o de todos los canales.
   *
   * @param string|null $channel Canal específico o null para limpiar todos.
   * @return void
   */
  public static function clear($channel = null) {
    self::ensureSession();

    if ($channel !== null) {
      $target = $channel === "swal" ? "sweetalert" : $channel;
      unset($_SESSION[$target]);
      return;
    }

    unset($_SESSION["bootstrap"], $_SESSION["sweetalert"], $_SESSION["toast"]);
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: RENDERIZADO DE VISTAS
  // ---------------------------------------------------------------------------

  /**
   * Renderiza e imprime las alertas de Bootstrap acumuladas y limpia la cola.
   *
   * @return void
   */
  public static function showBootstrap() {
    self::bootstrap()->show();
  }

  /**
   * Renderiza e imprime los Toasts acumulados y limpia la cola.
   *
   * @param array $options Opciones de personalización para el Toast.
   * @return void
   */
  public static function showToasts($options = []) {
    self::toast()->show($options);
  }

  /**
   * Renderiza e imprime las alertas SweetAlert2 acumuladas y limpia la cola.
   *
   * @param array $options Opciones de configuración para SweetAlert2.
   * @return void
   */
  public static function showSweetAlerts($options = []) {
    self::swal()->show($options);
  }

  /**
   * Renderiza todos los canales que tengan mensajes pendientes.
   *
   * @param array $options Opciones globales para componentes JS.
   * @return void
   */
  public static function showAll($options = []) {
    self::showBootstrap();
    self::showSweetAlerts($options["sweetalert"] ?? []);
    self::showToasts($options["toast"] ?? []);
  }
}
