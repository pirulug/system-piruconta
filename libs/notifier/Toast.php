<?php

/**
 * Toast
 *
 * Módulo especializado en el renderizado de notificaciones flotantes tipo Toast,
 * soportando tanto la librería JavaScript Toastify como el componente nativo Toast de Bootstrap 5.
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class Toast {

  // ---------------------------------------------------------------------------
  // SECCIÓN: MAPEADO DE COLORES Y ESTILOS
  // ---------------------------------------------------------------------------

  /**
   * Obtiene el color de fondo hexadecimal correspondiente al tipo de mensaje.
   *
   * @param string $type Tipo de notificación.
   * @return string Color en formato hexadecimal.
   */
  public static function getToastifyColor($type) {
    $normalized = strtolower(trim($type));
    switch ($normalized) {
      case "danger":
      case "error":
        return "#dc3545";
      case "warning":
        return "#f59e0b";
      case "info":
        return "#0ea5e9";
      case "primary":
        return "#3b82f6";
      case "dark":
        return "#1e293b";
      case "success":
      default:
        return "#10b981";
    }
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: RENDERIZADO TOAST
  // ---------------------------------------------------------------------------

  /**
   * Genera el código HTML/JS para renderizar los toasts.
   *
   * @param array $messages Listado de mensajes [['message' => '...', 'type' => '...'], ...].
   * @param array $options Opciones de configuración (driver, duration, gravity, position, close).
   * @return string Código HTML/JS generado.
   */
  public static function render($messages, $options = []) {
    if (empty($messages) || !is_array($messages)) {
      return "";
    }

    $driver = $options["driver"] ?? "toastify";

    if ($driver === "bootstrap") {
      return self::renderBootstrapToasts($messages, $options);
    }

    return self::renderToastify($messages, $options);
  }

  /**
   * Renderiza notificaciones utilizando la librería Toastify JS.
   *
   * @param array $messages Listado de mensajes.
   * @param array $options Opciones de visualización.
   * @return string Bloque JavaScript.
   */
  private static function renderToastify($messages, $options) {
    $duration = $options["duration"] ?? 3500;
    $gravity  = $options["gravity"] ?? "top";
    $position = $options["position"] ?? "right";
    $close    = array_key_exists("close", $options) ? (bool) $options["close"] : true;

    $js = "<script>\n";
    $js .= "document.addEventListener(\"DOMContentLoaded\", function() {\n";

    foreach ($messages as $msg) {
      if (!isset($msg["message"])) {
        continue;
      }

      $color = self::getToastifyColor($msg["type"] ?? "success");
      $config = [
        "text" => $msg["message"],
        "duration" => $duration,
        "gravity" => $gravity,
        "position" => $position,
        "close" => $close,
        "style" => [
          "background" => $color,
          "borderRadius" => "6px",
          "boxShadow" => "none"
        ],
        "escapeMarkup" => false
      ];

      $json_config = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      $js .= "  if (typeof Toastify === \"function\") {\n";
      $js .= "    Toastify({$json_config}).showToast();\n";
      $js .= "  }\n";
    }

    $js .= "});\n";
    $js .= "</script>\n";

    return $js;
  }

  /**
   * Renderiza notificaciones utilizando el componente Toast nativo de Bootstrap 5.
   *
   * @param array $messages Listado de mensajes.
   * @param array $options Opciones de visualización.
   * @return string Bloque HTML y JavaScript de Bootstrap Toasts.
   */
  private static function renderBootstrapToasts($messages, $options) {
    $placement = $options["placement"] ?? "top-0 end-0";

    $html = "<div class=\"toast-container position-fixed {$placement} p-3\" style=\"z-index: 1100;\">\n";

    foreach ($messages as $index => $msg) {
      if (!isset($msg["message"])) {
        continue;
      }

      $type = htmlspecialchars($msg["type"] ?? "success", ENT_QUOTES, "UTF-8");
      $text = $msg["message"];
      $toast_id = "pr_toast_" . uniqid() . "_{$index}";

      $html .= "  <div id=\"{$toast_id}\" class=\"toast align-items-center text-bg-{$type} border-0\" role=\"alert\" aria-live=\"assertive\" aria-atomic=\"true\">\n";
      $html .= "    <div class=\"d-flex\">\n";
      $html .= "      <div class=\"toast-body\">\n";
      $html .= "        {$text}\n";
      $html .= "      </div>\n";
      $html .= "      <button type=\"button\" class=\"btn-close btn-close-white me-2 m-auto\" data-bs-dismiss=\"toast\" aria-label=\"Cerrar\"></button>\n";
      $html .= "    </div>\n";
      $html .= "  </div>\n";
    }

    $html .= "</div>\n";
    $html .= "<script>\n";
    $html .= "document.addEventListener(\"DOMContentLoaded\", function() {\n";
    $html .= "  const toastElList = document.querySelectorAll('.toast');\n";
    $html .= "  toastElList.forEach(function(toastEl) {\n";
    $html .= "    const toast = new bootstrap.Toast(toastEl, { delay: " . ($options["duration"] ?? 3500) . " });\n";
    $html .= "    toast.show();\n";
    $html .= "  });\n";
    $html .= "});\n";
    $html .= "</script>\n";

    return $html;
  }

  /**
   * Imprime directamente el bloque de toasts en el documento.
   *
   * @param array $messages Listado de mensajes.
   * @param array $options Opciones de configuración.
   * @return void
   */
  public static function show($messages, $options = []) {
    echo self::render($messages, $options);
  }
}
