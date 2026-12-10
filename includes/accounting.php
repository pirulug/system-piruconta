<?php

// -----------------------------------------------------------------------------
// SECCIÓN: CATÁLOGOS TRIBUTARIOS SUNAT Y REGÍMENES
// -----------------------------------------------------------------------------

/**
 * Obtiene todos los regímenes tributarios activos registrados en la base de datos.
 *
 * @return array Lista de objetos de regímenes tributarios.
 */
function get_tax_regimes() {
  $connect = DataBase::connect();
  if (!$connect) {
    return [];
  }

  $query = "SELECT * FROM tax_regimes WHERE tax_regime_status = 1 ORDER BY tax_regime_id ASC";
  $stmt  = $connect->prepare($query);
  $stmt->execute();

  return $stmt->fetchAll(PDO::FETCH_OBJ);
}

/**
 * Obtiene la definición de un régimen tributario específico por su código.
 *
 * @param string $code Código del régimen (NRUS, RER, RMT, RG).
 * @return object|null Objeto del régimen o null si no existe.
 */
function get_tax_regime($code) {
  $connect = DataBase::connect();
  if (!$connect) {
    return null;
  }

  $normalized = strtoupper(trim($code ?? "RMT"));
  $query      = "SELECT * FROM tax_regimes WHERE tax_regime_code = :code LIMIT 1";
  $stmt       = $connect->prepare($query);
  $stmt->bindParam(":code", $normalized);
  $stmt->execute();
  $regime = $stmt->fetch(PDO::FETCH_OBJ);

  if (!$regime && $normalized !== "RMT") {
    $fallback = "RMT";
    $stmt     = $connect->prepare($query);
    $stmt->bindParam(":code", $fallback);
    $stmt->execute();
    $regime = $stmt->fetch(PDO::FETCH_OBJ);
  }

  return $regime ?: null;
}

/**
 * Obtiene el régimen tributario actualmente configurado para la empresa.
 *
 * @return object|null Objeto del régimen tributario activo.
 */
function get_current_tax_regime() {
  $code = get_option("company_tax_regime", "RMT");
  return get_tax_regime($code);
}

/**
 * Retorna el catálogo de tipos de documento de identidad según Tabla 2 de SUNAT.
 *
 * @return array Mapa asociativo [codigo => etiqueta].
 */
function get_sunat_doc_types() {
  return [
    "6" => "RUC",
    "1" => "DNI",
    "4" => "Carnet de Extranjería",
    "7" => "Pasaporte",
    "0" => "Otros / Sin documento",
  ];
}

/**
 * Retorna el catálogo de tipos de comprobante de pago según Tabla 10 de SUNAT.
 *
 * @param string $context Contexto de uso ("all", "sale", "purchase").
 * @return array Mapa asociativo [codigo => etiqueta].
 */
function get_sunat_voucher_types($context = "all") {
  $all = [
    "01" => "01 - Factura",
    "03" => "03 - Boleta de Venta",
    "07" => "07 - Nota de Crédito",
    "08" => "08 - Nota de Débito",
    "02" => "02 - Recibo por Honorarios",
    "14" => "14 - Recibo Servicios Públicos",
    "12" => "12 - Ticket de Máquina Registradora",
    "00" => "00 - Otros Comprobantes",
  ];

  if ($context === "sale") {
    return [
      "01" => "01 - Factura",
      "03" => "03 - Boleta de Venta",
      "07" => "07 - Nota de Crédito",
      "08" => "08 - Nota de Débito",
    ];
  }

  return $all;
}

/**
 * Retorna el catálogo de monedas soportadas por el sistema.
 *
 * @return array Mapa asociativo [codigo => etiqueta].
 */
function get_sunat_currencies() {
  return [
    "PEN" => "Soles (PEN)",
    "USD" => "Dólares (USD)",
  ];
}

// -----------------------------------------------------------------------------
// SECCIÓN: UTILIDADES DE PERIODOS Y FORMATO CONTABLE
// -----------------------------------------------------------------------------

/**
 * Formatea un periodo tributario YYYYMM en una etiqueta legible en español.
 *
 * @param string $period_code Código de periodo (ej. "202612").
 * @return string Etiqueta legible (ej. "Diciembre 2026").
 */
