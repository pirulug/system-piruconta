-- =========================================================
-- TABLA: TAX_REGIMES
-- =========================================================
CREATE TABLE tax_regimes (
  tax_regime_id INT AUTO_INCREMENT PRIMARY KEY,
  tax_regime_code VARCHAR(20) NOT NULL UNIQUE,
  tax_regime_name VARCHAR(120) NOT NULL,
  tax_regime_short_name VARCHAR(40) NOT NULL,
  tax_regime_description TEXT NULL,
  tax_regime_applies_igv TINYINT NOT NULL DEFAULT 1,
  tax_regime_igv_rate DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  tax_regime_renta_rate DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  tax_regime_renta_high_rate DECIMAL(5,2) NULL,
  tax_regime_annual_uit_limit INT NULL,
  tax_regime_annual_income_limit DECIMAL(14,2) NULL,
  tax_regime_requires_annual_dj TINYINT NOT NULL DEFAULT 1,
  tax_regime_allowed_vouchers VARCHAR(100) NOT NULL DEFAULT '01,03,07,08',
  tax_regime_required_books TEXT NULL,
  tax_regime_status TINYINT NOT NULL DEFAULT 1,
  tax_regime_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tax_regime_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- TABLA: PARTNERS
-- =========================================================
CREATE TABLE partners (
  partner_id INT AUTO_INCREMENT PRIMARY KEY,
  partner_type ENUM('customer', 'supplier', 'both') NOT NULL DEFAULT 'both',
  partner_doc_type VARCHAR(2) NOT NULL DEFAULT '6',
  partner_doc_number VARCHAR(20) NOT NULL,
  partner_name VARCHAR(200) NOT NULL,
  partner_trade_name VARCHAR(200) NULL,
  partner_address VARCHAR(255) NULL,
  partner_email VARCHAR(150) NULL,
  partner_phone VARCHAR(40) NULL,
  partner_notes TEXT NULL,
  partner_status TINYINT NOT NULL DEFAULT 1,
  partner_deleted DATETIME DEFAULT NULL,
  partner_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  partner_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_partner_doc (partner_doc_type, partner_doc_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- TABLA: PURCHASES
-- =========================================================
CREATE TABLE purchases (
  purchase_id INT AUTO_INCREMENT PRIMARY KEY,
  partner_id INT NULL,
  purchase_period CHAR(6) NOT NULL,
  purchase_issue_date DATE NOT NULL,
  purchase_due_date DATE NULL,
  purchase_voucher_type VARCHAR(2) NOT NULL DEFAULT '01',
  purchase_series VARCHAR(10) NOT NULL,
  purchase_number VARCHAR(20) NOT NULL,
  purchase_currency CHAR(3) NOT NULL DEFAULT 'PEN',
  purchase_exchange_rate DECIMAL(10,4) NOT NULL DEFAULT 1.0000,
  purchase_tax_type ENUM('gravado', 'exonerado', 'inafecto', 'mixto') NOT NULL DEFAULT 'gravado',
  purchase_subtotal DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  purchase_exonerated DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  purchase_igv_rate DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  purchase_igv DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  purchase_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  purchase_subtotal_pen DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  purchase_exonerated_pen DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  purchase_igv_pen DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  purchase_total_pen DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  purchase_detraction_num VARCHAR(30) NULL,
  purchase_detraction_date DATE NULL,
  purchase_payment_status ENUM('pending', 'paid') NOT NULL DEFAULT 'paid',
  purchase_pdf_file VARCHAR(255) NULL,
  purchase_xml_file VARCHAR(255) NULL,
  purchase_cdr_file VARCHAR(255) NULL,
  purchase_notes TEXT NULL,
  purchase_status TINYINT NOT NULL DEFAULT 1,
  purchase_deleted DATETIME DEFAULT NULL,
  purchase_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  purchase_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_purchase_period (purchase_period),
  KEY idx_purchase_issue_date (purchase_issue_date),
  FOREIGN KEY (partner_id) REFERENCES partners(partner_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- TABLA: SALES
-- =========================================================
CREATE TABLE sales (
  sale_id INT AUTO_INCREMENT PRIMARY KEY,
  partner_id INT NULL,
  sale_period CHAR(6) NOT NULL,
  sale_issue_date DATE NOT NULL,
  sale_due_date DATE NULL,
  sale_voucher_type VARCHAR(2) NOT NULL DEFAULT '01',
  sale_series VARCHAR(10) NOT NULL,
  sale_number VARCHAR(20) NOT NULL,
  sale_currency CHAR(3) NOT NULL DEFAULT 'PEN',
  sale_exchange_rate DECIMAL(10,4) NOT NULL DEFAULT 1.0000,
  sale_tax_type ENUM('gravado', 'exonerado', 'inafecto', 'exportacion') NOT NULL DEFAULT 'gravado',
  sale_subtotal DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  sale_exonerated DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  sale_igv_rate DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  sale_igv DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  sale_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  sale_subtotal_pen DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  sale_exonerated_pen DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  sale_igv_pen DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  sale_total_pen DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  sale_payment_status ENUM('pending', 'paid') NOT NULL DEFAULT 'paid',
  sale_pdf_file VARCHAR(255) NULL,
  sale_xml_file VARCHAR(255) NULL,
  sale_notes TEXT NULL,
  sale_status TINYINT NOT NULL DEFAULT 1,
  sale_deleted DATETIME DEFAULT NULL,
  sale_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sale_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_sale_period (sale_period),
  KEY idx_sale_issue_date (sale_issue_date),
  FOREIGN KEY (partner_id) REFERENCES partners(partner_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- TABLA: TAX_PERIODS
-- =========================================================
CREATE TABLE tax_periods (
  tax_period_id INT AUTO_INCREMENT PRIMARY KEY,
  tax_period_code CHAR(6) NOT NULL UNIQUE,
  tax_period_regime VARCHAR(20) NOT NULL DEFAULT 'RMT',
  tax_period_uit_value DECIMAL(10,2) NOT NULL DEFAULT 5350.00,
  tax_period_sales_base DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_period_sales_igv DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_period_purchases_base DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_period_purchases_igv DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_period_prev_igv_credit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_period_igv_payable DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_period_next_igv_credit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_period_renta_rate DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  tax_period_renta_payable DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_period_nrus_category TINYINT NULL,
  tax_period_total_tax DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_period_status ENUM('open', 'declared', 'paid') NOT NULL DEFAULT 'open',
  tax_period_order_number VARCHAR(40) NULL,
  tax_period_notes TEXT NULL,
  tax_period_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tax_period_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- DATOS INICIALES: REGÍMENES TRIBUTARIOS PERÚ (SUNAT)
-- =========================================================
INSERT INTO tax_regimes (
  tax_regime_code,
  tax_regime_name,
  tax_regime_short_name,
  tax_regime_description,
  tax_regime_applies_igv,
  tax_regime_igv_rate,
  tax_regime_renta_rate,
  tax_regime_renta_high_rate,
  tax_regime_annual_uit_limit,
  tax_regime_annual_income_limit,
  tax_regime_requires_annual_dj,
  tax_regime_allowed_vouchers,
  tax_regime_required_books
) VALUES
(
  'NRUS',
  'Nuevo Régimen Único Simplificado',
  'NRUS',
  'Dirigido a personas naturales y pequeños negocios con ingresos o compras mensuales hasta S/ 8,000. Paga una cuota fija mensual (S/ 20 o S/ 50) sin declaración de IGV ni Renta anual.',
  0,
  0.00,
  0.00,
  NULL,
  NULL,
  96000.00,
  0,
  '03',
  'No está obligado a llevar libros contables.'
),
(
  'RER',
  'Régimen Especial de Impuesto a la Renta',
  'RER',
  'Para personas naturales y jurídicas con ingresos netos o compras anuales hasta S/ 525,000. Pago mensual definitivo de 1.5% de Renta e IGV de 18%, sin Declaración Jurada Anual.',
  1,
  18.00,
  1.50,
  NULL,
  NULL,
  525000.00,
  0,
  '01,03,07,08',
  'Registro de Compras y Registro de Ventas (SIRE / PLE).'
),
(
  'RMT',
  'Régimen MYPE Tributario',
  'MYPE Tributario',
  'Diseñado para micro y pequeñas empresas con ingresos netos anuales hasta 1,700 UIT. Pago a cuenta mensual de 1% hasta 300 UIT (o 1.5%/coeficiente si supera) y DJ Anual progresiva (10% hasta 15 UIT y 29.5% por el exceso).',
  1,
  18.00,
  1.00,
  1.50,
  1700,
  NULL,
  1,
  '01,03,07,08',
  'Hasta 300 UIT: Registro de Compras, Registro de Ventas y Libro Diario de Formato Simplificado. Más de 300 UIT: Registro de Compras, Ventas, Diario y Mayor.'
),
(
  'RG',
  'Régimen General',
  'Régimen General',
  'Para medianas y grandes empresas sin límite de ingresos. Pago a cuenta mensual de 1.5% o coeficiente (el mayor), IGV de 18% y Declaración Jurada Anual del 29.5% sobre renta neta.',
  1,
  18.00,
  1.50,
  NULL,
  NULL,
  NULL,
  1,
  '01,03,07,08',
  'Contabilidad según tramos de UIT (Compras, Ventas, Diario, Mayor, Inventarios y Balances, Caja y Bancos).'
);

-- =========================================================
-- DATOS INICIALES: OPCIONES DE EMPRESA Y CONTABILIDAD
-- =========================================================
INSERT INTO options (option_key, option_value) VALUES
('company_ruc', ''),
('company_business_name', 'Mi Empresa S.A.C.'),
('company_trade_name', 'PiruConta'),
('company_address', ''),
('company_tax_regime', 'RMT'),
('company_uit_value', '5350.00'),
('company_igv_rate', '18.00'),
('company_renta_coefficient', '0.0000'),
('company_default_exchange_rate', '3.7500'),
('apiperu_url', 'https://apiperu.piruhost.xyz/api/v1'),
('apiperu_token', 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJlbWFpbCI6ImFkbWluQGdtYWlsLmNvbSJ9.apiperu_admin_token_2026')
ON DUPLICATE KEY UPDATE option_value = option_value;

UPDATE options SET option_value = 'PiruConta' WHERE option_key = 'site_name';
UPDATE options SET option_value = 'Sistema de Contabilidad y Gestión Tributaria' WHERE option_key = 'site_description';
