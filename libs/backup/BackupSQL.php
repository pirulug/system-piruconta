<?php

/**
 * BackupSQL
 *
 * Librería PDO sin dependencias externas para inspeccionar tablas y exportar
 * respaldos completos o parciales de la base de datos MySQL en formato .sql o .sql.gz,
 * sin depender de mysqldump en el servidor.
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class BackupSQL {

  // ---------------------------------------------------------------------------
  // SECCIÓN: INSPECCIÓN DE TABLAS
  // ---------------------------------------------------------------------------

  /**
   * Obtiene el listado de tablas de la base de datos activa con filas y tamaño estimado.
   *
   * @param PDO|null $connect Conexión PDO opcional.
   * @return array Lista de objetos con name, rows, size_bytes, engine y updated.
   */
  public static function tables($connect = null) {
    if (!$connect) {
      $connect = DataBase::connect();
    }

    $query = "SHOW TABLE STATUS";
    $stmt  = $connect->prepare($query);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_OBJ);

    $result = [];
    foreach ($rows as $row) {
      $data_len  = intval($row->Data_length ?? 0);
      $index_len = intval($row->Index_length ?? 0);
      $result[] = [
        "name"       => $row->Name,
        "rows"       => intval($row->Rows ?? 0),
        "size_bytes" => $data_len + $index_len,
        "engine"     => $row->Engine ?? "InnoDB",
        "updated"    => $row->Update_time ?? $row->Create_time ?? ""
      ];
    }

    return $result;
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: GENERACIÓN DE VOLCADO SQL
  // ---------------------------------------------------------------------------

  /**
   * Genera el script SQL completo de estructura y datos para las tablas indicadas.
   *
   * @param array $selected_tables Lista de tablas a exportar (vacío = todas).
   * @param array $options Opciones: include_drop (bool), include_data (bool), batch_size (int).
   * @param PDO|null $connect Conexión PDO opcional.
   * @return string Contenido SQL generado.
   * @throws Exception Si no hay tablas válidas para exportar.
   */
  public static function dump($selected_tables = [], $options = [], $connect = null) {
    if (!$connect) {
      $connect = DataBase::connect();
    }

    $include_drop = array_key_exists("include_drop", $options) ? !empty($options["include_drop"]) : true;
    $include_data = array_key_exists("include_data", $options) ? !empty($options["include_data"]) : true;
    $batch_size   = max(1, intval($options["batch_size"] ?? 100));

    $all_tables_info = self::tables($connect);
    $valid_tables    = [];
    foreach ($all_tables_info as $info) {
      $valid_tables[] = $info["name"];
    }

    if (empty($selected_tables)) {
      $target_tables = $valid_tables;
    } else {
      $target_tables = [];
      foreach ($selected_tables as $tbl) {
        if (in_array($tbl, $valid_tables, true)) {
          $target_tables[] = $tbl;
        }
      }
    }

    if (empty($target_tables)) {
      throw new Exception("BackupSQL: no se encontraron tablas válidas para exportar.");
    }

    $db_name = defined("DB_NAME") ? DB_NAME : "database";
    $app_name = defined("APP_NAME") ? APP_NAME : "MeruStart";

    $sql  = "-- =========================================================\n";
    $sql .= "-- RESPALDO SQL: " . $db_name . "\n";
    $sql .= "-- Generado por: " . $app_name . " (BackupSQL PDO)\n";
    $sql .= "-- Fecha: " . date("Y-m-d H:i:s") . "\n";
    $sql .= "-- Tablas: " . implode(", ", $target_tables) . "\n";
    $sql .= "-- =========================================================\n\n";
    $sql .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n";
    $sql .= "SET NAMES utf8mb4;\n\n";

    foreach ($target_tables as $table) {
      $safe_table = "`" . str_replace("`", "``", $table) . "`";

      $sql .= "-- =========================================================\n";
      $sql .= "-- TABLA: " . strtoupper($table) . "\n";
      $sql .= "-- =========================================================\n";

      if ($include_drop) {
        $sql .= "DROP TABLE IF EXISTS " . $safe_table . ";\n";
      }

      $query = "SHOW CREATE TABLE " . $safe_table;
      $stmt  = $connect->prepare($query);
      $stmt->execute();
      $create_row = $stmt->fetch(PDO::FETCH_NUM);

      if ($create_row && isset($create_row[1])) {
        $sql .= $create_row[1] . ";\n\n";
      }

      if (!$include_data) {
        continue;
      }

      $query_data = "SELECT * FROM " . $safe_table;
      $stmt_data  = $connect->prepare($query_data);
      $stmt_data->execute();
      $records = $stmt_data->fetchAll(PDO::FETCH_ASSOC);

      if (empty($records)) {
        continue;
      }

      $columns = array_keys($records[0]);
      $col_list = [];
      foreach ($columns as $col) {
        $col_list[] = "`" . str_replace("`", "``", $col) . "`";
      }
      $cols_sql = implode(", ", $col_list);

      $chunks = array_chunk($records, $batch_size);
      foreach ($chunks as $chunk) {
        $value_groups = [];
        foreach ($chunk as $record) {
          $vals = [];
          foreach ($columns as $col) {
            $val = $record[$col];
            if ($val === null) {
              $vals[] = "NULL";
            } else {
              $vals[] = $connect->quote(strval($val));
            }
          }
          $value_groups[] = "(" . implode(", ", $vals) . ")";
        }

        $sql .= "INSERT INTO " . $safe_table . " (" . $cols_sql . ") VALUES\n";
        $sql .= implode(",\n", $value_groups) . ";\n\n";
      }
    }

    $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";
    return $sql;
  }

  /**
   * Guarda el respaldo en disco en formato .sql o .sql.gz.
   *
   * @param string $file_path Ruta de destino.
   * @param array $selected_tables Tablas a exportar (vacío = todas).
   * @param bool $compress True para comprimir con gzip.
   * @param array $options Opciones adicionales para dump().
   * @param PDO|null $connect Conexión PDO opcional.
   * @return string Ruta del archivo generado.
   * @throws Exception Si falla la compresión o escritura.
   */
  public static function save($file_path, $selected_tables = [], $compress = false, $options = [], $connect = null) {
    $dir = dirname($file_path);
    if (!is_dir($dir)) {
      mkdir($dir, 0755, true);
    }

    $sql = self::dump($selected_tables, $options, $connect);

    if ($compress) {
      if (!function_exists("gzencode")) {
        throw new Exception("BackupSQL: la extensión zlib no está disponible para comprimir en .gz.");
      }
      $content = gzencode($sql, 9);
    } else {
      $content = $sql;
    }

    if (file_put_contents($file_path, $content) === false) {
      throw new Exception("BackupSQL: no se pudo escribir el archivo de respaldo.");
    }

    return $file_path;
  }

  /**
   * Genera y envía el respaldo directamente al navegador para su descarga.
   *
   * @param string $filename Nombre base del archivo.
   * @param array $selected_tables Tablas a exportar (vacío = todas).
   * @param bool $compress True para descargar como .sql.gz.
   * @param array $options Opciones adicionales para dump().
   * @param PDO|null $connect Conexión PDO opcional.
   * @return void
   */
  public static function download($filename = "", $selected_tables = [], $compress = false, $options = [], $connect = null) {
    $db_name = defined("DB_NAME") ? DB_NAME : "backup";
    $base = $filename !== "" ? $filename : $db_name . "-" . date("Ymd-His");
    $base = preg_replace("/[^a-zA-Z0-9_\-\.]/", "_", $base);
    $base = preg_replace("/\.(sql\.gz|sql|gz)$/i", "", $base);

    $sql = self::dump($selected_tables, $options, $connect);

    if ($compress && function_exists("gzencode")) {
      $content   = gzencode($sql, 9);
      $full_name = $base . ".sql.gz";
      $mime      = "application/gzip";
    } else {
      $content   = $sql;
      $full_name = $base . ".sql";
      $mime      = "application/sql; charset=UTF-8";
    }

    if (ob_get_length()) {
      ob_end_clean();
    }

    header("Content-Type: " . $mime);
    header("Content-Disposition: attachment; filename=\"" . $full_name . "\"");
    header("Content-Length: " . strlen($content));
    header("Cache-Control: max-age=0");

    echo $content;
    exit();
  }
}