function format_period_label($period_code) {
  if (strlen($period_code) !== 6 || !ctype_digit($period_code)) {
    return $period_code;
  }

  $months = [
    "01" => "Enero",
    "02" => "Febrero",
    "03" => "Marzo",
    "04" => "Abril",
    "05" => "Mayo",
    "06" => "Junio",
    "07" => "Julio",
    "08" => "Agosto",
    "09" => "Septiembre",
    "10" => "Octubre",
    "11" => "Noviembre",
    "12" => "Diciembre",
  ];

  $year  = substr($period_code, 0, 4);
  $month = substr($period_code, 4, 2);

  return ($months[$month] ?? $month) . " " . $year;
}

/**
 * Obtiene el código de periodo inmediatamente anterior a uno dado.
 *
 * @param string $period_code Periodo en formato YYYYMM.
 * @return string Periodo anterior en formato YYYYMM.
 */
function get_previous_period($period_code) {
  if (strlen($period_code) !== 6 || !ctype_digit($period_code)) {
    return date("Ym", strtotime("-1 month"));
  }

  $year  = intval(substr($period_code, 0, 4));
  $month = intval(substr($period_code, 4, 2));

  if ($month <= 1) {
    $year--;
    $month = 12;
  } else {
    $month--;
  }

  return sprintf("%04d%02d", $year, $month);
}

/**
 * Formatea un monto numérico con el símbolo de moneda correspondiente.
 *
 * @param float|string $amount Importe a formatear.
 * @param string $currency Código de moneda (PEN o USD).
 * @return string Importe formateado.
 */
function format_money($amount, $currency = "PEN") {
  $symbol = strtoupper($currency) === "USD" ? "US$" : get_option("currency_symbol", "S/");
  return $symbol . " " . number_format(floatval($amount), 2, ".", ",");
}

// -----------------------------------------------------------------------------
// SECCIÓN: CÁLCULO DE COMPROBANTES Y LIQUIDACIÓN TRIBUTARIA
// -----------------------------------------------------------------------------

/**
 * Calcula los importes gravados, exonerados, IGV y totales en moneda origen y PEN.
 *
 * @param float|string $subtotal Base imponible gravada en moneda origen.
 * @param float|string $exonerated Monto no gravado o exonerado en moneda origen.
 * @param float|string $igv_rate Porcentaje de IGV (ej. 18.00).
 * @param string $tax_type Tipo de afectación (gravado, exonerado, inafecto, exportacion, mixto).
 * @param float|string $exchange_rate Tipo de cambio aplicado.
 * @param string $currency Código de moneda (PEN o USD).
 * @param float|string|null $forced_total Monto total final opcional para desglosar base e IGV al centavo exacto.
 * @return array Arreglo con importes calculados en moneda origen y convertidos a PEN.
 */
