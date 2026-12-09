<?php

// -----------------------------------------------------------------------------
// SECCIÓN: CLASE HELPER PARA ESTADO ACTIVO DEL SIDEBAR
// -----------------------------------------------------------------------------

class Sidebar {

  /**
   * Obtiene la URI de la petición actual.
   *
   * @return string URI actual del servidor.
   */
  public static function current_uri() {
    return $_SERVER["REQUEST_URI"] ?? "";
  }

  /**
   * Obtiene el nombre del archivo de script actual.
   *
   * @return string Nombre base del script (ej: "dashboard.php").
   */
  public static function current_script() {
    return basename($_SERVER["SCRIPT_NAME"] ?? "");
  }

  /**
   * Evalúa si la URL o script actual coincide con una o más rutas especificadas.
   *
   * @param array|string $paths Rutas o palabras clave a evaluar.
   * @param array|string $exclude_paths Rutas a excluir de la coincidencia.
   * @return bool True si coincide con la ruta activa, false de lo contrario.
   */
  public static function check($paths, $exclude_paths = []) {
    $uri    = self::current_uri();
    $script = self::current_script();

    if (is_string($paths)) {
      $paths = [$paths];
    }
    if (is_string($exclude_paths)) {
      $exclude_paths = [$exclude_paths];
    }

    // Descartar si coincide con alguna ruta excluida
    foreach ($exclude_paths as $exclude) {
      if (!empty($exclude) && str_contains($uri, $exclude)) {
        return false;
      }
    }

    // Comprobar coincidencia en script o en la URI
    foreach ($paths as $path) {
      if (empty($path)) {
        continue;
      }
      if ($script === $path || str_contains($uri, $path)) {
        return true;
      }
    }

    return false;
  }

  /**
   * Devuelve la clase CSS de elemento activo si la ruta coincide.
   *
   * @param array|string $paths Rutas o palabras clave a evaluar.
   * @param array|string $exclude_paths Rutas a excluir.
   * @param string $active_class Nombre de la clase CSS activa (default: "active").
   * @return string Clase CSS ("active") o cadena vacía.
   */
  public static function active($paths, $exclude_paths = [], $active_class = "active") {
    return self::check($paths, $exclude_paths) ? $active_class : "";
  }

  /**
   * Devuelve la clase 'collapsed' si el grupo no coincide con la ruta actual.
   *
   * @param array|string $paths Rutas o palabras clave del grupo.
   * @return string Cadena vacía si está activo o "collapsed" si no lo está.
   */
  public static function collapsed($paths) {
    return self::check($paths) ? "" : "collapsed";
  }

  /**
   * Devuelve la clase 'show' para desplegar submenús si el grupo está activo.
   *
   * @param array|string $paths Rutas o palabras clave del grupo.
   * @param string $show_class Clase CSS cuando está abierto (default: "show").
   * @return string Clase "show" o cadena vacía.
   */
  public static function show($paths, $show_class = "show") {
    return self::check($paths) ? $show_class : "";
  }

  /**
   * Devuelve 'true' o 'false' para el atributo aria-expanded.
   *
   * @param array|string $paths Rutas o palabras clave del grupo.
   * @return string "true" o "false".
   */
  public static function aria_expanded($paths) {
    return self::check($paths) ? "true" : "false";
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: FUNCIONES HELPER GLOBALES
// -----------------------------------------------------------------------------

/**
 * Devuelve la clase active si la ruta actual coincide con los patrones.
 *
 * @param array|string $paths Rutas a evaluar.
 * @param array|string $exclude_paths Rutas a excluir.
 * @return string
 */
function sidebar_active($paths, $exclude_paths = []) {
  return Sidebar::active($paths, $exclude_paths);
}

/**
 * Devuelve la clase collapsed si el grupo no está activo.
 *
 * @param array|string $paths Rutas a evaluar.
 * @return string
 */
function sidebar_collapsed($paths) {
  return Sidebar::collapsed($paths);
}

/**
 * Devuelve la clase show si el grupo está activo.
 *
 * @param array|string $paths Rutas a evaluar.
 * @return string
 */
function sidebar_show($paths) {
  return Sidebar::show($paths);
}