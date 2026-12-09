<?php

/**
 * Validator
 *
 * Librería reutilizable para validación de formularios campo por campo con reglas
 * expresivas (required, email, min, max, numeric, integer, min_val, max_val, url,
 * alpha_dash, in, confirmed, same, regex, unique en BD) lista para Bootstrap 5.
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class Validator {

  private $data = [];
  private $rules = [];
  private $labels = [];
  private $custom_messages = [];
  private $errors = [];

  /**
   * Constructor interno: recibe datos, reglas, etiquetas y mensajes personalizados.
   *
   * @param array $data Arreglo de datos a validar (ej. $_POST).
   * @param array $rules Reglas por campo (ej. ['email' => 'required|email']).
   * @param array $labels Nombres legibles por campo para mensajes de error.
   * @param array $custom_messages Mensajes personalizados por 'campo.regla'.
   */
  public function __construct($data, $rules, $labels = [], $custom_messages = []) {
    $this->data            = is_array($data) ? $data : [];
    $this->rules           = is_array($rules) ? $rules : [];
    $this->labels          = is_array($labels) ? $labels : [];
    $this->custom_messages = is_array($custom_messages) ? $custom_messages : [];
    $this->run();
  }

  /**
   * Fábrica estática para crear y ejecutar una validación en una sola línea.
   *
   * @param array $data Datos de entrada.
   * @param array $rules Reglas de validación.
   * @param array $labels Etiquetas legibles opcionales.
   * @param array $custom_messages Mensajes personalizados opcionales.
   * @return Validator
   */
  public static function make($data, $rules, $labels = [], $custom_messages = []) {
    return new self($data, $rules, $labels, $custom_messages);
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: CONSULTA DE RESULTADOS Y HELPERS BOOTSTRAP 5
  // ---------------------------------------------------------------------------

  /**
   * Indica si la validación falló en al menos un campo.
   *
   * @return bool
   */
  public function fails() {
    return !empty($this->errors);
  }

  /**
   * Indica si todos los campos cumplieron sus reglas.
   *
   * @return bool
   */
  public function passes() {
    return empty($this->errors);
  }

  /**
   * Devuelve el mapa completo de errores ['campo' => 'mensaje'].
   *
   * @return array
   */
  public function errors() {
    return $this->errors;
  }

  /**
   * Comprueba si un campo específico tiene error.
   *
   * @param string $field Nombre del campo.
   * @return bool
   */
  public function hasError($field) {
    return isset($this->errors[$field]);
  }

  /**
   * Obtiene el mensaje de error de un campo específico o cadena vacía.
   *
   * @param string $field Nombre del campo.
   * @return string
   */
  public function first($field) {
    return $this->errors[$field] ?? "";
  }

  /**
   * Devuelve la clase CSS 'is-invalid' si el campo tiene error.
   *
   * @param string $field Nombre del campo.
   * @return string
   */
  public function invalidClass($field) {
    return isset($this->errors[$field]) ? "is-invalid" : "";
  }

  /**
   * Devuelve el bloque HTML .invalid-feedback de Bootstrap 5 si el campo tiene error.
   *
   * @param string $field Nombre del campo.
   * @return string
   */
  public function feedback($field) {
    if (!isset($this->errors[$field])) {
      return "";
    }
    return "<div class=\"invalid-feedback\">" . $this->errors[$field] . "</div>";
  }

  /**
   * Devuelve únicamente los datos de los campos declarados en las reglas.
   *
   * @return array
   */
  public function validated() {
    $result = [];
    foreach (array_keys($this->rules) as $field) {
      $result[$field] = $this->data[$field] ?? null;
    }
    return $result;
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: MOTOR DE VALIDACIÓN
  // ---------------------------------------------------------------------------

  /**
   * Ejecuta todas las reglas configuradas campo por campo.
   *
   * @return void
   */
  private function run() {
    foreach ($this->rules as $field => $rule_spec) {
      $rule_list = is_array($rule_spec) ? $rule_spec : explode("|", strval($rule_spec));
      $raw_value = $this->data[$field] ?? "";
      $value     = is_string($raw_value) ? trim($raw_value) : $raw_value;
      $is_empty  = $value === "" || $value === null || (is_array($value) && empty($value));

      foreach ($rule_list as $rule_item) {
        $rule_item = trim(strval($rule_item));
        if ($rule_item === "") {
          continue;
        }

        $parts = explode(":", $rule_item, 2);
        $rule  = strtolower(trim($parts[0]));
        $param = isset($parts[1]) ? trim($parts[1]) : null;

        if ($rule === "required") {
          if ($is_empty) {
            $this->addError($field, "required", "El campo :label es obligatorio.");
            break;
          }
          continue;
        }

        // Si el campo está vacío y no es obligatorio, omitir reglas secundarias
        if ($is_empty) {
          continue;
        }

        if (!$this->checkRule($field, $value, $rule, $param)) {
          break;
        }
      }
    }
  }

  /**
   * Evalúa una regla individual sobre el valor del campo.
   *
   * @param string $field Nombre del campo.
   * @param mixed $value Valor del campo.
   * @param string $rule Nombre de la regla.
   * @param string|null $param Parámetro de la regla.
   * @return bool True si pasa la regla, false si falla.
   */
  private function checkRule($field, $value, $rule, $param) {
    $str_val = strval($value);

    if ($rule === "email") {
      if (!filter_var($str_val, FILTER_VALIDATE_EMAIL)) {
        $this->addError($field, "email", "El campo :label debe ser un correo electrónico válido.");
        return false;
      }
      return true;
    }

    if ($rule === "min") {
      $min = intval($param);
      if (mb_strlen($str_val, "UTF-8") < $min) {
        $this->addError($field, "min", "El campo :label debe tener al menos " . $min . " caracteres.");
        return false;
      }
      return true;
    }

    if ($rule === "max") {
      $max = intval($param);
      if (mb_strlen($str_val, "UTF-8") > $max) {
        $this->addError($field, "max", "El campo :label no puede exceder los " . $max . " caracteres.");
        return false;
      }
      return true;
    }

    if ($rule === "numeric") {
      if (!is_numeric($str_val)) {
        $this->addError($field, "numeric", "El campo :label debe ser un valor numérico.");
        return false;
      }
      return true;
    }

    if ($rule === "integer") {
      if (filter_var($str_val, FILTER_VALIDATE_INT) === false) {
        $this->addError($field, "integer", "El campo :label debe ser un número entero.");
        return false;
      }
      return true;
    }

    if ($rule === "min_val") {
      if (!is_numeric($str_val) || floatval($str_val) < floatval($param)) {
        $this->addError($field, "min_val", "El campo :label debe ser mayor o igual a " . $param . ".");
        return false;
      }
      return true;
    }

    if ($rule === "max_val") {
      if (!is_numeric($str_val) || floatval($str_val) > floatval($param)) {
        $this->addError($field, "max_val", "El campo :label debe ser menor o igual a " . $param . ".");
        return false;
      }
      return true;
    }

    if ($rule === "url") {
      if (!filter_var($str_val, FILTER_VALIDATE_URL)) {
        $this->addError($field, "url", "El campo :label debe ser una URL válida.");
        return false;
      }
      return true;
    }

    if ($rule === "alpha_dash") {
      if (!preg_match("/^[a-zA-Z0-9_\-]+$/", $str_val)) {
        $this->addError($field, "alpha_dash", "El campo :label solo permite letras, números, guiones y guion bajo.");
        return false;
      }
      return true;
    }

    if ($rule === "in") {
      $allowed = array_map("trim", explode(",", strval($param)));
      if (!in_array($str_val, $allowed, true)) {
        $this->addError($field, "in", "El valor seleccionado en :label no es válido.");
        return false;
      }
      return true;
    }

    if ($rule === "confirmed") {
      $confirm_val = $this->data[$field . "_confirmation"] ?? ($this->data[$field . "_confirm"] ?? "");
      if ($str_val !== trim(strval($confirm_val))) {
        $this->addError($field, "confirmed", "La confirmación del campo :label no coincide.");
        return false;
      }
      return true;
    }

    if ($rule === "same") {
      $other_val = trim(strval($this->data[$param] ?? ""));
      if ($str_val !== $other_val) {
        $other_label = $this->labels[$param] ?? $param;
        $this->addError($field, "same", "El campo :label debe coincidir con " . $other_label . ".");
        return false;
      }
      return true;
    }

    if ($rule === "regex") {
      if (@preg_match($param, $str_val) !== 1) {
        $this->addError($field, "regex", "El formato del campo :label no es válido.");
        return false;
      }
      return true;
    }

    if ($rule === "unique") {
      return $this->checkUnique($field, $str_val, $param);
    }

    return true;
  }

  /**
   * Comprueba unicidad en base de datos: unique:tabla,columna[,id_ignorar,columna_id].
   *
   * @param string $field Nombre del campo.
   * @param string $value Valor a buscar.
   * @param string $param Parámetros separados por coma.
   * @return bool True si el valor es único, false si ya existe.
   */
  private function checkUnique($field, $value, $param) {
    $parts     = array_map("trim", explode(",", strval($param)));
    $table     = $parts[0] ?? "";
    $column    = $parts[1] ?? $field;
    $ignore_id = $parts[2] ?? null;
    $id_column = $parts[3] ?? "id";

    if (!preg_match("/^[a-zA-Z0-9_]+$/", $table) || !preg_match("/^[a-zA-Z0-9_]+$/", $column) || !preg_match("/^[a-zA-Z0-9_]+$/", $id_column)) {
      return true;
    }

    $connect = DataBase::connect();
    if (!$connect) {
      return true;
    }

    if ($ignore_id !== null && $ignore_id !== "") {
      $query = "SELECT COUNT(*) as total FROM `{$table}` WHERE `{$column}` = :val AND `{$id_column}` != :ignore_id";
      $stmt  = $connect->prepare($query);
      $stmt->bindParam(":val", $value);
      $stmt->bindParam(":ignore_id", $ignore_id);
    } else {
      $query = "SELECT COUNT(*) as total FROM `{$table}` WHERE `{$column}` = :val";
      $stmt  = $connect->prepare($query);
      $stmt->bindParam(":val", $value);
    }

    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_OBJ);

    if ($row && intval($row->total) > 0) {
      $this->addError($field, "unique", "El valor de :label ya se encuentra registrado.");
      return false;
    }

    return true;
  }

  /**
   * Registra el mensaje de error para un campo respetando etiquetas y mensajes personalizados.
   *
   * @param string $field Nombre del campo.
   * @param string $rule Regla que falló.
   * @param string $default_message Plantilla de mensaje por defecto.
   * @return void
   */
  private function addError($field, $rule, $default_message) {
    $label = $this->labels[$field] ?? str_replace("_", " ", $field);
    $key   = $field . "." . $rule;
    $msg   = $this->custom_messages[$key] ?? $default_message;

    $this->errors[$field] = str_replace(":label", $label, $msg);
  }
}