function calculate_voucher_amounts($subtotal, $exonerated, $igv_rate, $tax_type, $exchange_rate = 1, $currency = "PEN", $forced_total = null) {
  $sub_val  = max(0, round(floatval($subtotal), 2));
  $exo_val  = max(0, round(floatval($exonerated), 2));
  $rate_val = max(0, round(floatval($igv_rate), 2));
  $tc_val   = max(0.0001, floatval($exchange_rate) > 0 ? floatval($exchange_rate) : 1.0000);
  $pen_mult = strtoupper($currency) === "USD" ? $tc_val : 1.0000;
  $has_tot  = ($forced_total !== null && $forced_total !== "" && floatval($forced_total) > 0);

  if ($has_tot) {
    $total_val = max(0, round(floatval($forced_total), 2));
    $factor    = 1 + ($rate_val / 100);

    if ($tax_type === "gravado") {
      $exo_val = 0.00;
      $sub_val = $factor > 0 ? round($total_val / $factor, 2) : $total_val;
      $igv_val = round($total_val - $sub_val, 2);
    } elseif ($tax_type === "mixto") {
      $gravado_total = max(0, round($total_val - $exo_val, 2));
      $sub_val       = $factor > 0 ? round($gravado_total / $factor, 2) : $gravado_total;
      $igv_val       = round($gravado_total - $sub_val, 2);
      $total_val     = round($sub_val + $exo_val + $igv_val, 2);
    } else {
      $sub_val = 0.00;
      $igv_val = 0.00;
      $exo_val = $total_val;
    }
  } else {
    if ($tax_type === "gravado") {
      $exo_val = 0.00;
      $igv_val = round($sub_val * ($rate_val / 100), 2);
    } elseif ($tax_type === "mixto") {
      $igv_val = round($sub_val * ($rate_val / 100), 2);
    } else {
      // Exonerado, inafecto o exportación: no genera IGV
      if ($exo_val == 0 && $sub_val > 0) {
        $exo_val = $sub_val;
      }
      $sub_val = 0.00;
      $igv_val = 0.00;
    }

    $total_val = round($sub_val + $exo_val + $igv_val, 2);
  }

  $sub_pen   = round($sub_val * $pen_mult, 2);
  $exo_pen   = round($exo_val * $pen_mult, 2);
  $igv_pen   = round($igv_val * $pen_mult, 2);
  $total_pen = round($sub_pen + $exo_pen + $igv_pen, 2);

  return [
    "exchange_rate"  => round($tc_val, 4),
    "subtotal"       => $sub_val,
    "exonerated"     => $exo_val,
    "igv_rate"       => $rate_val,
    "igv"            => $igv_val,
    "total"          => $total_val,
    "subtotal_pen"   => $sub_pen,
    "exonerated_pen" => $exo_pen,
    "igv_pen"        => $igv_pen,
    "total_pen"      => $total_pen,
  ];
}

/**
 * Calcula la liquidación tributaria mensual (IGV y Renta / Cuota NRUS) para un periodo.
 * Soporta NRUS, RER, RMT y RG de forma dinámica según el régimen seleccionado.
 *
 * @param string $period_code Periodo en formato YYYYMM.
 * @param string|null $regime_code Código de régimen opcional (si es null usa el de opciones).
 * @param float|null $prev_igv_credit Saldo a favor de IGV del mes anterior (opcional).
 * @return array Resumen completo de totales, impuestos calculados y alertas del periodo.
 */
