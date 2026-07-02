-- SponsorMap Database SQL - Updated with Authentication & Settings
-- Created for SponsorMap application
-- MySQL / MariaDB compatible

-- Create database
CREATE DATABASE IF NOT EXISTS sponsormap_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Use database
USE sponsormap_db;

-- Drop tables if exists
DROP TABLE IF EXISTS sponsors;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS settings;

-- Create sponsors table (updated with jenis_pemberian)
CREATE TABLE sponsors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_perusahaan VARCHAR(255) NOT NULL,
    alamat TEXT NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    nama_kontak VARCHAR(255) NOT NULL,
    nomor_whatsapp VARCHAR(20),
    email VARCHAR(255),
    tier ENUM('Bronze', 'Silver', 'Gold', 'Platinum', 'Menyusul') NOT NULL DEFAULT 'Bronze',
    status ENUM('Belum Dihubungi', 'Sudah Dihubungi', 'Menunggu Respon', 'Tertarik', 'Ditolak', 'Deal') NOT NULL DEFAULT 'Belum Dihubungi',
    jenis_pemberian ENUM('Uang', 'Barang', 'Voucher', 'Jasa', 'Lainnya') DEFAULT NULL,
    jenis_pemberian_lainnya VARCHAR(255) DEFAULT NULL,
    nilai_pemberian DECIMAL(15,2) DEFAULT NULL,
    catatan TEXT,
    tanggal_followup_terakhir DATE,
    tanggal_followup_berikutnya DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create users table for authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    full_name VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'admin', 'panitia') NOT NULL DEFAULT 'panitia',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    photo VARCHAR(255) DEFAULT NULL,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create settings table
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, description) VALUES
('app_name', 'SponsorMap', 'Nama aplikasi'),
('app_version', '1.0.0', 'Versi aplikasi'),
('target_sponsorship', '100000000', 'Target sponsorship dalam Rupiah'),
('currency_symbol', 'Rp.', 'Simbol mata uang'),
('currency_position', 'before', 'Posisi simbol mata uang (before/after)'),
('default_latitude', '-8.6500', 'Default latitude untuk peta'),
('default_longitude', '115.2167', 'Default longitude untuk peta'),
('map_zoom', '12', 'Default zoom level peta');

-- Insert default admin user (password: admin123 - hashed with password_hash)
-- Note: These are proper bcrypt hashes generated with password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO users (username, password, email, full_name, role, status, photo) VALUES
('superadmin', '$2y$10$88WKNAu3BOJFK3GnC.JRR.hgz7QUZZwgAIPkcuIip4Zf61Wn9T84O', 'superadmin@sponsormap.com', 'Super Admin', 'superadmin', 'active', NULL),
('admin', '$2y$10$88WKNAu3BOJFK3GnC.JRR.hgz7QUZZwgAIPkcuIip4Zf61Wn9T84O', 'admin@sponsormap.com', 'Administrator', 'admin', 'active', NULL),
('panitia', '$2y$10$88WKNAu3BOJFK3GnC.JRR.hgz7QUZZwgAIPkcuIip4Zf61Wn9T84O', 'panitia@sponsormap.com', 'Panitia', 'panitia', 'active', NULL);

-- Insert dummy data - Sponsors around Denpasar, Bali (updated with jenis_pemberian)
INSERT INTO sponsors (nama_perusahaan, alamat, latitude, longitude, nama_kontak, nomor_whatsapp, email, tier, status, jenis_pemberian, nilai_pemberian, jenis_pemberian_lainnya, catatan, tanggal_followup_terakhir, tanggal_followup_berikutnya) VALUES
('PT Bali Media Komunikasi', 'Jl. Gatot Subroto No.100, Denpasar Barat, Bali', -8.6500, 115.2167, 'Pak Wayan', '081234567890', 'wayan@balimedia.com', 'Gold', 'Tertarik', 'Uang', 50000000.00, NULL, 'Minat tinggi untuk sponsorship event tahunan', '2026-06-25', '2026-07-05');

INSERT INTO sponsors (nama_perusahaan, alamat, latitude, longitude, nama_kontak, nomor_whatsapp, email, tier, status, jenis_pemberian, nilai_pemberian, jenis_pemberian_lainnya, catatan, tanggal_followup_terakhir, tanggal_followup_berikutnya) VALUES
('CV Denpasar Digital', 'Jl. Veteran No.50, Denpasar Timur, Bali', -8.6600, 115.2200, 'Bu Made', '081234567891', 'made@denpasardigital.id', 'Silver', 'Sudah Dihubungi', 'Barang', NULL, NULL, 'Perlu follow up untuk konfirmasi budget', '2026-06-28', '2026-07-02');

INSERT INTO sponsors (nama_perusahaan, alamat, latitude, longitude, nama_kontak, nomor_whatsapp, email, tier, status, jenis_pemberian, nilai_pemberian, jenis_pemberian_lainnya, catatan, tanggal_followup_terakhir, tanggal_followup_berikutnya) VALUES
('PT Tropical Tech Solutions', 'Jl. Danau Poso No.8, Sanur, Denpasar Selatan', -8.6800, 115.2600, 'Pak Ketut', '081234567892', 'ketut@tropicaltech.co.id', 'Platinum', 'Deal', 'Uang', 500000000.00, NULL, 'Kesepakatan sponsorship Rp 500.000.000', '2026-06-20', '2026-07-15');

