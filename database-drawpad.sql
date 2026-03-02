-- Buat database jika belum ada
CREATE DATABASE IF NOT EXISTS rehabilitasi_rs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE rehabilitasi_rs;

-- Buat tabel program_terapi
CREATE TABLE IF NOT EXISTS program_terapi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_rm VARCHAR(20) NOT NULL,
    nama_pasien VARCHAR(100) NOT NULL,
    tgl_lahir VARCHAR(20) NOT NULL, -- Diubah dari DATE ke VARCHAR
    alamat TEXT,
    regno VARCHAR(50) NOT NULL UNIQUE, -- Diubah dari reg_no ke regno
    subjective TEXT,
    objective TEXT,
    assessment TEXT,
    `procedure` TEXT,
    tempat VARCHAR(100),
    tanggal VARCHAR(20), -- Diubah dari DATE ke VARCHAR
    dokter_nama VARCHAR(100),
    tim_nama VARCHAR(100),
    dokter_signature LONGTEXT,
    tim_signature LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_regno (regno),
    INDEX idx_no_rm (no_rm),
    INDEX idx_nama (nama_pasien)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;