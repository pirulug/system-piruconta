<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";

check_role_access(["Administrador", "Usuario"]);

$book   = clean_input($_GET["book"] ?? "sales");
$format = clean_input($_GET["format"] ?? "xlsx");
$period = clean_input($_GET["period"] ?? date("Ym"));

if (!in_array($book, ["purchases", "sales"], true)) {
  $book = "sales";
}

if (!in_array($format, ["xlsx", "csv", "sire"], true)) {
  $format = "xlsx";
}

if (!preg_match("/^[0-9]{6}$/", $period)) {
  $period = date("Ym");
}

$company_ruc  = get_option("company_ruc", "00000000000");
$company_name = get_option("company_business_name", "EMPRESA");
$safe_ruc     = preg_match("/^[0-9]{11}$/", $company_ruc) ? $company_ruc : "00000000000";

// -----------------------------------------------------------------------------
// SECCIÓN: CONSULTA DE REGISTROS DEL LIBRO
// -----------------------------------------------------------------------------
if ($book === "purchases") {
  $query = "SELECT p.*, pr.partner_doc_type, pr.partner_doc_number, pr.partner_name
    FROM purchases p
    LEFT JOIN partners pr ON p.partner_id = pr.partner_id
    WHERE p.purchase_period = :period AND p.purchase_deleted IS NULL
    ORDER BY p.purchase_issue_date ASC, p.purchase_id ASC";
  $stmt = $connect->prepare($query);
  $stmt->bindParam(":period", $period);
  $stmt->execute();
  $records = $stmt->fetchAll(PDO::FETCH_OBJ);

  if ($format === "sire") {
    // Formato TXT pipe-delimited compatible con PLE 8.1 / SIRE RCE SUNAT
    $has_data = !empty($records) ? "1" : "0";
    $filename = "LE" . $safe_ruc . $period . "00080100001" . $has_data . "11.txt";
    $lines    = [];

    foreach ($records as $idx => $r) {
      $sign = $r->purchase_voucher_type === "07" ? -1 : 1;
      $sub  = number_format(floatval($r->purchase_subtotal_pen) * $sign, 2, ".", "");
      $igv  = number_format(floatval($r->purchase_igv_pen) * $sign, 2, ".", "");
      $exo  = number_format(floatval($r->purchase_exonerated_pen) * $sign, 2, ".", "");
      $tot  = number_format(floatval($r->purchase_total_pen) * $sign, 2, ".", "");
      $tc   = number_format(floatval($r->purchase_exchange_rate), 3, ".", "");
      $cuo  = "M" . str_pad(strval($idx + 1), 6, "0", STR_PAD_LEFT);
      $due  = !empty($r->purchase_due_date) ? date("d/m/Y", strtotime($r->purchase_due_date)) : "";
      $detd = !empty($r->purchase_detraction_date) ? date("d/m/Y", strtotime($r->purchase_detraction_date)) : "";
      $st   = intval($r->purchase_status) === 1 ? "1" : "0";

      $fields = [
        $period . "00",
        $cuo,
        "M001",
        date("d/m/Y", strtotime($r->purchase_issue_date)),
        $due,
        $r->purchase_voucher_type,
        $r->purchase_series,
        "",
        $r->purchase_number,
        "",
        $r->partner_doc_type ?: "6",
        $r->partner_doc_number ?: "",
        $r->partner_name ?: "VARIOS",
        $sub,
        $igv,
        "0.00",
        "0.00",
        "0.00",
        "0.00",
        $exo,
        "0.00",
        "0.00",
        "0.00",
        $tot,
        $r->purchase_currency,
        $tc,
        "",
        "",
        "",
        "",
        "",
        $detd,
        $r->purchase_detraction_num ?: "",
        "",
        "",
        "",
        "",
        "",
        "",
        "",
        $st,
        "",
      ];
      $lines[] = implode("|", $fields);
    }

    if (ob_get_length()) {
      ob_end_clean();
    }
    header("Content-Type: text/plain; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"" . $filename . "\"");
    echo implode("\r\n", $lines);
    exit();
  }

  $headers = [
    "Periodo",
    "Fecha Emisión",
    "Tipo Doc",
    "Serie",
    "Número",
    "Tipo Doc Prov",
    "N° Doc Proveedor",
    "Razón Social Proveedor",
    "Moneda",
    "T.C.",
    "Base Gravada (PEN)",
    "No Gravado (PEN)",
    "IGV (PEN)",
    "Total (PEN)",
    "Estado",
  ];

  $rows = [];
  foreach ($records as $r) {
    $sign   = $r->purchase_voucher_type === "07" ? -1 : 1;
    $rows[] = [
      $r->purchase_period,
      date("d/m/Y", strtotime($r->purchase_issue_date)),
      $r->purchase_voucher_type,
      $r->purchase_series,
      $r->purchase_number,
      $r->partner_doc_type ?: "",
      $r->partner_doc_number ?: "",
      $r->partner_name ?: "Sin proveedor",
      $r->purchase_currency,
      number_format(floatval($r->purchase_exchange_rate), 4, ".", ""),
      number_format(floatval($r->purchase_subtotal_pen) * $sign, 2, ".", ""),
      number_format(floatval($r->purchase_exonerated_pen) * $sign, 2, ".", ""),
      number_format(floatval($r->purchase_igv_pen) * $sign, 2, ".", ""),
      number_format(floatval($r->purchase_total_pen) * $sign, 2, ".", ""),
      intval($r->purchase_status) === 1 ? "Válido" : "Anulado",
    ];
  }

  $file_base = "registro_compras_" . $period;
  if ($format === "csv") {
    Spreadsheet::downloadCsv($file_base . ".csv", $headers, $rows);
  } else {
    Spreadsheet::downloadXlsx($file_base . ".xlsx", $headers, $rows, "Compras_" . $period);
  }
} else {
  $query = "SELECT s.*, pr.partner_doc_type, pr.partner_doc_number, pr.partner_name
    FROM sales s
    LEFT JOIN partners pr ON s.partner_id = pr.partner_id
    WHERE s.sale_period = :period AND s.sale_deleted IS NULL
    ORDER BY s.sale_issue_date ASC, s.sale_id ASC";
  $stmt = $connect->prepare($query);
  $stmt->bindParam(":period", $period);
  $stmt->execute();
  $records = $stmt->fetchAll(PDO::FETCH_OBJ);

  if ($format === "sire") {
    // Formato TXT pipe-delimited compatible con PLE 14.1 / SIRE RVIE SUNAT
    $has_data = !empty($records) ? "1" : "0";
    $filename = "LE" . $safe_ruc . $period . "00140100001" . $has_data . "11.txt";
    $lines    = [];

    foreach ($records as $idx => $r) {
      $sign = $r->sale_voucher_type === "07" ? -1 : 1;
      $sub  = number_format(floatval($r->sale_subtotal_pen) * $sign, 2, ".", "");
      $igv  = number_format(floatval($r->sale_igv_pen) * $sign, 2, ".", "");
      $exo  = $r->sale_tax_type === "exonerado" ? number_format(floatval($r->sale_exonerated_pen) * $sign, 2, ".", "") : "0.00";
      $ina  = $r->sale_tax_type === "inafecto" ? number_format(floatval($r->sale_exonerated_pen) * $sign, 2, ".", "") : "0.00";
      $exp  = $r->sale_tax_type === "exportacion" ? number_format(floatval($r->sale_exonerated_pen) * $sign, 2, ".", "") : "0.00";
      $tot  = number_format(floatval($r->sale_total_pen) * $sign, 2, ".", "");
      $tc   = number_format(floatval($r->sale_exchange_rate), 3, ".", "");
      $cuo  = "M" . str_pad(strval($idx + 1), 6, "0", STR_PAD_LEFT);
      $due  = !empty($r->sale_due_date) ? date("d/m/Y", strtotime($r->sale_due_date)) : "";
      $st   = intval($r->sale_status) === 1 ? "1" : "2";

      $fields = [
        $period . "00",
        $cuo,
        "M001",
        date("d/m/Y", strtotime($r->sale_issue_date)),
        $due,
        $r->sale_voucher_type,
        $r->sale_series,
        $r->sale_number,
        "",
        $r->partner_doc_type ?: "0",
        $r->partner_doc_number ?: "-",
        $r->partner_name ?: "CLIENTES VARIOS",
        $exp,
        $sub,
        "0.00",
        $igv,
        "0.00",
        $exo,
        $ina,
        "0.00",
        "0.00",
        "0.00",
        "0.00",
        "0.00",
        $tot,
        $r->sale_currency,
        $tc,
        "",
        "",
        "",
        "",
        "",
        "",
        "",
        $st,
        "",
      ];
      $lines[] = implode("|", $fields);
    }

    if (ob_get_length()) {
      ob_end_clean();
    }
    header("Content-Type: text/plain; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"" . $filename . "\"");
    echo implode("\r\n", $lines);
    exit();
  }

  $headers = [
    "Periodo",
    "Fecha Emisión",
    "Tipo Doc",
    "Serie",
    "Número",
    "Tipo Doc Cliente",
    "N° Doc Cliente",
    "Razón Social Cliente",
    "Moneda",
    "T.C.",
    "Base Gravada (PEN)",
    "Exonerado / Inafecto (PEN)",
    "IGV (PEN)",
    "Total (PEN)",
    "Estado",
  ];

  $rows = [];
  foreach ($records as $r) {
    $sign   = $r->sale_voucher_type === "07" ? -1 : 1;
    $rows[] = [
      $r->sale_period,
      date("d/m/Y", strtotime($r->sale_issue_date)),
      $r->sale_voucher_type,
      $r->sale_series,
      $r->sale_number,
      $r->partner_doc_type ?: "",
      $r->partner_doc_number ?: "",
      $r->partner_name ?: "Clientes Varios",
      $r->sale_currency,
      number_format(floatval($r->sale_exchange_rate), 4, ".", ""),
      number_format(floatval($r->sale_subtotal_pen) * $sign, 2, ".", ""),
      number_format(floatval($r->sale_exonerated_pen) * $sign, 2, ".", ""),
      number_format(floatval($r->sale_igv_pen) * $sign, 2, ".", ""),
      number_format(floatval($r->sale_total_pen) * $sign, 2, ".", ""),
      intval($r->sale_status) === 1 ? "Válido" : "Anulado",
    ];
  }

  $file_base = "registro_ventas_" . $period;
  if ($format === "csv") {
    Spreadsheet::downloadCsv($file_base . ".csv", $headers, $rows);
  } else {
    Spreadsheet::downloadXlsx($file_base . ".xlsx", $headers, $rows, "Ventas_" . $period);
  }
}
