CREATE DATABASE IF NOT EXISTS carbono_zero CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE carbono_zero;

CREATE TABLE IF NOT EXISTS companies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL
);

INSERT INTO companies (name) VALUES ('Empresa Demo');

-- zonas da electricity maps
CREATE TABLE IF NOT EXISTS sites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  company_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  zone VARCHAR(20) NOT NULL DEFAULT 'BR',
  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);

INSERT INTO sites (company_id, name, zone) VALUES
(1, 'Sede São Paulo', 'BR'), 
(1, 'Filial Green Solutions', 'US-NY-NYIS');

-- logs de consumo e calculo das emissões
CREATE TABLE IF NOT EXISTS consumption_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  site_id INT NOT NULL,
  occurred_at DATETIME NOT NULL,
  kwh DECIMAL(12,3) NOT NULL,
  ci_g_per_kwh INT NOT NULL,
  emissions_kg DECIMAL(12,3) NOT NULL,
  note VARCHAR(255) NULL,
  FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE,
  INDEX(site_id, occurred_at)
);
