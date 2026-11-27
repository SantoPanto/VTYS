-- ============================================================================
-- VTYS Dönem Projesi: Havayolu Uçuş ve Rezervasyon Sistemi
-- Veritabanı: havayolu_db (3NF Uyumlu)
-- Karakter Seti: utf8mb4_turkish_ci (XAMPP / MariaDB / MySQL uyumlu)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `havayolu_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_turkish_ci;

USE `havayolu_db`;

-- ----------------------------------------------------------------------------
-- 1. HAVAYOLU_SIRKETI Tablosu
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `HAVAYOLU_SIRKETI` (
    `sirket_kodu` VARCHAR(10) NOT NULL,
    `sirket_adi` VARCHAR(100) NOT NULL,
    `adres` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`sirket_kodu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ----------------------------------------------------------------------------
-- 2. HAVAYOLU_TELEFON Tablosu (Çok Değerli Nitelik - 1NF Ayrımı)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `HAVAYOLU_TELEFON` (
    `sirket_kodu` VARCHAR(10) NOT NULL,
    `telefon_no` VARCHAR(20) NOT NULL,
    PRIMARY KEY (`sirket_kodu`, `telefon_no`),
    CONSTRAINT `fk_telefon_sirket`
        FOREIGN KEY (`sirket_kodu`)
        REFERENCES `HAVAYOLU_SIRKETI` (`sirket_kodu`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ----------------------------------------------------------------------------
-- 3. YOLCU Tablosu
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `YOLCU` (
    `kimlik_no` VARCHAR(11) NOT NULL,
    `ad` VARCHAR(100) NOT NULL,
    `yas` INT NOT NULL,
    `cinsiyet` VARCHAR(10) NOT NULL,
    `adres` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`kimlik_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ----------------------------------------------------------------------------
-- 4. UCUS Tablosu
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `UCUS` (
    `ucus_no` VARCHAR(15) NOT NULL,
    `kalkis_saati` DATETIME NOT NULL,
    `varis_saati` DATETIME NOT NULL,
    `kalkis_yeri` VARCHAR(50) NOT NULL,
    `varis_yeri` VARCHAR(50) NOT NULL,
    `sirket_kodu` VARCHAR(10) NOT NULL,
    PRIMARY KEY (`ucus_no`),
    CONSTRAINT `fk_ucus_sirket`
        FOREIGN KEY (`sirket_kodu`)
        REFERENCES `HAVAYOLU_SIRKETI` (`sirket_kodu`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ----------------------------------------------------------------------------
-- 5. REZERVASYON Tablosu
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `REZERVASYON` (
    `rezervasyon_kodu` VARCHAR(15) NOT NULL,
    `tarih` DATE NOT NULL,
    `koltuk_no` VARCHAR(5) NOT NULL,
    `kimlik_no` VARCHAR(11) NOT NULL,
    `ucus_no` VARCHAR(15) NOT NULL,
    PRIMARY KEY (`rezervasyon_kodu`),
    CONSTRAINT `fk_rezervasyon_yolcu`
        FOREIGN KEY (`kimlik_no`)
        REFERENCES `YOLCU` (`kimlik_no`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_rezervasyon_ucus`
        FOREIGN KEY (`ucus_no`)
        REFERENCES `UCUS` (`ucus_no`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ============================================================================
-- POPULATE: Örnek Veriler (Her tabloda en az 3 ilişkili kayıt)
-- ============================================================================

INSERT IGNORE INTO `HAVAYOLU_SIRKETI` (`sirket_kodu`, `sirket_adi`, `adres`) VALUES
('THY', 'Türk Hava Yolları', 'Atatürk Havalimanı, Yeşilköy, Bakırköy / İstanbul'),
('PGS', 'Pegasus Hava Yolları', 'Aeropark, Yenişehir Mah. Osmanlı Blv. No:11, Pendik / İstanbul'),
('AJT', 'AJet Hava Taşımacılığı', 'Sabiha Gökçen Havalimanı, Pendik / İstanbul'),
('SXS', 'SunExpress', 'Yenigöl Mah. Nergiz Sok. No:84, Muratpaşa / Antalya');

INSERT IGNORE INTO `HAVAYOLU_TELEFON` (`sirket_kodu`, `telefon_no`) VALUES
('THY', '+90 212 444 0 849'),
('THY', '+90 850 333 0 849'),
('PGS', '+90 888 228 12 12'),
('PGS', '+90 216 560 70 00'),
('AJT', '+90 850 333 2 538'),
('SXS', '+90 444 0 797');

INSERT IGNORE INTO `YOLCU` (`kimlik_no`, `ad`, `yas`, `cinsiyet`, `adres`) VALUES
('12345678901', 'Ahmet Yılmaz', 29, 'Erkek', 'Çankaya Mah. Atatürk Bulvarı No:45, Ankara'),
('23456789012', 'Ayşe Demir', 34, 'Kadın', 'Alsancak Mah. Kıbrıs Şehitleri Cad. No:12, İzmir'),
('34567890123', 'Mehmet Kaya', 42, 'Erkek', 'Caferağa Mah. Moda Cad. No:88, Kadıköy / İstanbul'),
('45678901234', 'Zeynep Çelik', 24, 'Kadın', 'Muratpaşa Mah. Lara Cad. No:19, Antalya');

INSERT IGNORE INTO `UCUS` (`ucus_no`, `kalkis_saati`, `varis_saati`, `kalkis_yeri`, `varis_yeri`, `sirket_kodu`) VALUES
('TK2150', '2026-12-01 08:30:00', '2026-12-01 09:45:00', 'İstanbul (IST)', 'Ankara (ESB)', 'THY'),
('PC2014', '2026-12-02 14:15:00', '2026-12-02 15:35:00', 'İstanbul (SAW)', 'İzmir (ADB)', 'PGS'),
('VF3022', '2026-12-03 18:00:00', '2026-12-03 19:20:00', 'Ankara (ESB)', 'Antalya (AYT)', 'AJT'),
('XQ9012', '2026-12-04 11:10:00', '2026-12-04 12:30:00', 'Antalya (AYT)', 'İstanbul (SAW)', 'SXS');

INSERT IGNORE INTO `REZERVASYON` (`rezervasyon_kodu`, `tarih`, `koltuk_no`, `kimlik_no`, `ucus_no`) VALUES
('PNR1001', '2026-11-20', '12A', '12345678901', 'TK2150'),
('PNR1002', '2026-11-21', '04C', '23456789012', 'PC2014'),
('PNR1003', '2026-11-22', '18F', '34567890123', 'VF3022'),
('PNR1004', '2026-11-23', '07B', '45678901234', 'XQ9012');
