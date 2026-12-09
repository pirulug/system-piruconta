-- =========================================================
-- TABLA: ROLES
-- =========================================================
CREATE TABLE roles (
  role_id INT AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(100) NOT NULL,
  role_description VARCHAR(200) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- DATOS INICIALES
-- =========================================================
INSERT INTO roles (role_id, role_name, role_description) VALUES 
(1, 'Administrador', 'Usuario con acceso total'),
(2, 'Usuario', 'Usuario estandar del sistema');