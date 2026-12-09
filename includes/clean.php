<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INSTANCIA COMPARTIDA DE ANTIXSS
// -----------------------------------------------------------------------------

/**
 * Obtiene la instancia compartida de la clase AntiXSS.
 *
 * @return AntiXSS Instancia de AntiXSS.
 */
function antixss() {
  static $instance = null;

  if ($instance === null) {
    if (file_exists(PATH_ROOT . "/libs/AntiXSS.php")) {
      require_once PATH_ROOT . "/libs/AntiXSS.php";
    }
    $instance = new AntiXSS();
  }

  return $instance;
}

// -----------------------------------------------------------------------------
// SECCIÓN: FUNCIONES DE SANITIZACIÓN Y LIMPIEZA
// -----------------------------------------------------------------------------

/**
 * Limpia y sanitiza una cadena o un arreglo recursivamente contra ataques XSS.
 *
 * @param mixed $data Cadena o arreglo de datos a limpiar.
 * @param bool $escape Si es true, aplica escape HTML al final.
 * @return mixed Datos sanitizados.
 */
function clean($data, $escape = false) {
  if (is_array($data)) {
    return clean_array($data, $escape);
  }

  if (!is_string($data)) {
    return $data;
  }

  return antixss()->clean($data, $escape);
}

/**
 * Limpia una entrada de texto plano (inputs simples) eliminando etiquetas, scripts y espacios extra.
 *
 * @param string $input Texto a limpiar.
 * @return string Texto sanitizado y recortado.
 */
function clean_input($input) {
  if (!is_string($input)) {
    return "";
  }

  return antixss()->clean($input, false);
}

/**
 * Limpia un área de texto (textarea) manteniendo saltos de línea y eliminando contenido malicioso.
 *
 * @param string $textarea Contenido del textarea.
 * @return string Texto limpio.
 */
function clean_textarea($textarea) {
  if (!is_string($textarea)) {
    return "";
  }

  $cleaned = antixss()->clean($textarea, false);
  return trim($cleaned);
}

/**
 * Sanitiza y normaliza una dirección de correo electrónico.
 *
 * @param string $email Correo a limpiar.
 * @return string Correo sanitizado o cadena vacía.
 */
function clean_email($email) {
  if (!is_string($email)) {
    return "";
  }

  $email = trim($email);
  return filter_var($email, FILTER_SANITIZE_EMAIL) ?: "";
}

/**
 * Sanitiza contenido HTML enriquecido (WYSIWYG) permitiendo únicamente etiquetas seguras.
 *
 * @param string $html Contenido HTML crudo.
 * @param string|null $allowed_tags Etiquetas HTML permitidas (opcional).
 * @return string HTML sanitizado.
 */
function clean_html($html, $allowed_tags = null) {
  if (!is_string($html)) {
    return "";
  }

  if ($allowed_tags !== null) {
    return antixss()->cleanHtml($html, $allowed_tags);
  }

  return antixss()->cleanHtml($html);
}

/**
 * Limpia recursivamente todos los elementos de un arreglo.
 *
 * @param array $data Arreglo con datos a limpiar.
 * @param bool $escape Si es true, aplica escape HTML.
 * @return array Arreglo sanitizado.
 */
function clean_array($data, $escape = false) {
  if (!is_array($data)) {
    return [];
  }

  return antixss()->cleanArray($data, $escape);
}