<?php
declare(strict_types=1);

/**
 * Veritabanı Bağlantısı ve Otomatik Kurulum (XAMPP / MySQL / MariaDB)
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'havayolu_db');
define('DB_USER', 'root');
define('DB_PASS', '');

$dbConnectionError = null;
$pdo = null;

try {
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    // Önce veritabanı olmadan sunucuya bağlan ve veritabanı yoksa otomatik oluştur
    $serverDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
    $pdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);

    $pdo->exec(
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci'
    );
    $pdo->exec('USE `' . DB_NAME . '`');
    $pdo->exec("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_turkish_ci'");

    // Tablolar mevcut değilse otomatik oluştur (3NF şeması)
    ensureSchema($pdo);
} catch (PDOException $e) {
    $dbConnectionError = $e->getMessage();
    $pdo = null;
}

/**
 * Veritabanı tablolarının varlığını garanti eder.
 */
function ensureSchema(PDO $pdo): void
{
    $queries = [
        "CREATE TABLE IF NOT EXISTS `HAVAYOLU_SIRKETI` (
            `sirket_kodu` VARCHAR(10) NOT NULL,
            `sirket_adi` VARCHAR(100) NOT NULL,
            `adres` VARCHAR(255) NOT NULL,
            PRIMARY KEY (`sirket_kodu`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci",

        "CREATE TABLE IF NOT EXISTS `HAVAYOLU_TELEFON` (
            `sirket_kodu` VARCHAR(10) NOT NULL,
            `telefon_no` VARCHAR(20) NOT NULL,
            PRIMARY KEY (`sirket_kodu`, `telefon_no`),
            CONSTRAINT `fk_telefon_sirket`
                FOREIGN KEY (`sirket_kodu`)
                REFERENCES `HAVAYOLU_SIRKETI` (`sirket_kodu`)
                ON DELETE CASCADE
                ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci",

        "CREATE TABLE IF NOT EXISTS `YOLCU` (
            `kimlik_no` VARCHAR(11) NOT NULL,
            `ad` VARCHAR(100) NOT NULL,
            `yas` INT NOT NULL,
            `cinsiyet` VARCHAR(10) NOT NULL,
            `adres` VARCHAR(255) NOT NULL,
            PRIMARY KEY (`kimlik_no`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci",

        "CREATE TABLE IF NOT EXISTS `UCUS` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci",

        "CREATE TABLE IF NOT EXISTS `REZERVASYON` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci",
    ];

    foreach ($queries as $sql) {
        $pdo->exec($sql);
    }
}
