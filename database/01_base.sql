-- =========================================================
-- TABLA: OPTIONS
-- =========================================================
CREATE TABLE options (
  option_id INT AUTO_INCREMENT PRIMARY KEY,
  option_key VARCHAR(100) NOT NULL UNIQUE,
  option_value TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- TABLA: JOBS
-- =========================================================
CREATE TABLE jobs (
  job_id INT AUTO_INCREMENT PRIMARY KEY,
  job_queue VARCHAR(50) NOT NULL DEFAULT 'default',
  job_name VARCHAR(150) NOT NULL,
  job_payload TEXT NULL,
  job_attempts TINYINT NOT NULL DEFAULT 0,
  job_status ENUM('pending', 'running', 'completed', 'failed') NOT NULL DEFAULT 'pending',
  job_error TEXT NULL,
  job_reserved_at DATETIME DEFAULT NULL,
  job_available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  job_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  job_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- DATOS INICIALES
-- =========================================================
INSERT INTO options (option_key, option_value) VALUES 
('site_name', 'MeruStart'),
('site_description', 'Sistema de Gestión Empresarial'),
('site_keywords', 'erp,merupos,sistema,gestión,empresarial'),
('site_timezone', 'America/Lima'),
('date_format', 'l d F, Y'),
('time_format', 'h:i a'),
('datetime_format', 'l d F, yy - h:i a'),
('favicon', '{"android-chrome-192x192":"android-chrome-192x192.png","android-chrome-512x512":"android-chrome-512x512.png","apple-touch-icon":"apple-touch-icon.png","favicon-16x16":"favicon-16x16.png","favicon-32x32":"favicon-32x32.png","favicon.ico":"favicon.ico","webmanifest":"site.webmanifest"}'),
('white_logo', 'st_logo_light.webp'),
('dark_logo', 'st_logo_dark.webp'),
('og_image', 'og_image.webp'),
('smtp_host', 'mail.pirulug.pw'),
('smtp_email', 'no-reply@pirulug.pw'),
('smtp_password', '=Ktv3la+R50}bS-F'),
('smtp_port', '587'),
('smtp_encryption', 'tls'),
('site_maintenance_msg', 'Estamos trabajando en mejoras. Volvemos pronto.'),
('currency_symbol', 'S/');