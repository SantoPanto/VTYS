<?php
declare(strict_types=1);

/**
 * Veritabanı Bağlantısı ve Otomatik Kurulum (Docker / XAMPP / MySQL / MariaDB)
 * Performans için doğrudan veritabanına bağlanır; şema kontrolü oturum başına bir kez yapılır.
 */
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'havayolu_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '');

$dbConnectionError = null;
$pdo = null;

try {
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_PERSISTENT         => true,
    ];

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // 1049: Veritabanı henüz yoksa oluşturup bağlan
        if ((int)($e->errorInfo[1] ?? 0) === 1049) {
            $serverDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
            $pdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
            $pdo->exec(
                'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci'
            );
            $pdo->exec('USE `' . DB_NAME . '`');
            unset($_SESSION['schema_verified']);
        } else {
            throw $e;
        }
    }

    // Her istekte 5x CREATE TABLE DDL kilidi oluşturmamak için oturum başına bir kez şema kontrolü yap
    if (empty($_SESSION['schema_verified'])) {
        ensureSchema($pdo);
        $_SESSION['schema_verified'] = true;
    }
} catch (PDOException $e) {
    $dbConnectionError = $e->getMessage();
    $pdo = null;
}

/**
 * Veritabanı tablolarının ve performans indekslerinin varlığını garanti eder.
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
            PRIMARY KEY (`kimlik_no`),
            INDEX `idx_yolcu_ad` (`ad`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci",

        "CREATE TABLE IF NOT EXISTS `UCUS` (
            `ucus_no` VARCHAR(15) NOT NULL,
            `kalkis_saati` DATETIME NOT NULL,
            `varis_saati` DATETIME NOT NULL,
            `kalkis_yeri` VARCHAR(50) NOT NULL,
            `varis_yeri` VARCHAR(50) NOT NULL,
            `sirket_kodu` VARCHAR(10) NOT NULL,
            PRIMARY KEY (`ucus_no`),
            INDEX `idx_ucus_kalkis` (`kalkis_saati`),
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
            INDEX `idx_rez_tarih` (`tarih`),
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
