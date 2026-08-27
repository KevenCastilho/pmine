-- Criação do banco de dados
CREATE DATABASE IF NOT EXISTS painel_minecraft
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE painel_minecraft;

-- Tabela de usuários do painel
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  email VARCHAR(255),
  avatar_url VARCHAR(255),
  role ENUM('admin','mod','user') DEFAULT 'user',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL
);

-- Tabela de auditoria
CREATE TABLE audit_logs (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  action VARCHAR(128) NOT NULL,
  details TEXT,
  ip_origin VARCHAR(64),
  ip_lan VARCHAR(64),
  ip_version ENUM('IPv4','IPv6'),
  mac_address VARCHAR(64),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);