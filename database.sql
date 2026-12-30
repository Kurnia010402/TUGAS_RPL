-- Import lewat phpMyAdmin / MySQL: SOURCE database.sql;
CREATE DATABASE IF NOT EXISTS spk_wifi CHARACTER SET utf8mb4;
USE spk_wifi;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL DEFAULT 'Warga'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kriteria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS provider (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS perbandingan_kriteria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kriteria1_id INT NOT NULL,
  kriteria2_id INT NOT NULL,
  nilai DOUBLE NOT NULL DEFAULT 1,
  UNIQUE KEY uq_pk (kriteria1_id, kriteria2_id),
  FOREIGN KEY (kriteria1_id) REFERENCES kriteria(id) ON DELETE CASCADE,
  FOREIGN KEY (kriteria2_id) REFERENCES kriteria(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS perbandingan_provider (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kriteria_id INT NOT NULL,
  provider1_id INT NOT NULL,
  provider2_id INT NOT NULL,
  nilai DOUBLE NOT NULL DEFAULT 1,
  UNIQUE KEY uq_pp (kriteria_id, provider1_id, provider2_id),
  FOREIGN KEY (kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE,
  FOREIGN KEY (provider1_id) REFERENCES provider(id) ON DELETE CASCADE,
  FOREIGN KEY (provider2_id) REFERENCES provider(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hasil_ranking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  provider_id INT NOT NULL,
  skor DOUBLE NOT NULL,
  peringkat INT NOT NULL,
  tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (provider_id) REFERENCES provider(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO kriteria (kode, nama) VALUES
 ('C1','Kecepatan Internet'),('C2','Stabilitas Jaringan'),('C3','Biaya Langganan'),
 ('C4','Kualitas Layanan Pelanggan'),('C5','Jangkauan Jaringan');
INSERT IGNORE INTO provider (kode, nama) VALUES
 ('A1','Indihome'),('A2','Bnetfit'),('A3','MyRepublic');
-- User default dibuat otomatis saat pertama membuka login.php: warga / warga123

CREATE TABLE IF NOT EXISTS laporan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jenis VARCHAR(50) NOT NULL,
  nama_pengguna VARCHAR(100) NOT NULL,
  tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