INSERT INTO sponsors (nama_perusahaan, alamat, latitude, longitude, nama_kontak, nomor_whatsapp, email, tier, status, jenis_pemberian, nilai_pemberian, jenis_pemberian_lainnya, catatan, tanggal_followup_terakhir, tanggal_followup_berikutnya) VALUES
('UD Bali Craft', 'Jl. Teuku Umar No.150, Renon, Denpasar Selatan', -8.6700, 115.2300, 'Bu Ni Luh', '081234567893', 'niluh@balicraft.com', 'Bronze', 'Menunggu Respon', 'Voucher', NULL, NULL, 'Menunggu balasan email', '2026-06-27', '2026-07-07');

INSERT INTO sponsors (nama_perusahaan, alamat, latitude, longitude, nama_kontak, nomor_whatsapp, email, tier, status, jenis_pemberian, nilai_pemberian, jenis_pemberian_lainnya, catatan, tanggal_followup_terakhir, tanggal_followup_berikutnya) VALUES
('PT Nusantara Event Organizer', 'Jl. Kayu Aya No.32, Seminyak, Kuta, Bali', -8.6600, 115.1700, 'Pak Gede', '081234567894', 'gede@nusantaraevent.com', 'Gold', 'Ditolak', 'Lainnya', NULL, 'Jasa Event Organizer', 'Budget tidak tersedia untuk tahun ini', '2026-06-22', '2026-08-01');

INSERT INTO sponsors (nama_perusahaan, alamat, latitude, longitude, nama_kontak, nomor_whatsapp, email, tier, status, jenis_pemberian, nilai_pemberian, jenis_pemberian_lainnya, catatan, tanggal_followup_terakhir, tanggal_followup_berikutnya) VALUES
('PT Sari Roti Bali', 'Jl. Imam Bonjol No.200, Denpasar Barat', -8.6450, 115.2100, 'Bu Dewi', '081234567895', 'dewi@sariroti-bali.com', 'Menyusul', 'Belum Dihubungi', NULL, NULL, NULL, 'Calon sponsor baru, perlu konfirmasi jenis pemberian', NULL, '2026-07-10');

INSERT INTO sponsors (nama_perusahaan, alamat, latitude, longitude, nama_kontak, nomor_whatsapp, email, tier, status, jenis_pemberian, nilai_pemberian, jenis_pemberian_lainnya, catatan, tanggal_followup_terakhir, tanggal_followup_berikutnya) VALUES
('Bali Tourism Board', 'Jl. Sukarno Hatta No.1, Denpasar', -8.6550, 115.2150, 'Pak Nyoman', '081234567896', 'nyoman@balitourism.go.id', 'Platinum', 'Sudah Dihubungi', 'Uang', 250000000.00, NULL, 'Menunggu presentasi proposal', '2026-07-01', '2026-07-03');

INSERT INTO sponsors (nama_perusahaan, alamat, latitude, longitude, nama_kontak, nomor_whatsapp, email, tier, status, jenis_pemberian, nilai_pemberian, jenis_pemberian_lainnya, catatan, tanggal_followup_terakhir, tanggal_followup_berikutnya) VALUES
('Hotel Grand Bali', 'Jl. Hayam Wuruk No.250, Denpasar', -8.6650, 115.2250, 'Bu Sari', '081234567897', 'sari@grandbali.com', 'Gold', 'Tertarik', 'Barang', NULL, NULL, 'Minat untuk sponsorship kamar', '2026-06-30', '2026-07-04');

INSERT INTO sponsors (nama_perusahaan, alamat, latitude, longitude, nama_kontak, nomor_whatsapp, email, tier, status, jenis_pemberian, nilai_pemberian, jenis_pemberian_lainnya, catatan, tanggal_followup_terakhir, tanggal_followup_berikutnya) VALUES
('PT Bali Agung Media', 'Jl. WR Supratman No.100, Kesiman, Denpasar Timur', -8.6400, 115.2300, 'Pak Made', '081234567898', 'made@baliagungmedia.id', 'Bronze', 'Belum Dihubungi', NULL, NULL, NULL, 'List kontak dari referensi', NULL, '2026-07-08');

INSERT INTO sponsors (nama_perusahaan, alamat, latitude, longitude, nama_kontak, nomor_whatsapp, email, tier, status, jenis_pemberian, nilai_pemberian, jenis_pemberian_lainnya, catatan, tanggal_followup_terakhir, tanggal_followup_berikutnya) VALUES
('CV Island Promo', 'Jl. Niti Mandala No.50, Panjer, Denpasar Selatan', -8.6900, 115.2400, 'Bu Ketut', '081234567899', 'ketut@islandpromo.com', 'Silver', 'Sudah Dihubungi', 'Voucher', NULL, NULL, 'Perlu nego ulang', '2026-06-29', '2026-07-06');

-- Create index for better performance
CREATE INDEX idx_nama_perusahaan ON sponsors(nama_perusahaan);
CREATE INDEX idx_tier ON sponsors(tier);
CREATE INDEX idx_status ON sponsors(status);
CREATE INDEX idx_tanggal_followup ON sponsors(tanggal_followup_berikutnya);
CREATE INDEX idx_jenis_pemberian ON sponsors(jenis_pemberian);

CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_status ON users(status);

CREATE INDEX idx_settings_key ON settings(setting_key);

-- Show summary
SELECT 'Database created successfully with authentication and settings' as message, COUNT(*) as total_sponsors FROM sponsors;