function calculate_period_taxes($period_code, $regime_code = null, $prev_igv_credit = null) {
  $connect = DataBase::connect();
  $regime  = $regime_code ? get_tax_regime($regime_code) : get_current_tax_regime();

  $uit_value   = floatval(get_option("company_uit_value", "5350.00"));
  $coefficient = floatval(get_option("company_renta_coefficient", "0.0000"));
  $year_prefix = substr($period_code, 0, 4);

  // Obtener saldo a favor del periodo anterior si no se envió explícitamente
  if ($prev_igv_credit === null) {
    $prev_period = get_previous_period($period_code);
    $query       = "SELECT tax_period_next_igv_credit FROM tax_periods WHERE tax_period_code = :code LIMIT 1";
    $stmt        = $connect->prepare($query);
    $stmt->bindParam(":code", $prev_period);
    $stmt->execute();
    $prev_row        = $stmt->fetch(PDO::FETCH_OBJ);
    $prev_igv_credit = $prev_row ? floatval($prev_row->tax_period_next_igv_credit) : 0.00;
  } else {
    $prev_igv_credit = max(0, round(floatval($prev_igv_credit), 2));
  }

  // Totales de ventas del periodo (restando Notas de Crédito tipo 07)
  $query = "SELECT
      COUNT(*) AS count_docs,
      COALESCE(SUM(CASE WHEN sale_voucher_type = '07' THEN -sale_subtotal_pen ELSE sale_subtotal_pen END), 0) AS subtotal_pen,
      COALESCE(SUM(CASE WHEN sale_voucher_type = '07' THEN -sale_exonerated_pen ELSE sale_exonerated_pen END), 0) AS exonerated_pen,
      COALESCE(SUM(CASE WHEN sale_voucher_type = '07' THEN -sale_igv_pen ELSE sale_igv_pen END), 0) AS igv_pen,
      COALESCE(SUM(CASE WHEN sale_voucher_type = '07' THEN -sale_total_pen ELSE sale_total_pen END), 0) AS total_pen
    FROM sales
    WHERE sale_period = :period AND sale_status = 1 AND sale_deleted IS NULL";
  $stmt = $connect->prepare($query);
  $stmt->bindParam(":period", $period_code);
  $stmt->execute();
  $sales_row = $stmt->fetch(PDO::FETCH_OBJ);

  // Totales de compras del periodo (restando Notas de Crédito tipo 07)
  $query = "SELECT
      COUNT(*) AS count_docs,
      COALESCE(SUM(CASE WHEN purchase_voucher_type = '07' THEN -purchase_subtotal_pen ELSE purchase_subtotal_pen END), 0) AS subtotal_pen,
      COALESCE(SUM(CASE WHEN purchase_voucher_type = '07' THEN -purchase_exonerated_pen ELSE purchase_exonerated_pen END), 0) AS exonerated_pen,
      COALESCE(SUM(CASE WHEN purchase_voucher_type = '07' THEN -purchase_igv_pen ELSE purchase_igv_pen END), 0) AS igv_pen,
      COALESCE(SUM(CASE WHEN purchase_voucher_type = '07' THEN -purchase_total_pen ELSE purchase_total_pen END), 0) AS total_pen
    FROM purchases
    WHERE purchase_period = :period AND purchase_status = 1 AND purchase_deleted IS NULL";
  $stmt = $connect->prepare($query);
  $stmt->bindParam(":period", $period_code);
  $stmt->execute();
  $purchases_row = $stmt->fetch(PDO::FETCH_OBJ);

  // Ingresos netos acumulados en el año hasta el periodo consultado (para límites UIT / RER / NRUS)
  $year_start = $year_prefix . "01";
  $query      = "SELECT
      COALESCE(SUM(CASE WHEN sale_voucher_type = '07' THEN -(sale_subtotal_pen + sale_exonerated_pen) ELSE (sale_subtotal_pen + sale_exonerated_pen) END), 0) AS annual_net_sales
    FROM sales
    WHERE sale_period >= :year_start AND sale_period <= :period_end AND sale_status = 1 AND sale_deleted IS NULL";
  $stmt = $connect->prepare($query);
  $stmt->bindParam(":year_start", $year_start);
  $stmt->bindParam(":period_end", $period_code);
  $stmt->execute();
  $annual_row       = $stmt->fetch(PDO::FETCH_OBJ);
  $annual_net_sales = max(0, round(floatval($annual_row->annual_net_sales ?? 0), 2));

  $sales_base     = round(floatval($sales_row->subtotal_pen ?? 0) + floatval($sales_row->exonerated_pen ?? 0), 2);
  $sales_gravado  = round(floatval($sales_row->subtotal_pen ?? 0), 2);
  $sales_exo      = round(floatval($sales_row->exonerated_pen ?? 0), 2);
  $sales_igv      = round(floatval($sales_row->igv_pen ?? 0), 2);
  $sales_total    = round(floatval($sales_row->total_pen ?? 0), 2);
  $sales_count    = intval($sales_row->count_docs ?? 0);

  $purchases_base    = round(floatval($purchases_row->subtotal_pen ?? 0) + floatval($purchases_row->exonerated_pen ?? 0), 2);
  $purchases_gravado = round(floatval($purchases_row->subtotal_pen ?? 0), 2);
  $purchases_exo     = round(floatval($purchases_row->exonerated_pen ?? 0), 2);
  $purchases_igv     = round(floatval($purchases_row->igv_pen ?? 0), 2);
  $purchases_total   = round(floatval($purchases_row->total_pen ?? 0), 2);
  $purchases_count   = intval($purchases_row->count_docs ?? 0);

  $code            = $regime ? $regime->tax_regime_code : "RMT";
  $igv_payable     = 0.00;
  $next_igv_credit = 0.00;
  $renta_rate      = 0.00;
  $renta_payable   = 0.00;
  $nrus_category   = null;
  $alerts          = [];

  if ($code === "NRUS") {
    $max_monthly = max($sales_total, $purchases_total);

    if ($max_monthly <= 5000) {
      $nrus_category = 1;
      $renta_payable = $max_monthly > 0 ? 20.00 : 20.00;
    } elseif ($max_monthly <= 8000) {
      $nrus_category = 2;
      $renta_payable = 50.00;
    } else {
      $nrus_category = 2;
      $renta_payable = 50.00;
      $alerts[]      = "El volumen mensual supera el tope de S/ 8,000 del NRUS. Corresponde cambiar a RER o RMT.";
    }

    if ($annual_net_sales > 96000) {
      $alerts[] = "Los ingresos anuales acumulados superan el tope anual de S/ 96,000 del NRUS.";
    }
  } else {
    // Cálculo de IGV (aplica a RER, RMT y RG)
    $igv_diff = round($sales_igv - $purchases_igv - $prev_igv_credit, 2);
    if ($igv_diff > 0) {
      $igv_payable     = $igv_diff;
      $next_igv_credit = 0.00;
    } else {
      $igv_payable     = 0.00;
      $next_igv_credit = abs($igv_diff);
    }

    // Cálculo de Renta Mensual según régimen
    if ($code === "RER") {
      $renta_rate    = floatval($regime->tax_regime_renta_rate ?? 1.50);
      $renta_payable = $sales_base > 0 ? round($sales_base * ($renta_rate / 100), 2) : 0.00;

      if ($annual_net_sales > 525000) {
        $alerts[] = "Los ingresos netos anuales superan el tope de S/ 525,000 del Régimen Especial (RER).";
      }
    } elseif ($code === "RMT") {
      $limit_300_uit  = 300 * $uit_value;
      $limit_1700_uit = 1700 * $uit_value;

      if ($annual_net_sales <= $limit_300_uit) {
        $renta_rate = floatval($regime->tax_regime_renta_rate ?? 1.00);
      } else {
        $high_rate  = floatval($regime->tax_regime_renta_high_rate ?? 1.50);
        $renta_rate = max($high_rate, $coefficient);
        $alerts[]   = "Ingresos acumulados superan las 300 UIT (" . format_money($limit_300_uit) . "). Se aplica tasa de " . number_format($renta_rate, 2) . "% para pagos a cuenta.";
      }

      if ($annual_net_sales > $limit_1700_uit) {
        $alerts[] = "Los ingresos netos anuales superan el tope de 1,700 UIT (" . format_money($limit_1700_uit) . ") del Régimen MYPE Tributario. Corresponde pasar al Régimen General.";
      }

      $renta_payable = $sales_base > 0 ? round($sales_base * ($renta_rate / 100), 2) : 0.00;
    } else {
      // Régimen General (RG)
      $base_rate     = floatval($regime->tax_regime_renta_rate ?? 1.50);
      $renta_rate    = max($base_rate, $coefficient);
      $renta_payable = $sales_base > 0 ? round($sales_base * ($renta_rate / 100), 2) : 0.00;
    }
  }

  $total_tax = round($igv_payable + $renta_payable, 2);

  return [
    "period_code"       => $period_code,
    "period_label"      => format_period_label($period_code),
    "regime"            => $regime,
    "regime_code"       => $code,
    "uit_value"         => $uit_value,
    "sales_count"       => $sales_count,
    "sales_gravado"     => $sales_gravado,
    "sales_exonerated"  => $sales_exo,
    "sales_base"        => $sales_base,
    "sales_igv"         => $sales_igv,
    "sales_total"       => $sales_total,
    "purchases_count"   => $purchases_count,
    "purchases_gravado" => $purchases_gravado,
    "purchases_exo"     => $purchases_exo,
    "purchases_base"    => $purchases_base,
    "purchases_igv"     => $purchases_igv,
    "purchases_total"   => $purchases_total,
    "prev_igv_credit"   => $prev_igv_credit,
    "igv_payable"       => $igv_payable,
    "next_igv_credit"   => $next_igv_credit,
    "renta_rate"        => $renta_rate,
    "renta_payable"     => $renta_payable,
    "nrus_category"     => $nrus_category,
    "total_tax"         => $total_tax,
    "annual_net_sales"  => $annual_net_sales,
    "alerts"            => $alerts,
  ];
}
