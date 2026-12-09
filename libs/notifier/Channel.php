<?php

/**
 * NotifierChannel
 *
 * Representa un canal específico de notificaciones flash (bootstrap, toast o sweetalert).
 * Encapsula el encolado, consulta, limpieza y renderizado sin compartir estado mutable global.
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class NotifierChannel {

  private $channel;
  private $pending_message = "";
  private $pending_type = "success";
  private $pending_title = "";

  /**
   * Inicializa el canal indicado asegurando sesión activa.
   *
   * @param string $channel Nombre del canal (bootstrap, toast, sweetalert).
   */
  public function __construct($channel) {
    Notifier::ensureSession();
    $this->channel = $channel;
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: ENCOLADO DE MENSAJES
  // ---------------------------------------------------------------------------

  /**
   * Define el texto del mensaje para encadenamiento fluido con add().
   *
   * @param string $message Texto o contenido HTML.
   * @return NotifierChannel
   */
  public function message($message) {
    $this->pending_message = $message;
    return $this;
  }

  /**
   * Define el título opcional para encadenamiento fluido con add().
   *
   * @param string $title Título de la notificación.
   * @return NotifierChannel
   */
  public function title($title) {
    $this->pending_title = $title;
    return $this;
  }

  /**
   * Encola una notificación de éxito.
   *
   * @param string|null $message Mensaje a mostrar (null para modo fluido con add()).
   * @param string $title Título opcional (usado en SweetAlert2).
   * @return NotifierChannel
   */
  public function success($message = null, $title = "") {
    return $this->handleType("success", $message, $title);
  }

  /**
   * Encola una notificación de peligro o error.
   *
   * @param string|null $message Mensaje a mostrar (null para modo fluido con add()).
   * @param string $title Título opcional (usado en SweetAlert2).
   * @return NotifierChannel
   */
  public function danger($message = null, $title = "") {
    return $this->handleType("danger", $message, $title);
  }

  /**
   * Alias semántico de danger() para notificaciones de error.
   *
   * @param string|null $message Mensaje a mostrar (null para modo fluido con add()).
   * @param string $title Título opcional (usado en SweetAlert2).
   * @return NotifierChannel
   */
  public function error($message = null, $title = "") {
    return $this->handleType("danger", $message, $title);
  }

  /**
   * Encola una notificación de advertencia.
   *
   * @param string|null $message Mensaje a mostrar (null para modo fluido con add()).
   * @param string $title Título opcional (usado en SweetAlert2).
   * @return NotifierChannel
   */
  public function warning($message = null, $title = "") {
    return $this->handleType("warning", $message, $title);
  }

  /**
   * Encola una notificación informativa.
   *
   * @param string|null $message Mensaje a mostrar (null para modo fluido con add()).
   * @param string $title Título opcional (usado en SweetAlert2).
   * @return NotifierChannel
   */
  public function info($message = null, $title = "") {
    return $this->handleType("info", $message, $title);
  }

  /**
   * Persiste en sesión el mensaje configurado mediante la API fluida.
   *
   * @return NotifierChannel
   * @throws Exception Si el mensaje se encuentra vacío.
   */
  public function add() {
    if ($this->pending_message === "") {
      throw new Exception("Notifier: mensaje requerido.");
    }

    $this->push($this->pending_type, $this->pending_message, $this->pending_title);
    $this->pending_message = "";
    $this->pending_type = "success";
    $this->pending_title = "";

    return $this;
  }

  /**
   * Registra directamente una notificación en la cola de sesión del canal.
   *
   * @param string $type Tipo de notificación (success, danger, warning, info).
   * @param string $message Texto o HTML del mensaje.
   * @param string $title Título opcional.
   * @return NotifierChannel
   * @throws Exception Si el mensaje se encuentra vacío.
   */
  public function push($type, $message, $title = "") {
    if ($message === "" || $message === null) {
      throw new Exception("Notifier: mensaje requerido.");
    }

    $normalized_type = $this->normalizeType($type);
    $item = [
      "message" => $message,
      "type"    => $normalized_type
    ];

    if ($title !== "" && $title !== null) {
      $item["title"] = $title;
    }

    $_SESSION[$this->channel][] = $item;
    return $this;
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: CONSULTA, LIMPIEZA Y RENDERIZADO
  // ---------------------------------------------------------------------------

  /**
   * Comprueba si existen notificaciones pendientes en este canal.
   *
   * @param string|null $type Tipo opcional para filtrar (success, danger, warning, info).
   * @return bool
   */
  public function any($type = null) {
    if (empty($_SESSION[$this->channel])) {
      return false;
    }

    if ($type === null) {
      return true;
    }

    $target = $this->normalizeType($type);
    foreach ($_SESSION[$this->channel] as $msg) {
      if (isset($msg["type"]) && $msg["type"] === $target) {
        return true;
      }
    }

    return false;
  }

  /**
   * Devuelve las notificaciones encoladas en este canal sin eliminarlas.
   *
   * @return array
   */
  public function all() {
    return $_SESSION[$this->channel] ?? [];
  }

  /**
   * Limpia todas las notificaciones pendientes de este canal.
   *
   * @return NotifierChannel
   */
  public function clear() {
    unset($_SESSION[$this->channel]);
    return $this;
  }

  /**
   * Renderiza e imprime las notificaciones del canal y vacía su cola.
   *
   * @param array $options Opciones de personalización para el driver.
   * @return void
   */
  public function show($options = []) {
    if (empty($_SESSION[$this->channel])) {
      return;
    }

    $messages = $_SESSION[$this->channel];
    unset($_SESSION[$this->channel]);

    if ($this->channel === "toast") {
      Toast::show($messages, $options);
      return;
    }

    if ($this->channel === "sweetalert") {
      SweetAlert2::show($messages, $options);
      return;
    }

    Bootstrap::show($messages);
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: UTILIDADES INTERNAS
  // ---------------------------------------------------------------------------

  /**
   * Procesa el tipo de alerta para modo directo o fluido.
   *
   * @param string $type Tipo de alerta.
   * @param string|null $message Mensaje opcional.
   * @param string $title Título opcional.
   * @return NotifierChannel
   */
  private function handleType($type, $message, $title) {
    if ($message !== null) {
      return $this->push($type, $message, $title);
    }

    $this->pending_type = $this->normalizeType($type);
    if ($title !== "") {
      $this->pending_title = $title;
    }

    return $this;
  }

  /**
   * Homologa alias de tipos para compatibilidad entre canales (ej. error -> danger).
   *
   * @param string $type Tipo recibido.
   * @return string
   */
  private function normalizeType($type) {
    $normalized = strtolower(trim($type));
    if ($normalized === "error") {
      return "danger";
    }
    return $normalized;
  }
}
