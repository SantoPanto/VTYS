<?php
declare(strict_types=1);

/**
 * XSS korumalı HTML çıktı yardımcısı.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Oturum tabanlı tek seferlik bildirim mesajı ekler.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Bekleyen bildirim mesajlarını alır ve temizler.
 */
function consumeFlashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * PDO istisnalarını anlaşılır Türkçe hata mesajlarına dönüştürür.
 */
function getTurkishDbError(PDOException $e): string
{
    $driverCode = (int)($e->errorInfo[1] ?? 0);

    return match ($driverCode) {
        1062 => 'Bu birincil anahtar (kod veya numara) veritabanında zaten kayıtlı. Lütfen benzersiz bir değer giriniz.',
        1452 => 'İlişkili kayıt (Yabancı Anahtar / Foreign Key) bulunamadı. Lütfen geçerli bir şirket, yolcu veya uçuş seçiniz.',
        1451 => 'Bu kayıt başka tablolar tarafından kullanıldığı için silinemiyor.',
        1406 => 'Girilen metinlerden biri ilgili sütunun maksimum karakter uzunluğunu aşıyor.',
        1292 => 'Geçersiz tarih, saat veya sayısal değer formatı girdiniz.',
        1048 => 'Zorunlu alanlardan biri boş bırakılamaz.',
        default => 'Veritabanı işlemi sırasında bir hata oluştu: ' . $e->getMessage(),
    };
}

/**
 * Tüm 5 tabloya birbiriyle ilişkili örnek verileri yükler.
 *
 * @return array{inserted: int, reset: bool}
 */
function populateSampleData(PDO $pdo, bool $reset = false): array
{
    $inserted = 0;

    try {
        $pdo->beginTransaction();

        if ($reset) {
            // Foreign key sırasına göre çocuk tablolardan ebeveyn tablolara temizle
            $pdo->exec('DELETE FROM `REZERVASYON`');
            $pdo->exec('DELETE FROM `UCUS`');
            $pdo->exec('DELETE FROM `HAVAYOLU_TELEFON`');
            $pdo->exec('DELETE FROM `YOLCU`');
            $pdo->exec('DELETE FROM `HAVAYOLU_SIRKETI`');
        }

        $airlines = [
            ['THY', 'Türk Hava Yolları', 'Atatürk Havalimanı, Yeşilköy, Bakırköy / İstanbul'],
            ['PGS', 'Pegasus Hava Yolları', 'Aeropark, Yenişehir Mah. Osmanlı Blv. No:11, Pendik / İstanbul'],
            ['AJT', 'AJet Hava Taşımacılığı', 'Sabiha Gökçen Havalimanı, Pendik / İstanbul'],
            ['SXS', 'SunExpress', 'Yenigöl Mah. Nergiz Sok. No:84, Muratpaşa / Antalya'],
        ];
        $stmtAirline = $pdo->prepare(
            'INSERT IGNORE INTO `HAVAYOLU_SIRKETI` (`sirket_kodu`, `sirket_adi`, `adres`) VALUES (?, ?, ?)'
        );
        foreach ($airlines as $row) {
            $stmtAirline->execute($row);
            $inserted += $stmtAirline->rowCount();
        }

        $phones = [
            ['THY', '+90 212 444 0 849'],
            ['THY', '+90 850 333 0 849'],
            ['PGS', '+90 888 228 12 12'],
            ['PGS', '+90 216 560 70 00'],
            ['AJT', '+90 850 333 2 538'],
            ['SXS', '+90 444 0 797'],
        ];
        $stmtPhone = $pdo->prepare(
            'INSERT IGNORE INTO `HAVAYOLU_TELEFON` (`sirket_kodu`, `telefon_no`) VALUES (?, ?)'
        );
        foreach ($phones as $row) {
            $stmtPhone->execute($row);
            $inserted += $stmtPhone->rowCount();
        }

        $passengers = [
            ['12345678901', 'Ahmet Yılmaz', 29, 'Erkek', 'Çankaya Mah. Atatürk Bulvarı No:45, Ankara'],
            ['23456789012', 'Ayşe Demir', 34, 'Kadın', 'Alsancak Mah. Kıbrıs Şehitleri Cad. No:12, İzmir'],
            ['34567890123', 'Mehmet Kaya', 42, 'Erkek', 'Caferağa Mah. Moda Cad. No:88, Kadıköy / İstanbul'],
            ['45678901234', 'Zeynep Çelik', 24, 'Kadın', 'Muratpaşa Mah. Lara Cad. No:19, Antalya'],
        ];
        $stmtPassenger = $pdo->prepare(
            'INSERT IGNORE INTO `YOLCU` (`kimlik_no`, `ad`, `yas`, `cinsiyet`, `adres`) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($passengers as $row) {
            $stmtPassenger->execute($row);
            $inserted += $stmtPassenger->rowCount();
        }

        $flights = [
            ['TK2150', '2026-12-01 08:30:00', '2026-12-01 09:45:00', 'İstanbul (IST)', 'Ankara (ESB)', 'THY'],
            ['PC2014', '2026-12-02 14:15:00', '2026-12-02 15:35:00', 'İstanbul (SAW)', 'İzmir (ADB)', 'PGS'],
            ['VF3022', '2026-12-03 18:00:00', '2026-12-03 19:20:00', 'Ankara (ESB)', 'Antalya (AYT)', 'AJT'],
            ['XQ9012', '2026-12-04 11:10:00', '2026-12-04 12:30:00', 'Antalya (AYT)', 'İstanbul (SAW)', 'SXS'],
        ];
        $stmtFlight = $pdo->prepare(
            'INSERT IGNORE INTO `UCUS` (`ucus_no`, `kalkis_saati`, `varis_saati`, `kalkis_yeri`, `varis_yeri`, `sirket_kodu`) VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($flights as $row) {
            $stmtFlight->execute($row);
            $inserted += $stmtFlight->rowCount();
        }

        $reservations = [
            ['PNR1001', '2026-11-20', '12A', '12345678901', 'TK2150'],
            ['PNR1002', '2026-11-21', '04C', '23456789012', 'PC2014'],
            ['PNR1003', '2026-11-22', '18F', '34567890123', 'VF3022'],
            ['PNR1004', '2026-11-23', '07B', '45678901234', 'XQ9012'],
        ];
        $stmtRes = $pdo->prepare(
            'INSERT IGNORE INTO `REZERVASYON` (`rezervasyon_kodu`, `tarih`, `koltuk_no`, `kimlik_no`, `ucus_no`) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($reservations as $row) {
            $stmtRes->execute($row);
            $inserted += $stmtRes->rowCount();
        }

        $pdo->commit();
        return ['inserted' => $inserted, 'reset' => $reset];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Tüm tabloların mevcut kayıt sayılarını döndürür.
 */
function getTableCounts(PDO $pdo): array
{
    $tables = ['HAVAYOLU_SIRKETI', 'HAVAYOLU_TELEFON', 'YOLCU', 'UCUS', 'REZERVASYON'];
    $counts = [];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM `{$table}`");
        $counts[$table] = (int)$stmt->fetchColumn();
    }
    return $counts;
}
