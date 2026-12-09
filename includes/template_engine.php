<?php

// -----------------------------------------------------------------------------
// SECCIÓN: RENDERIZADO DE VISTAS PARCIALES
// -----------------------------------------------------------------------------

/**
 * Incluye y renderiza una vista parcial pasando variables opcionales.
 *
 * @param string $name Nombre o ruta relativa del parcial (ej: "head", "header", "xontrol/header").
 * @param array $data Arreglo asociativo de variables para la vista.
 * @return void
 */
function render_partial($name, $data = []) {
  if (!empty($data)) {
    extract($data);
  }

  $front_partials   = defined("PATH_FRONT") ? PATH_FRONT . "/_partials" : dirname(__DIR__) . "/front/_partials";
  $xontrol_partials = defined("PATH_XONTROL") ? PATH_XONTROL . "/_partials" : dirname(__DIR__) . "/xontrol/_partials";

  // Si se solicita parcial de xontrol o panel
  if (str_starts_with($name, "xontrol/") || str_starts_with($name, "panel/")) {
    $clean_name = substr($name, strpos($name, "/") + 1);
    $file = $xontrol_partials . "/" . $clean_name . ".php";
  } elseif (str_starts_with($name, "front/")) {
    $clean_name = substr($name, 6);
    $file = $front_partials . "/" . $clean_name . ".php";
  } else {
    // Si no tiene prefijo, buscar primero en front/_partials y luego en xontrol/_partials
    $file = $front_partials . "/" . $name . ".php";
    if (!file_exists($file)) {
      $file = $xontrol_partials . "/" . $name . ".php";
    }
  }

  if (file_exists($file)) {
    require $file;
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: GESTIÓN DE SCRIPTS EN EL FOOTER
// -----------------------------------------------------------------------------

/**
 * Almacena o recupera la colección de scripts registrados para el footer.
 *
 * @param string|null $script Bloque o etiqueta de script a registrar.
 * @return array Lista de scripts registrados.
 */
function app_scripts($script = null) {
  static $scripts = [];

  if ($script !== null) {
    $scripts[] = $script;
  }

  return $scripts;
}

/**
 * Inicia la captura en buffer de un bloque de scripts para el footer.
 *
 * @return void
 */
function script_start() {
  ob_start();
}

/**
 * Finaliza la captura del bloque y lo almacena para el footer.
 *
 * @return void
 */
function script_end() {
  $content = ob_get_clean();
  if ($content !== false && trim($content) !== "") {
    app_scripts($content);
  }
}

/**
 * Renderiza todos los scripts acumulados en el footer.
 *
 * @return void
 */
function render_scripts() {
  $scripts = app_scripts();
  if (!empty($scripts)) {
    foreach ($scripts as $script) {
      echo $script . "\n";
    }
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: GESTIÓN DE ESTILOS EN EL HEADER
// -----------------------------------------------------------------------------

/**
 * Almacena o recupera la colección de estilos registrados para el header.
 *
 * @param string|null $style Bloque o enlace de estilos CSS a registrar.
 * @return array Lista de estilos registrados.
 */
function app_styles($style = null) {
  static $styles = [];

  if ($style !== null) {
    $styles[] = $style;
  }

  return $styles;
}

/**
 * Inicia la captura en buffer de un bloque de estilos para el header.
 *
 * @return void
 */
function style_start() {
  ob_start();
}

/**
 * Finaliza la captura del bloque y lo almacena para el header.
 *
 * @return void
 */
function style_end() {
  $content = ob_get_clean();
  if ($content !== false && trim($content) !== "") {
    app_styles($content);
  }
}

/**
 * Renderiza todos los estilos acumulados en el header.
 *
 * @return void
 */
function render_styles() {
  $styles = app_styles();
  if (!empty($styles)) {
    foreach ($styles as $style) {
      echo $style . "\n";
    }
  }
}
