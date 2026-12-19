-- Skema referensi MySQL / MariaDB untuk Daftar Nama Obat
-- Catatan: Aplikasi secara default berjalan dengan SQLite (data/obat.sqlite) yang dibuat otomatis.

CREATE DATABASE IF NOT EXISTS daftar_nama_obat
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE daftar_nama_obat;

CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL UNIQUE,
    deskripsi VARCHAR(255) NOT NULL DEFAULT '',
    warna VARCHAR(7) NOT NULL DEFAULT '#0f766e',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rumah_sakit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_rs VARCHAR(30) NOT NULL UNIQUE,
    nama_rs VARCHAR(150) NOT NULL UNIQUE,
    alamat VARCHAR(255) NOT NULL DEFAULT '',
    telepon VARCHAR(40) NOT NULL DEFAULT '',
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ruangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rumah_sakit_id INT NOT NULL,
    kode_ruangan VARCHAR(30) NOT NULL,
    nama_ruangan VARCHAR(150) NOT NULL,
    lantai VARCHAR(30) NOT NULL DEFAULT '',
    jenis_ruangan VARCHAR(60) NOT NULL DEFAULT 'Gudang Farmasi',
    penanggung_jawab VARCHAR(120) NOT NULL DEFAULT '',
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rs_kode_ruangan (rumah_sakit_id, kode_ruangan),
    CONSTRAINT fk_ruangan_rs
        FOREIGN KEY (rumah_sakit_id) REFERENCES rumah_sakit(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS obat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_obat VARCHAR(30) NOT NULL UNIQUE,
    nama_obat VARCHAR(150) NOT NULL,
    nama_generik VARCHAR(150) NOT NULL DEFAULT '',
    kategori_id INT NOT NULL,
    ruangan_id INT DEFAULT NULL,
    bentuk VARCHAR(50) NOT NULL DEFAULT 'Tablet',
    satuan VARCHAR(30) NOT NULL DEFAULT 'Strip',
    dosis VARCHAR(60) NOT NULL DEFAULT '',
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT NOT NULL DEFAULT 10,
    harga INT NOT NULL DEFAULT 0,
    tanggal_kedaluwarsa DATE DEFAULT NULL,
    produsen VARCHAR(120) NOT NULL DEFAULT '',
    lokasi_rak VARCHAR(50) NOT NULL DEFAULT '',
    golongan VARCHAR(50) NOT NULL DEFAULT 'Obat Bebas',
    catatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_obat_nama (nama_obat),
    INDEX idx_obat_golongan (golongan),
    INDEX idx_obat_exp (tanggal_kedaluwarsa),
    CONSTRAINT fk_obat_kategori
        FOREIGN KEY (kategori_id) REFERENCES kategori(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_obat_ruangan
        FOREIGN KEY (ruangan_id) REFERENCES ruangan(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO kategori (nama, deskripsi, warna) VALUES
('Analgesik & Antipiretik', 'Pereda nyeri dan penurun demam', '#0f766e'),
('Antibiotik', 'Obat untuk infeksi bakteri (sesuai resep dokter)', '#0369a1'),
('Vitamin & Suplemen', 'Penunjang daya tahan dan nutrisi tubuh', '#d97706'),
('Batuk & Flu', 'Meredakan batuk, pilek, dan hidung tersumbat', '#4f46e5'),
('Pencernaan', 'Obat maag, diare, mual, dan gangguan lambung', '#059669'),
('Alergi', 'Antihistamin untuk gatal dan reaksi alergi', '#be123c'),
('Antiseptik & Luka', 'Pembersih luka dan perawatan luar', '#64748b');

INSERT INTO rumah_sakit (kode_rs, nama_rs, alamat, telepon, keterangan) VALUES
('RS-001', 'RSUD Koja', 'Jl. Deli No. 4, RT.11/RW.7, Kel. Koja, Kec. Koja, Jakarta Utara 14220', '(021) 43938478', 'RSUD Kelas B milik Pemprov DKI Jakarta | WA Humas: 0821-2298-5653 / 0813-1791-919 | Website: https://rsudkoja.jakarta.go.id'),
('RS-002', 'RS Medika Nusantara', 'Jl. Jend. Sudirman No. 112, Jakarta', '(021) 5556789', 'Rumah sakit rujukan swasta'),
('RS-003', 'RS Citra Kasih', 'Jl. Ahmad Yani No. 28, Surabaya', '(031) 8284567', 'Rumah sakit umum dan klinik spesialis');
