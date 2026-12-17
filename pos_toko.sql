-- =========================================================
-- SISTEM POINT OF SALES (POS / KASIR TOKO)
-- Import file ini melalui phpMyAdmin (database: pos_toko)
-- Login awal: username = admin | password = admin123
-- =========================================================
CREATE DATABASE IF NOT EXISTS pos_toko CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pos_toko;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS transaksi_detail, transaksi, stok_masuk, produk, kategori, pelanggan, supplier, admin;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE,
  keterangan VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE produk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL UNIQUE,
  nama VARCHAR(150) NOT NULL,
  kategori_id INT NULL,
  harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0,
  harga_jual DECIMAL(12,2) NOT NULL DEFAULT 0,
  stok INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_produk_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  telp VARCHAR(20) NULL,
  alamat VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE supplier (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  telp VARCHAR(20) NULL,
  alamat VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE stok_masuk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  produk_id INT NOT NULL,
  supplier_id INT NULL,
  qty INT NOT NULL,
  keterangan VARCHAR(255) NULL,
  tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_stokmasuk_produk FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE CASCADE,
  CONSTRAINT fk_stokmasuk_supplier FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
  tanggal DATETIME NOT NULL,
  pelanggan_id INT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  diskon DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  metode ENUM('tunai','transfer','qris') NOT NULL,
  bayar DECIMAL(12,2) NOT NULL DEFAULT 0,
  kembali DECIMAL(12,2) NOT NULL DEFAULT 0,
  admin_id INT NULL,
  CONSTRAINT fk_transaksi_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id) ON DELETE SET NULL,
  CONSTRAINT fk_transaksi_admin FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE transaksi_detail (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_id INT NOT NULL,
  produk_id INT NULL,
  nama_produk VARCHAR(150) NOT NULL,
  harga DECIMAL(12,2) NOT NULL,
  qty INT NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_detail_transaksi FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
  CONSTRAINT fk_detail_produk FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Data awal
INSERT INTO admin (username, password, nama) VALUES
('admin', '$2b$10$mW1WNRgN2q4yHae2t5hEyuNXGxxKnbYGGVuO2/d9ms0warDGRll22', 'Administrator');

INSERT INTO kategori (nama, keterangan) VALUES
('Makanan', 'Makanan ringan dan kebutuhan pokok'),
('Minuman', 'Minuman kemasan dan botol'),
('Rokok', 'Produk tembakau'),
('Kebersihan', 'Perlengkapan rumah tangga'),
('Lainnya', 'Produk lain');

INSERT INTO produk (kode, nama, kategori_id, harga_beli, harga_jual, stok) VALUES
('BRG001', 'Indomie Goreng', 1, 2800, 3500, 120),
('BRG002', 'Teh Botol Sosro 450ml', 2, 3500, 4500, 60),
('BRG003', 'Aqua 600ml', 2, 3000, 4000, 80),
('BRG004', 'Roti Tawar Sari Roti', 1, 11000, 13500, 25),
('BRG005', 'Sabun Lifebuoy 85g', 4, 3800, 5000, 40),
('BRG006', 'Kopi Kapal Api Sachet', 1, 1200, 1800, 200),
('BRG007', 'Susu Ultra 250ml', 2, 4500, 6000, 3);

INSERT INTO pelanggan (nama, telp, alamat) VALUES
('Umum', '-', '-'),
('Budi Santoso', '081234567890', 'Cileungsir, Bogor');

INSERT INTO supplier (nama, telp, alamat) VALUES
('PT Distribusi Sejahtera', '021-5550101', 'Bekasi'),
('CV Sumber Rejeki', '021-5550202', 'Bogor');
