<?php

/**
 * SweetAlert2
 *
 * Módulo especializado en la generación y renderizado de alertas modales y toasts
 * mediante la librería JavaScript SweetAlert2.
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class SweetAlert2 {

  // ---------------------------------------------------------------------------
  // SECCIÓN: MAPEADO DE ICONOS
  // ---------------------------------------------------------------------------

  /**
   * Homologa los tipos estándar de alerta a iconos válidos de SweetAlert2.
   *
   * @param string $type Tipo de notificación (success, danger, warning, info, etc.).
   * @return string Icono homologado (success, error, warning, info, question).
   */
  public static function mapIcon($type) {
    $normalized = strtolower(trim($type));
    switch ($normalized) {
      case "danger":
      case "error":
        return "error";
      case "warning":
        return "warning";
      case "info":
      case "primary":
      case "secondary":
        return "info";
      case "question":
        return "question";
      case "success":
      default:
        return "success";
    }
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: RENDERIZADO DE ALERTAS JAVASCRIPT
  // ---------------------------------------------------------------------------

  /**
   * Genera el bloque de script JavaScript con las alertas de SweetAlert2.
   *
   * @param array $messages Listado de mensajes [['message' => '...', 'type' => '...'], ...].
   * @param array $options Opciones de personalización (toast, position, timer, etc.).
   * @return string Bloque HTML/JS generado.
   */
  public static function render($messages, $options = []) {
    if (empty($messages) || !is_array($messages)) {
      return "";
    }

    $is_toast = !empty($options["toast"]);
    $default_position = $is_toast ? "top-end" : "center";
    $position = $options["position"] ?? $default_position;
    $timer = array_key_exists("timer", $options) ? $options["timer"] : ($is_toast ? 3000 : null);
    $show_confirm = array_key_exists("showConfirmButton", $options) ? $options["showConfirmButton"] : !$is_toast;
    $progress_bar = array_key_exists("timerProgressBar", $options) ? $options["timerProgressBar"] : ($timer !== null);

    $js = "<script>\n";
    $js .= "document.addEventListener(\"DOMContentLoaded\", function() {\n";

    if ($is_toast) {
      $js .= "  const Toast = Swal.mixin({\n";
      $js .= "    toast: true,\n";
      $js .= "    position: " . json_encode($position) . ",\n";
      $js .= "    showConfirmButton: " . ($show_confirm ? "true" : "false") . ",\n";
      $js .= "    timer: " . ($timer !== null ? $timer : 3000) . ",\n";
      $js .= "    timerProgressBar: " . ($progress_bar ? "true" : "false") . ",\n";
      $js .= "    didOpen: (toast) => {\n";
      $js .= "      toast.onmouseenter = Swal.stopTimer;\n";
      $js .= "      toast.onmouseleave = Swal.resumeTimer;\n";
      $js .= "    }\n";
      $js .= "  });\n";
    }

    foreach ($messages as $msg) {
      if (!isset($msg["message"])) {
        continue;
      }

      $icon = self::mapIcon($msg["type"] ?? "success");
      $text = $msg["message"];
      $title = $msg["title"] ?? ($options["title"] ?? "");

      $config = [
        "icon" => $icon,
        "html" => $text
      ];

      if ($title !== "") {
        $config["title"] = $title;
      }

      if (!$is_toast) {
        if ($timer !== null) {
          $config["timer"] = $timer;
          $config["timerProgressBar"] = $progress_bar;
        }
        $config["showConfirmButton"] = $show_confirm;
        if (!empty($options["confirmButtonText"])) {
          $config["confirmButtonText"] = $options["confirmButtonText"];
        }
        if (!empty($options["confirmButtonColor"])) {
          $config["confirmButtonColor"] = $options["confirmButtonColor"];
        }
      }

      $json_config = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

      if ($is_toast) {
        $js .= "  Toast.fire({$json_config});\n";
      } else {
        $js .= "  Swal.fire({$json_config});\n";
      }
    }

    $js .= "});\n";
    $js .= "</script>\n";

    return $js;
  }

  /**
   * Imprime directamente el bloque de scripts de SweetAlert2 en el documento.
   *
   * @param array $messages Listado de mensajes.
   * @param array $options Opciones de visualización.
   * @return void
   */
  public static function show($messages, $options = []) {
    echo self::render($messages, $options);
  }
}
