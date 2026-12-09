<?php

/**
 * Bootstrap
 *
 * Módulo especializado en la generación y renderizado de alertas de Bootstrap 5.
 * Procesa mensajes individuales o agrupados por tipo (success, danger, warning, info, etc.).
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class Bootstrap {

  // ---------------------------------------------------------------------------
  // SECCIÓN: RENDERIZADO DE ALERTAS
  // ---------------------------------------------------------------------------

  /**
   * Genera el código HTML para las alertas de Bootstrap a partir de un listado de mensajes.
   *
   * @param array $messages Arreglo de mensajes [['message' => '...', 'type' => '...'], ...].
   * @return string Código HTML generado.
   */
  public static function render($messages) {
    if (empty($messages) || !is_array($messages)) {
      return "";
    }

    $grouped = [];
    foreach ($messages as $msg) {
      if (isset($msg["type"], $msg["message"])) {
        $grouped[$msg["type"]][] = $msg["message"];
      }
    }

    $html = "";
    foreach ($grouped as $type => $items) {
      $alert_type = htmlspecialchars($type, ENT_QUOTES, "UTF-8");
      $html .= "<div class=\"alert alert-{$alert_type} alert-dismissible fade show\" role=\"alert\">\n";

      if (count($items) === 1) {
        $html .= "  <span>" . $items[0] . "</span>\n";
      } else {
        $html .= "  <ul class=\"mb-0\">\n";
        foreach ($items as $item) {
          $html .= "    <li>" . $item . "</li>\n";
        }
        $html .= "  </ul>\n";
      }

      $html .= "  <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\" aria-label=\"Cerrar\"></button>\n";
      $html .= "</div>\n";
    }

    return $html;
  }

  /**
   * Imprime directamente en pantalla las alertas generadas.
   *
   * @param array $messages Arreglo de mensajes.
   * @return void
   */
  public static function show($messages) {
    echo self::render($messages);
  }
}
