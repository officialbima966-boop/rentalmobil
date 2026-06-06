

CREATE DATABASE IF NOT EXISTS rentalmobil_rpl1;
USE rentalmobil_rpl1;

-- Tabel User
CREATE TABLE user (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100),
    username VARCHAR(50) UNIQUE,
    password VARCHAR(100),
    role ENUM('admin','penyewa')
);

-- Tabel Mobil
CREATE TABLE mobil (
    id_mobil INT AUTO_INCREMENT PRIMARY KEY,
    nama_mobil VARCHAR(100),
    jumlah INT,
    kondisi VARCHAR(50),
    harga_sewa INT
);

-- Tabel Penyewaan
CREATE TABLE penyewaan (
    id_sewa INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT,
    id_mobil INT,
    jumlah_sewa INT,
    tanggal_sewa DATE,
    tanggal_kembali DATE NULL,
    tanggal_pengembalian DATE NULL,
    status ENUM('disewa','dikembalikan') DEFAULT 'disewa',
    denda INT DEFAULT 0,
    FOREIGN KEY (id_user) REFERENCES user(id_user),
    FOREIGN KEY (id_mobil) REFERENCES mobil(id_mobil)
);


DELIMITER //
CREATE PROCEDURE sewa_mobil(
    IN p_id_user INT,
    IN p_id_mobil INT,
    IN p_jumlah INT,
    IN p_tanggal_kembali DATE
)
BEGIN
    DECLARE stok_tersedia INT;
    SELECT jumlah INTO stok_tersedia FROM mobil WHERE id_mobil = p_id_mobil;
    
    IF stok_tersedia >= p_jumlah THEN
        INSERT INTO penyewaan(id_user, id_mobil, jumlah_sewa, tanggal_sewa, tanggal_kembali, status)
        VALUES(p_id_user, p_id_mobil, p_jumlah, CURDATE(), p_tanggal_kembali, 'disewa');
        
        UPDATE mobil SET jumlah = jumlah - p_jumlah WHERE id_mobil = p_id_mobil;
        SELECT 'success' AS result, 'Penyewaan berhasil!' AS message;
    ELSE
        SELECT 'error' AS result, 'Stok mobil tidak mencukupi!' AS message;
    END IF;
END //
DELIMITER ;

DELIMITER //
CREATE PROCEDURE kembalikan_mobil(
    IN p_id_sewa INT
)
BEGIN
    DECLARE v_id_mobil INT;
    DECLARE v_jumlah_sewa INT;
    DECLARE v_tanggal_kembali DATE;
    DECLARE v_denda INT DEFAULT 0;
    DECLARE v_hari_telat INT DEFAULT 0;
    DECLARE v_harga_sewa INT;
    
    SELECT p.id_mobil, p.jumlah_sewa, p.tanggal_kembali, m.harga_sewa
    INTO v_id_mobil, v_jumlah_sewa, v_tanggal_kembali, v_harga_sewa
    FROM penyewaan p
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.id_sewa = p_id_sewa;
    
    IF CURDATE() > v_tanggal_kembali THEN
        SET v_hari_telat = DATEDIFF(CURDATE(), v_tanggal_kembali);
        SET v_denda = v_hari_telat * v_harga_sewa * 0.5;
    END IF;
    
    UPDATE penyewaan
    SET tanggal_pengembalian = CURDATE(),
        status = 'dikembalikan',
        denda = v_denda
    WHERE id_sewa = p_id_sewa;
    
    UPDATE mobil SET jumlah = jumlah + v_jumlah_sewa WHERE id_mobil = v_id_mobil;
    
    SELECT 'success' AS result, 
           CONCAT('Mobil berhasil dikembalikan. Denda: Rp ', FORMAT(v_denda, 0)) AS message,
           v_denda AS denda,
           v_hari_telat AS hari_telat;
END //
DELIMITER ;


DELIMITER //
CREATE FUNCTION status_mobil(jumlah INT)
RETURNS VARCHAR(20)
DETERMINISTIC
BEGIN
    DECLARE hasil VARCHAR(20);
    IF jumlah <= 0 THEN
        SET hasil = 'Tidak Tersedia';
    ELSE
        SET hasil = 'Tersedia';
    END IF;
    RETURN hasil;
END //
DELIMITER ;



-- Admin default: admin / admin123
INSERT INTO user (nama, username, password, role) VALUES
('Administrator', 'admin', MD5('admin123'), 'admin'),
('Budi Santoso', 'budi', MD5('budi123'), 'penyewa'),
('Siti Rahayu', 'siti', MD5('siti123'), 'penyewa');

-- Data mobil awal
INSERT INTO mobil (nama_mobil, jumlah, kondisi, harga_sewa) VALUES
('Toyota Avanza', 5, 'Baik', 300000),
('Honda Brio', 3, 'Baik', 250000),
('Mitsubishi Xpander', 2, 'Baik', 450000),
('Daihatsu Sigra', 4, 'Baik', 200000),
('Toyota Innova', 2, 'Baik', 500000);
