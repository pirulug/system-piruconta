<?php

/**
 * Spreadsheet
 *
 * Librería ligera sin dependencias externas para leer, generar y descargar
 * archivos CSV y Excel (.xlsx) en PHP nativo mediante ZipArchive y SimpleXML.
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class Spreadsheet {

  // ---------------------------------------------------------------------------
  // SECCIÓN: LECTURA UNIFICADA
  // ---------------------------------------------------------------------------

  /**
   * Lee un archivo CSV o Excel (.xlsx) detectando automáticamente su formato.
   *
   * @param string $file_path Ruta absoluta del archivo a leer.
   * @param bool $has_header Indica si la primera fila contiene encabezados.
   * @param string|null $delimiter Delimitador CSV opcional (null para detección automática).
   * @param string $original_name Nombre original del archivo para detectar extensión en subidas temporales.
   * @return array Estructura ['format', 'headers', 'rows', 'total'].
   * @throws Exception Si el archivo no existe o el formato no es soportado.
   */
  public static function read($file_path, $has_header = true, $delimiter = null, $original_name = "") {
    if (!file_exists($file_path) || !is_readable($file_path)) {
      throw new Exception("Spreadsheet: el archivo no existe o no se puede leer.");
    }

    $name_for_ext = $original_name !== "" ? $original_name : $file_path;
    $ext = strtolower(pathinfo($name_for_ext, PATHINFO_EXTENSION));

    if ($ext === "xlsx" || self::isZipSignature($file_path)) {
      return self::readXlsx($file_path, $has_header);
    }

    if ($ext === "csv" || $ext === "txt" || $ext === "") {
      return self::readCsv($file_path, $has_header, $delimiter);
    }

    throw new Exception("Spreadsheet: formato no soportado (." . $ext . "). Usa archivos .xlsx o .csv.");
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: MANEJO DE ARCHIVOS CSV
  // ---------------------------------------------------------------------------

  /**
   * Lee un archivo CSV con soporte UTF-8 BOM y detección automática de delimitador.
   *
   * @param string $file_path Ruta del archivo CSV.
   * @param bool $has_header Indica si la primera fila contiene encabezados.
   * @param string|null $delimiter Delimitador explícito o null para auto-detectar.
   * @return array Estructura ['format', 'headers', 'rows', 'total'].
   * @throws Exception Si no se puede abrir el archivo.
   */
  public static function readCsv($file_path, $has_header = true, $delimiter = null) {
    $handle = fopen($file_path, "r");
    if ($handle === false) {
      throw new Exception("Spreadsheet: no se pudo abrir el archivo CSV.");
    }

    $first_line = fgets($handle);
    rewind($handle);

    if ($first_line === false) {
      fclose($handle);
      return [
        "format"  => "csv",
        "headers" => [],
        "rows"    => [],
        "total"   => 0
      ];
    }

    // Eliminar UTF-8 BOM si está presente
    $clean_first = preg_replace("/^\xEF\xBB\xBF/", "", $first_line);
    $sep = $delimiter !== null && $delimiter !== "" ? $delimiter : self::detectDelimiter($clean_first);

    $raw_rows = [];
    $is_first = true;

    while (($row = fgetcsv($handle, 0, $sep, "\"", "")) !== false) {
      if ($is_first && isset($row[0])) {
        $row[0] = preg_replace("/^\xEF\xBB\xBF/", "", $row[0]);
        $is_first = false;
      }

      if (self::isEmptyRow($row)) {
        continue;
      }

      $raw_rows[] = $row;
    }

    fclose($handle);

    return self::formatReadResult("csv", $raw_rows, $has_header);
  }

  /**
   * Guarda encabezados y filas en un archivo CSV con codificación UTF-8 BOM.
   *
   * @param string $file_path Ruta de destino del archivo CSV.
   * @param array $headers Lista de encabezados de columna.
   * @param array $rows Lista de filas (arreglos indexados o asociativos).
   * @param string $delimiter Delimitador de columnas (por defecto ",").
   * @return string Ruta del archivo generado.
   * @throws Exception Si no se puede crear el archivo.
   */
  public static function saveCsv($file_path, $headers, $rows, $delimiter = ",") {
    $dir = dirname($file_path);
    if (!is_dir($dir)) {
      mkdir($dir, 0755, true);
    }

    $handle = fopen($file_path, "w");
    if ($handle === false) {
      throw new Exception("Spreadsheet: no se pudo crear el archivo CSV en " . $file_path);
    }

    // BOM UTF-8 para compatibilidad de acentos al abrir en Excel
    fwrite($handle, "\xEF\xBB\xBF");

    if (!empty($headers)) {
      fputcsv($handle, array_values($headers), $delimiter, "\"", "");
    }

    foreach ($rows as $row) {
      $values = self::normalizeRowValues($row, $headers);
      fputcsv($handle, $values, $delimiter, "\"", "");
    }

    fclose($handle);
    return $file_path;
  }

  /**
   * Envía un archivo CSV directamente al navegador para descarga.
   *
   * @param string $filename Nombre del archivo de descarga (ej. "usuarios.csv").
   * @param array $headers Lista de encabezados.
   * @param array $rows Lista de filas.
   * @param string $delimiter Delimitador de columnas.
   * @return void
   */
  public static function downloadCsv($filename, $headers, $rows, $delimiter = ",") {
    $safe_name = self::sanitizeFilename($filename, "csv");

    if (ob_get_length()) {
      ob_end_clean();
    }

    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"" . $safe_name . "\"");
    header("Cache-Control: max-age=0");

    $output = fopen("php://output", "w");
    fwrite($output, "\xEF\xBB\xBF");

    if (!empty($headers)) {
      fputcsv($output, array_values($headers), $delimiter, "\"", "");
    }

    foreach ($rows as $row) {
      $values = self::normalizeRowValues($row, $headers);
      fputcsv($output, $values, $delimiter, "\"", "");
    }

    fclose($output);
    exit();
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: MANEJO DE ARCHIVOS EXCEL (.XLSX)
  // ---------------------------------------------------------------------------

  /**
   * Lee la hoja indicada de un archivo Excel (.xlsx) usando ZipArchive y SimpleXML.
   *
   * @param string $file_path Ruta del archivo .xlsx.
   * @param bool $has_header Indica si la primera fila contiene encabezados.
   * @param int $sheet_index Índice de hoja base 1 (por defecto 1).
   * @return array Estructura ['format', 'headers', 'rows', 'total'].
   * @throws Exception Si ZipArchive no está disponible o el archivo es inválido.
   */
  public static function readXlsx($file_path, $has_header = true, $sheet_index = 1) {
    if (!class_exists("ZipArchive")) {
      throw new Exception("Spreadsheet: la extensión PHP zip es requerida para leer archivos .xlsx.");
    }

    $zip = new ZipArchive();
    if ($zip->open($file_path) !== true) {
      throw new Exception("Spreadsheet: no se pudo abrir el archivo Excel (.xlsx).");
    }

    // Cargar tabla de cadenas compartidas si existe
    $shared_strings = [];
    $shared_xml = $zip->getFromName("xl/sharedStrings.xml");
    if ($shared_xml !== false) {
      $sst = simplexml_load_string($shared_xml);
      if ($sst !== false) {
        foreach ($sst->si as $si) {
          if (isset($si->t)) {
            $shared_strings[] = strval($si->t);
          } else {
            $combined = "";
            foreach ($si->r as $run) {
              $combined .= strval($run->t);
            }
            $shared_strings[] = $combined;
          }
        }
      }
    }

    $sheet_path = "xl/worksheets/sheet" . intval($sheet_index) . ".xml";
    $sheet_xml = $zip->getFromName($sheet_path);
    $zip->close();

    if ($sheet_xml === false) {
      throw new Exception("Spreadsheet: no se encontró la hoja de cálculo dentro del archivo .xlsx.");
    }

    $sheet = simplexml_load_string($sheet_xml);
    if ($sheet === false || !isset($sheet->sheetData)) {
      throw new Exception("Spreadsheet: el contenido XML de la hoja Excel no es válido.");
    }

    $raw_rows = [];
    $max_cols = 0;

    foreach ($sheet->sheetData->row as $xml_row) {
      $row_data = [];
      $fallback_col = 0;

      foreach ($xml_row->c as $cell) {
        $ref = strval($cell["r"]);
        $col_letters = preg_replace("/[0-9]+/", "", $ref);
        $col_idx = $col_letters !== "" ? self::columnIndex($col_letters) : $fallback_col;
        $fallback_col = $col_idx + 1;

        $cell_type = strval($cell["t"]);
        $value = "";

        if ($cell_type === "s") {
          $str_idx = intval($cell->v);
          $value = $shared_strings[$str_idx] ?? "";
        } elseif ($cell_type === "inlineStr") {
          if (isset($cell->is->t)) {
            $value = strval($cell->is->t);
          } elseif (isset($cell->is->r)) {
            foreach ($cell->is->r as $run) {
              $value .= strval($run->t);
            }
          }
        } elseif ($cell_type === "b") {
          $value = strval($cell->v) === "1" ? "TRUE" : "FALSE";
        } elseif (isset($cell->v)) {
          $value = strval($cell->v);
        }

        $row_data[$col_idx] = $value;
        if ($col_idx + 1 > $max_cols) {
          $max_cols = $col_idx + 1;
        }
      }

      if ($max_cols > 0) {
        $dense_row = [];
        for ($i = 0; $i < $max_cols; $i++) {
          $dense_row[] = $row_data[$i] ?? "";
        }

        if (!self::isEmptyRow($dense_row)) {
          $raw_rows[] = $dense_row;
        }
      }
    }

    // Normalizar longitud de todas las filas al ancho máximo detectado
    foreach ($raw_rows as $idx => $row) {
      while (count($row) < $max_cols) {
        $row[] = "";
      }
      $raw_rows[$idx] = $row;
    }

    return self::formatReadResult("xlsx", $raw_rows, $has_header);
  }

  /**
   * Genera y guarda un archivo Excel (.xlsx) válido con estilos de encabezado y ancho automático.
   *
   * @param string $file_path Ruta de destino del archivo .xlsx.
   * @param array $headers Lista de encabezados de columna.
   * @param array $rows Lista de filas de datos.
   * @param string $sheet_name Nombre de la pestaña en Excel.
   * @return string Ruta del archivo generado.
   * @throws Exception Si ZipArchive no está disponible o falla la escritura.
   */
  public static function saveXlsx($file_path, $headers, $rows, $sheet_name = "Datos") {
    if (!class_exists("ZipArchive")) {
      throw new Exception("Spreadsheet: la extensión PHP zip es requerida para generar archivos .xlsx.");
    }

    $dir = dirname($file_path);
    if (!is_dir($dir)) {
      mkdir($dir, 0755, true);
    }

    $safe_sheet = self::sanitizeSheetName($sheet_name);
    $all_rows = [];

    if (!empty($headers)) {
      $all_rows[] = array_values($headers);
    }

    foreach ($rows as $row) {
      $all_rows[] = self::normalizeRowValues($row, $headers);
    }

    $zip = new ZipArchive();
    if ($zip->open($file_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
      throw new Exception("Spreadsheet: no se pudo crear el archivo Excel en " . $file_path);
    }

    $zip->addFromString("[Content_Types].xml", self::buildContentTypesXml());
    $zip->addFromString("_rels/.rels", self::buildRootRelsXml());
    $zip->addFromString("xl/workbook.xml", self::buildWorkbookXml($safe_sheet));
    $zip->addFromString("xl/_rels/workbook.xml.rels", self::buildWorkbookRelsXml());
    $zip->addFromString("xl/styles.xml", self::buildStylesXml());
    $zip->addFromString("xl/worksheets/sheet1.xml", self::buildSheetXml($all_rows, !empty($headers)));
    $zip->close();

    return $file_path;
  }

  /**
   * Genera un archivo Excel (.xlsx) y lo envía directamente al navegador para descarga.
   *
   * @param string $filename Nombre del archivo de descarga (ej. "reporte.xlsx").
   * @param array $headers Lista de encabezados.
   * @param array $rows Lista de filas.
   * @param string $sheet_name Nombre de la hoja.
   * @return void
   */
  public static function downloadXlsx($filename, $headers, $rows, $sheet_name = "Datos") {
    $safe_name = self::sanitizeFilename($filename, "xlsx");
    $temp_file = tempnam(sys_get_temp_dir(), "meru_xlsx_");

    self::saveXlsx($temp_file, $headers, $rows, $sheet_name);

    if (ob_get_length()) {
      ob_end_clean();
    }

    header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
    header("Content-Disposition: attachment; filename=\"" . $safe_name . "\"");
    header("Content-Length: " . filesize($temp_file));
    header("Cache-Control: max-age=0");

    readfile($temp_file);
    @unlink($temp_file);
    exit();
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: UTILIDADES INTERNAS Y CONSTRUCTORES OOXML
  // ---------------------------------------------------------------------------

  /**
   * Estandariza la salida de lectura separando encabezados y filas.
   *
   * @param string $format Formato detectado (csv o xlsx).
   * @param array $raw_rows Filas leídas.
   * @param bool $has_header Indica si la primera fila es encabezado.
   * @return array
   */
  private static function formatReadResult($format, $raw_rows, $has_header) {
    if (empty($raw_rows)) {
      return [
        "format"  => $format,
        "headers" => [],
        "rows"    => [],
        "total"   => 0
      ];
    }

    $headers = [];
    $data_rows = $raw_rows;

    if ($has_header) {
      $headers = array_shift($data_rows);
      foreach ($headers as $idx => $col_name) {
        $trimmed = trim(strval($col_name));
        $headers[$idx] = $trimmed !== "" ? $trimmed : "Columna " . ($idx + 1);
      }
    } else {
      $col_count = count($raw_rows[0]);
      for ($i = 0; $i < $col_count; $i++) {
        $headers[] = "Columna " . ($i + 1);
      }
    }

    $col_total = count($headers);
    foreach ($data_rows as $r_idx => $row) {
      $row = array_values($row);
      while (count($row) < $col_total) {
        $row[] = "";
      }
      if (count($row) > $col_total) {
        $row = array_slice($row, 0, $col_total);
      }
      $data_rows[$r_idx] = $row;
    }

    return [
      "format"  => $format,
      "headers" => $headers,
      "rows"    => $data_rows,
      "total"   => count($data_rows)
    ];
  }

  /**
   * Detecta el delimitador más probable de una línea CSV.
   *
   * @param string $line Primera línea del archivo.
   * @return string Delimitador detectado.
   */
  private static function detectDelimiter($line) {
    $candidates = [",", ";", "\t", "|"];
    $best_delim = ",";
    $best_count = 0;

    foreach ($candidates as $candidate) {
      $count = substr_count($line, $candidate);
      if ($count > $best_count) {
        $best_count = $count;
        $best_delim = $candidate;
      }
    }

    return $best_delim;
  }

  /**
   * Comprueba si un archivo comienza con la firma binaria ZIP ("PK").
   *
   * @param string $file_path Ruta del archivo.
   * @return bool
   */
  private static function isZipSignature($file_path) {
    $handle = fopen($file_path, "rb");
    if ($handle === false) {
      return false;
    }
    $bytes = fread($handle, 2);
    fclose($handle);
    return $bytes === "PK";
  }

  /**
   * Verifica si todas las celdas de una fila están vacías.
   *
   * @param array $row Fila a evaluar.
   * @return bool
   */
  private static function isEmptyRow($row) {
    foreach ($row as $cell) {
      if (trim(strval($cell)) !== "") {
        return false;
      }
    }
    return true;
  }

  /**
   * Convierte una fila (array u objeto) a un arreglo indexado de valores.
   *
   * @param array|object $row Fila de entrada.
   * @param array $headers Encabezados de referencia.
   * @return array
   */
  private static function normalizeRowValues($row, $headers) {
    if (is_object($row)) {
      $row = get_object_vars($row);
    }

    if (!is_array($row)) {
      return [strval($row)];
    }

    return array_values($row);
  }

  /**
   * Limpia un nombre de archivo y asegura su extensión correcta.
   *
   * @param string $filename Nombre base.
   * @param string $ext Extensión esperada (csv o xlsx).
   * @return string
   */
  private static function sanitizeFilename($filename, $ext) {
    $clean = preg_replace("/[^a-zA-Z0-9_\-\.]/", "_", $filename);
    $clean = trim($clean, "._");
    if ($clean === "") {
      $clean = "export-" . date("Ymd-His");
    }

    $suffix = "." . strtolower($ext);
    if (strtolower(substr($clean, -strlen($suffix))) !== $suffix) {
      $clean .= $suffix;
    }

    return $clean;
  }

  /**
   * Limpia el nombre de la hoja para cumplir las restricciones de Excel (máx. 31 caracteres).
   *
   * @param string $name Nombre deseado.
   * @return string
   */
  private static function sanitizeSheetName($name) {
    $clean = preg_replace("/[\\\\\/\?\*\:\[\]]/", "", trim(strval($name)));
    if ($clean === "") {
      return "Datos";
    }
    return mb_substr($clean, 0, 31, "UTF-8");
  }

  /**
   * Escapa texto para nodos XML 1.0 eliminando caracteres de control inválidos.
   *
   * @param mixed $value Valor a escapar.
   * @return string
   */
  private static function xmlEscape($value) {
    $text = strval($value);
    $text = preg_replace("/[\x00-\x08\x0B\x0C\x0E-\x1F]/", "", $text);
    return str_replace(
      ["&", "<", ">", "\"", "'"],
      ["&amp;", "&lt;", "&gt;", "&quot;", "&apos;"],
      $text
    );
  }

  /**
   * Convierte un índice de columna base 0 en letra Excel (0 => A, 26 => AA).
   *
   * @param int $index Índice de columna.
   * @return string
   */
  private static function columnLetter($index) {
    $letter = "";
    $num = intval($index);

    while ($num >= 0) {
      $letter = chr(($num % 26) + 65) . $letter;
      $num = intval(floor($num / 26)) - 1;
    }

    return $letter;
  }

  /**
   * Convierte letras de columna Excel en índice base 0 (A => 0, AA => 26).
   *
   * @param string $letters Letras de columna.
   * @return int
   */
  private static function columnIndex($letters) {
    $letters = strtoupper($letters);
    $len = strlen($letters);
    $index = 0;

    for ($i = 0; $i < $len; $i++) {
      $index = ($index * 26) + (ord($letters[$i]) - 64);
    }

    return $index - 1;
  }

  /**
   * Construye el XML [Content_Types].xml del paquete OOXML.
   *
   * @return string
   */
  private static function buildContentTypesXml() {
    return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
      . "<Types xmlns=\"http://schemas.openxmlformats.org/package/2006/content-types\">"
      . "<Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/>"
      . "<Default Extension=\"xml\" ContentType=\"application/xml\"/>"
      . "<Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/>"
      . "<Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>"
      . "<Override PartName=\"/xl/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml\"/>"
      . "</Types>";
  }

  /**
   * Construye el XML _rels/.rels del paquete OOXML.
   *
   * @return string
   */
  private static function buildRootRelsXml() {
    return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
      . "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">"
      . "<Relationship Id=\"rId1\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/>"
      . "</Relationships>";
  }

  /**
   * Construye el XML xl/workbook.xml.
   *
   * @param string $sheet_name Nombre de la hoja.
   * @return string
   */
  private static function buildWorkbookXml($sheet_name) {
    $escaped = self::xmlEscape($sheet_name);
    return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
      . "<workbook xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\" xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\">"
      . "<sheets><sheet name=\"{$escaped}\" sheetId=\"1\" r:id=\"rId1\"/></sheets>"
      . "</workbook>";
  }

  /**
   * Construye el XML xl/_rels/workbook.xml.rels.
   *
   * @return string
   */
  private static function buildWorkbookRelsXml() {
    return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
      . "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">"
      . "<Relationship Id=\"rId1\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet1.xml\"/>"
      . "<Relationship Id=\"rId2\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/>"
      . "</Relationships>";
  }

  /**
   * Construye el XML xl/styles.xml con estilo base y estilo de encabezado en negrita.
   *
   * @return string
   */
  private static function buildStylesXml() {
    return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
      . "<styleSheet xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\">"
      . "<fonts count=\"2\">"
      . "<font><sz val=\"11\"/><name val=\"Calibri\"/></font>"
      . "<font><b/><sz val=\"11\"/><color rgb=\"FF212529\"/><name val=\"Calibri\"/></font>"
      . "</fonts>"
      . "<fills count=\"3\">"
      . "<fill><patternFill patternType=\"none\"/></fill>"
      . "<fill><patternFill patternType=\"gray125\"/></fill>"
      . "<fill><patternFill patternType=\"solid\"><fgColor rgb=\"FFE9ECEF\"/><bgColor indexed=\"64\"/></patternFill></fill>"
      . "</fills>"
      . "<borders count=\"1\"><border><left/><right/><top/><bottom/><diagonal/></border></borders>"
      . "<cellStyleXfs count=\"1\"><xf numFmtId=\"0\" fontId=\"0\" fillId=\"0\" borderId=\"0\"/></cellStyleXfs>"
      . "<cellXfs count=\"2\">"
      . "<xf numFmtId=\"0\" fontId=\"0\" fillId=\"0\" borderId=\"0\" xfId=\"0\"/>"
      . "<xf numFmtId=\"0\" fontId=\"1\" fillId=\"2\" borderId=\"0\" xfId=\"0\" applyFont=\"1\" applyFill=\"1\"/>"
      . "</cellXfs>"
      . "</styleSheet>";
  }

  /**
   * Construye el XML de la hoja xl/worksheets/sheet1.xml con anchos automáticos.
   *
   * @param array $all_rows Matriz completa de filas (incluyendo encabezado si existe).
   * @param bool $style_first_row Aplica estilo de encabezado a la primera fila.
   * @return string
   */
  private static function buildSheetXml($all_rows, $style_first_row) {
    $col_widths = [];

    foreach ($all_rows as $row) {
      foreach (array_values($row) as $c_idx => $val) {
        $len = mb_strlen(strval($val), "UTF-8");
        if (!isset($col_widths[$c_idx]) || $len > $col_widths[$c_idx]) {
          $col_widths[$c_idx] = $len;
        }
      }
    }

    $cols_xml = "";
    if (!empty($col_widths)) {
      $cols_xml = "<cols>";
      foreach ($col_widths as $c_idx => $max_len) {
        $col_num = $c_idx + 1;
        $width = min(45, max(12, $max_len + 4));
        $cols_xml .= "<col min=\"{$col_num}\" max=\"{$col_num}\" width=\"{$width}\" customWidth=\"1\"/>";
      }
      $cols_xml .= "</cols>";
    }

    $rows_xml = "";
    foreach ($all_rows as $r_idx => $row) {
      $row_num = $r_idx + 1;
      $is_header = $style_first_row && $r_idx === 0;
      $rows_xml .= "<row r=\"{$row_num}\">";

      foreach (array_values($row) as $c_idx => $val) {
        $cell_ref = self::columnLetter($c_idx) . $row_num;
        $style_attr = $is_header ? " s=\"1\"" : "";
        $str_val = strval($val);

        // Conservar códigos con ceros iniciales (ej. 00123) como texto
        $is_number = !$is_header
          && is_numeric($str_val)
          && !preg_match("/^0[0-9]+/", $str_val)
          && strlen($str_val) <= 15;

        if ($is_number) {
          $rows_xml .= "<c r=\"{$cell_ref}\"{$style_attr}><v>{$str_val}</v></c>";
        } else {
          $escaped = self::xmlEscape($str_val);
          $rows_xml .= "<c r=\"{$cell_ref}\"{$style_attr} t=\"inlineStr\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
        }
      }

      $rows_xml .= "</row>";
    }

    return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
      . "<worksheet xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\">"
      . $cols_xml
      . "<sheetData>" . $rows_xml . "</sheetData>"
      . "</worksheet>";
  }
}
