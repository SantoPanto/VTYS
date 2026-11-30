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
 * İlgili sekmede son çalıştırılan SQL sorgusunu oturuma kaydeder.
 */
function setLastSql(string $tab, string $sql): void
{
    $_SESSION['last_sql'][$tab] = $sql;
}

/**
 * İlgili sekmede son çalıştırılan SQL sorgusunu döndürür (görüntüleme için).
 */
function getLastSql(string $tab): ?string
{
    return $_SESSION['last_sql'][$tab] ?? null;
}

/**
 * SQL önizleme/log için değerleri güvenli tek tırnak içine alır.
 */
function sqlLit(mixed $val): string
{
    if (is_int($val) || is_float($val)) {
        return (string)$val;
    }
    return "'" . str_replace("'", "''", (string)$val) . "'";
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
 * Toplu (batch) INSERT IGNORE yardımcı fonksiyonu.
 * Binlerce kaydı tek tek yerine 250'lik paketler halinde milisaniyeler içinde ekler.
 */
function batchInsertIgnore(PDO $pdo, string $table, array $columns, array $rows, int $chunkSize = 250): int
{
    if (empty($rows)) {
        return 0;
    }

    $inserted = 0;
    $colList = implode(', ', array_map(static fn(string $c): string => "`{$c}`", $columns));
    $rowPlaceholder = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';

    foreach (array_chunk($rows, $chunkSize) as $chunk) {
        $placeholders = implode(', ', array_fill(0, count($chunk), $rowPlaceholder));
        $sql = "INSERT IGNORE INTO `{$table}` ({$colList}) VALUES {$placeholders}";
        $params = [];
        foreach ($chunk as $row) {
            foreach ($row as $val) {
                $params[] = $val;
            }
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $inserted += $stmt->rowCount();
    }

    return $inserted;
}

/**
 * Tüm 5 tablodaki verileri Foreign Key sırasına uygun olarak sıfırlar (mock veri yüklemez).
 */
function resetAllData(PDO $pdo): int
{
    $deleted = 0;
    try {
        $pdo->beginTransaction();
        foreach (['REZERVASYON', 'UCUS', 'HAVAYOLU_TELEFON', 'YOLCU', 'HAVAYOLU_SIRKETI'] as $table) {
            $deleted += (int)$pdo->exec("DELETE FROM `{$table}`");
        }
        $pdo->commit();
        return $deleted;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Tüm 5 tabloya birbiriyle ilişkili, gerçekçi ve çeşitlendirilmiş örnek verileri yükler:
 * 10 şirket, 25 telefon, 180 uçuş, 2500 yolcu, 4500 rezervasyon (her uçuşta farklı doluluk & benzersiz koltuklar).
 *
 * @return array{inserted: int, details: array<string, int>}
 */
function populateSampleData(PDO $pdo): array
{
    mt_srand(20261130);

    // 1) 10 Havayolu Şirketi
    $airlines = [
        ['THY', 'Türk Hava Yolları', 'Atatürk Havalimanı, Yeşilköy, Bakırköy / İstanbul'],
        ['PGS', 'Pegasus Hava Yolları', 'Aeropark, Yenişehir Mah. Osmanlı Blv. No:11, Pendik / İstanbul'],
        ['AJT', 'AJet Hava Taşımacılığı', 'Sabiha Gökçen Havalimanı, Pendik / İstanbul'],
        ['SXS', 'SunExpress', 'Yenigöl Mah. Nergiz Sok. No:84, Muratpaşa / Antalya'],
        ['CAI', 'Corendon Airlines', 'Güzeloluk Mah. 1879 Sok. No:148, Muratpaşa / Antalya'],
        ['FHY', 'Freebird Airlines', 'Yeşilköy Mah. Atatürk Cad. No:12, Bakırköy / İstanbul'],
        ['TWI', 'Tailwind Airlines', 'Yeşilköy Mah. Dünya Ticaret Merkezi A2 Blok, Bakırköy / İstanbul'],
        ['MNB', 'MNG Airlines', 'Atatürk Havalimanı Kargo Terminali, Bakırköy / İstanbul'],
        ['BBN', 'BBN Airlines', 'Yenişehir Mah. Dedepaşa Cad. No:19, Pendik / İstanbul'],
        ['SFY', 'Southwind Airlines', 'Yenigöl Mah. Serik Cad. No:302, Muratpaşa / Antalya'],
    ];

    // 2) 25 Telefon Numarası
    $phones = [
        ['THY', '+90 212 444 0 849'],
        ['THY', '+90 850 333 0 849'],
        ['THY', '+90 212 463 63 63'],
        ['PGS', '+90 888 228 12 12'],
        ['PGS', '+90 216 560 70 00'],
        ['PGS', '+90 850 250 67 02'],
        ['AJT', '+90 850 333 2 538'],
        ['AJT', '+90 216 588 88 00'],
        ['AJT', '+90 212 444 2 538'],
        ['SXS', '+90 444 0 797'],
        ['SXS', '+90 242 310 26 26'],
        ['SXS', '+90 850 399 0 797'],
        ['CAI', '+90 444 4 737'],
        ['CAI', '+90 242 444 4 737'],
        ['CAI', '+90 242 320 06 00'],
        ['FHY', '+90 212 663 77 77'],
        ['FHY', '+90 212 465 55 00'],
        ['TWI', '+90 212 465 36 00'],
        ['TWI', '+90 212 465 36 01'],
        ['MNB', '+90 212 468 05 00'],
        ['MNB', '+90 212 468 05 01'],
        ['BBN', '+90 216 999 42 26'],
        ['BBN', '+90 216 999 42 27'],
        ['SFY', '+90 242 320 90 00'],
        ['SFY', '+90 850 777 0 790'],
    ];

    // 3) 180 Uçuş (10 şirket x 18 uçuş, 20 farklı yurt içi & yurt dışı havalimanı)
    $airports = [
        'İstanbul (IST)', 'İstanbul (SAW)', 'Ankara (ESB)', 'İzmir (ADB)',
        'Antalya (AYT)', 'Trabzon (TZX)', 'Çukurova (COV)', 'Gaziantep (GZT)',
        'Dalaman (DLM)', 'Bodrum (BJV)', 'Kayseri (ASR)', 'Samsun (SZF)',
        'Erzurum (ERZ)', 'Van (VAN)', 'Diyarbakır (DIY)', 'Hatay (HTY)',
        'Konya (KYA)', 'Londra (LHR)', 'Frankfurt (FRA)', 'Amsterdam (AMS)',
    ];
    $intlAirports = ['Londra (LHR)', 'Frankfurt (FRA)', 'Amsterdam (AMS)'];
    $flightPrefixes = [
        'THY' => 'TK', 'PGS' => 'PC', 'AJT' => 'VF', 'SXS' => 'XQ', 'CAI' => 'XC',
        'FHY' => 'FH', 'TWI' => 'TI', 'MNB' => 'MB', 'BBN' => 'B5', 'SFY' => '2S',
    ];

    $flights = [];
    $flightMeta = []; // [ucus_no, depTs]
    $baseDate = strtotime('2026-12-01 00:00:00');
    $airportCount = count($airports);

    foreach ($airlines as $aIdx => $airline) {
        $code = $airline[0];
        $prefix = $flightPrefixes[$code];
        for ($i = 1; $i <= 18; $i++) {
            $ucusNo = sprintf('%s%04d', $prefix, 1000 + ($aIdx * 30) + $i);

            $depIdx = mt_rand(0, $airportCount - 1);
            do {
                $arrIdx = mt_rand(0, $airportCount - 1);
            } while ($arrIdx === $depIdx);

            $depAirport = $airports[$depIdx];
            $arrAirport = $airports[$arrIdx];

            $dayOffset = mt_rand(0, 14);
            $hour = mt_rand(6, 22);
            $minute = [0, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55][mt_rand(0, 10)];
            $depTs = $baseDate + ($dayOffset * 86400) + ($hour * 3600) + ($minute * 60);

            $isIntl = in_array($depAirport, $intlAirports, true) || in_array($arrAirport, $intlAirports, true);
            $durationMin = $isIntl ? mt_rand(175, 245) : mt_rand(55, 115);
            $arrTs = $depTs + ($durationMin * 60);

            $flights[] = [
                $ucusNo,
                date('Y-m-d H:i:s', $depTs),
                date('Y-m-d H:i:s', $arrTs),
                $depAirport,
                $arrAirport,
                $code,
            ];
            $flightMeta[] = ['ucus_no' => $ucusNo, 'dep_ts' => $depTs];
        }
    }

    // 4) 2500 Yolcu
    $maleNames = [
        'Ahmet', 'Mehmet', 'Mustafa', 'Ali', 'Hüseyin', 'Hasan', 'İbrahim', 'İsmail', 'Osman', 'Yusuf',
        'Murat', 'Ömer', 'Ramazan', 'Halil', 'Süleyman', 'Abdullah', 'Mahmut', 'Recep', 'Salih', 'Fatih',
        'Emre', 'Burak', 'Furkan', 'Enes', 'Kerem', 'Kaan', 'Mert', 'Berk', 'Can', 'Oğuzhan',
        'Serkan', 'Volkan', 'Onur', 'Uğur', 'Tarik', 'Barış', 'Cem', 'Tolga', 'Sinan', 'Erhan',
    ];
    $femaleNames = [
        'Ayşe', 'Fatma', 'Emine', 'Hatice', 'Zeynep', 'Elif', 'Meryem', 'Şerife', 'Zehra', 'Sultan',
        'Hanife', 'Merve', 'Havva', 'Zeliha', 'Esra', 'Fadime', 'Özlem', 'Hacer', 'Yasemin', 'Hülya',
        'Büşra', 'Kübra', 'Seda', 'Selin', 'İrem', 'Ece', 'Ceren', 'Melis', 'Deniz', 'Derya',
        'Gizem', 'Damla', 'Pınar', 'Tuğçe', 'Aslı', 'Berna', 'Nihan', 'Başak', 'Ezgi', 'Sevgi',
    ];
    $lastNames = [
        'Yılmaz', 'Kaya', 'Demir', 'Çelik', 'Şahin', 'Yıldız', 'Yıldırım', 'Öztürk', 'Aydın', 'Özdemir',
        'Arslan', 'Doğan', 'Kılıç', 'Aslan', 'Çetin', 'Kara', 'Koç', 'Kurt', 'Özkan', 'Şimşek',
        'Polat', 'Özcan', 'Korkmaz', 'Çakır', 'Erdoğan', 'Yavuz', 'Can', 'Acar', 'Şen', 'Aktaş',
        'Güler', 'Yalçın', 'Güneş', 'Bozkurt', 'Bulut', 'Keskin', 'Ünal', 'Turan', 'Gül', 'Özer',
        'Işık', 'Kaplan', 'Avcı', 'Sarı', 'Tekin', 'Taş', 'Köse', 'Yüksel', 'Ateş', 'Coşkun',
    ];
    $cities = [
        'İstanbul', 'Ankara', 'İzmir', 'Antalya', 'Bursa', 'Adana', 'Konya', 'Gaziantep',
        'Trabzon', 'Kayseri', 'Eskişehir', 'Samsun', 'Mersin', 'Muğla', 'Denizli', 'Kocaeli',
        'Sakarya', 'Tekirdağ', 'Balıkesir', 'Manisa', 'Aydın', 'Hatay', 'Malatya', 'Erzurum',
    ];
    $districts = [
        'Merkez Mah.', 'Atatürk Cad.', 'Cumhuriyet Bulvarı', 'İstiklal Sok.', 'Hürriyet Mah.',
        'Barış Cad.', 'Yenişehir Mah.', 'Bahçelievler Mah.', 'Yıldız Sok.', 'Çamlık Cad.',
        'Karşıyaka Mah.', 'Gülbahçe Sok.', 'Zafer Cad.', 'Fatih Mah.', 'Fevzi Çakmak Blv.',
    ];

    $passengers = [];
    $passengerIds = [];
    $maleCount = count($maleNames);
    $femaleCount = count($femaleNames);
    $lastCount = count($lastNames);
    $cityCount = count($cities);
    $distCount = count($districts);

    for ($i = 1; $i <= 2500; $i++) {
        $kimlikNo = sprintf('100000%05d', $i);
        $isFemale = (mt_rand(0, 1) === 1);
        $firstName = $isFemale
            ? $femaleNames[mt_rand(0, $femaleCount - 1)]
            : $maleNames[mt_rand(0, $maleCount - 1)];
        $lastName = $lastNames[mt_rand(0, $lastCount - 1)];
        $yas = mt_rand(18, 76);
        $cinsiyet = $isFemale ? 'Kadın' : 'Erkek';
        $city = $cities[mt_rand(0, $cityCount - 1)];
        $dist = $districts[mt_rand(0, $distCount - 1)];
        $no = mt_rand(1, 185);
        $adres = "{$dist} No:{$no}, {$city}";

        $passengers[] = [$kimlikNo, "{$firstName} {$lastName}", $yas, $cinsiyet, $adres];
        $passengerIds[] = $kimlikNo;
    }

    // 5) 4500 Rezervasyon — Her uçuşta farklı doluluk oranı (6..135 koltuk) ve %100 benzersiz koltuklar!
    $allSeats = [];
    $seatLetters = ['A', 'B', 'C', 'D', 'E', 'F'];
    for ($row = 1; $row <= 30; $row++) {
        foreach ($seatLetters as $col) {
            $allSeats[] = sprintf('%02d%s', $row, $col);
        }
    }

    // 180 uçuşa toplam tam 4500 rezervasyon dağıt (gerçekçi değişken doluluklar)
    $flightCount = count($flightMeta);
    $targetTotal = 4500;
    $weights = [];
    $weightSum = 0;
    for ($f = 0; $f < $flightCount; $f++) {
        // Bazı uçuşlar sakin (6-18), bazıları orta (20-45), bazıları yoğun (50-125)
        $tier = mt_rand(1, 100);
        if ($tier <= 35) {
            $w = mt_rand(6, 16);
        } elseif ($tier <= 80) {
            $w = mt_rand(18, 42);
        } else {
            $w = mt_rand(48, 115);
        }
        $weights[$f] = $w;
        $weightSum += $w;
    }

    $occupancies = [];
    $assignedSum = 0;
    for ($f = 0; $f < $flightCount; $f++) {
        $occ = max(4, min(160, (int)round(($weights[$f] / $weightSum) * $targetTotal)));
        $occupancies[$f] = $occ;
        $assignedSum += $occ;
    }
    // Toplamı tam 4500'e dengele
    while ($assignedSum !== $targetTotal) {
        $idx = mt_rand(0, $flightCount - 1);
        if ($assignedSum < $targetTotal && $occupancies[$idx] < 165) {
            $occupancies[$idx]++;
            $assignedSum++;
        } elseif ($assignedSum > $targetTotal && $occupancies[$idx] > 4) {
            $occupancies[$idx]--;
            $assignedSum--;
        }
    }

    $reservations = [];
    $passengerCount = count($passengerIds);
    $pnrCounter = 10001;

    for ($f = 0; $f < $flightCount; $f++) {
        $ucusNo = $flightMeta[$f]['ucus_no'];
        $depTs = $flightMeta[$f]['dep_ts'];
        $occ = $occupancies[$f];

        // Bu uçuş için koltukları karıştır ve ilk $occ benzersiz koltuğu al
        $seatsPool = $allSeats;
        for ($s = count($seatsPool) - 1; $s > 0; $s--) {
            $j = mt_rand(0, $s);
            [$seatsPool[$s], $seatsPool[$j]] = [$seatsPool[$j], $seatsPool[$s]];
        }

        // Aynı uçuşta aynı yolcuya çift bilet yazmamak için benzersiz yolcular seç
        $usedPassengers = [];
        for ($k = 0; $k < $occ; $k++) {
            do {
                $pIdx = mt_rand(0, $passengerCount - 1);
            } while (isset($usedPassengers[$pIdx]));
            $usedPassengers[$pIdx] = true;

            $rezKodu = sprintf('PNR%05d', $pnrCounter++);
            $daysBefore = mt_rand(1, 35);
            $tarih = date('Y-m-d', $depTs - ($daysBefore * 86400));
            $koltukNo = $seatsPool[$k];
            $kimlikNo = $passengerIds[$pIdx];

            $reservations[] = [$rezKodu, $tarih, $koltukNo, $kimlikNo, $ucusNo];
        }
    }

    try {
        $pdo->beginTransaction();

        $details = [];
        $details['HAVAYOLU_SIRKETI'] = batchInsertIgnore($pdo, 'HAVAYOLU_SIRKETI', ['sirket_kodu', 'sirket_adi', 'adres'], $airlines, 500);
        $details['HAVAYOLU_TELEFON'] = batchInsertIgnore($pdo, 'HAVAYOLU_TELEFON', ['sirket_kodu', 'telefon_no'], $phones, 500);
        $details['YOLCU'] = batchInsertIgnore($pdo, 'YOLCU', ['kimlik_no', 'ad', 'yas', 'cinsiyet', 'adres'], $passengers, 500);
        $details['UCUS'] = batchInsertIgnore($pdo, 'UCUS', ['ucus_no', 'kalkis_saati', 'varis_saati', 'kalkis_yeri', 'varis_yeri', 'sirket_kodu'], $flights, 500);
        $details['REZERVASYON'] = batchInsertIgnore($pdo, 'REZERVASYON', ['rezervasyon_kodu', 'tarih', 'koltuk_no', 'kimlik_no', 'ucus_no'], $reservations, 500);

        $pdo->commit();

        return [
            'inserted' => array_sum($details),
            'details'  => $details,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Tüm tabloların mevcut kayıt sayılarını tek bir UNION ALL sorgusuyla hızlıca döndürür.
 */
function getTableCounts(PDO $pdo): array
{
    $sql = "SELECT 'HAVAYOLU_SIRKETI' AS tbl, COUNT(*) AS cnt FROM `HAVAYOLU_SIRKETI`
            UNION ALL SELECT 'HAVAYOLU_TELEFON', COUNT(*) FROM `HAVAYOLU_TELEFON`
            UNION ALL SELECT 'YOLCU', COUNT(*) FROM `YOLCU`
            UNION ALL SELECT 'UCUS', COUNT(*) FROM `UCUS`
            UNION ALL SELECT 'REZERVASYON', COUNT(*) FROM `REZERVASYON`";
    $rows = $pdo->query($sql)->fetchAll();
    $counts = [
        'HAVAYOLU_SIRKETI' => 0,
        'HAVAYOLU_TELEFON' => 0,
        'YOLCU' => 0,
        'UCUS' => 0,
        'REZERVASYON' => 0,
    ];
    foreach ($rows as $row) {
        $counts[$row['tbl']] = (int)$row['cnt'];
    }
    return $counts;
}

/**
 * Bootstrap 5 sayfalama (pagination) HTML'i üretir.
 * Aktif arama/filtre parametrelerini tüm sayfa linklerinde korur.
 */
function renderPagination(int $currentPage, int $totalPages, array $queryParams, string $pageParam = 'page'): string
{
    if ($totalPages <= 1) {
        return '';
    }

    $buildUrl = static function (int $p) use ($queryParams, $pageParam): string {
        $params = $queryParams;
        $params[$pageParam] = $p;
        return 'index.php?' . http_build_query($params);
    };

    $html = '<nav aria-label="Sayfalama"><ul class="pagination pagination-sm mb-0 flex-wrap justify-content-end">';

    // Önceki
    $prevDisabled = $currentPage <= 1 ? ' disabled' : '';
    $prevHref = $currentPage > 1 ? e($buildUrl($currentPage - 1)) : '#';
    $html .= "<li class=\"page-item{$prevDisabled}\"><a class=\"page-link\" href=\"{$prevHref}\">&laquo;</a></li>";

    // Sayfa penceresi (ellipsis ile)
    $window = 2;
    $pagesToShow = [1, $totalPages];
    for ($i = max(1, $currentPage - $window); $i <= min($totalPages, $currentPage + $window); $i++) {
        $pagesToShow[] = $i;
    }
    $pagesToShow = array_values(array_unique($pagesToShow));
    sort($pagesToShow);

    $prevPage = 0;
    foreach ($pagesToShow as $p) {
        if ($prevPage > 0 && $p - $prevPage > 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        }
        $active = $p === $currentPage ? ' active' : '';
        $href = e($buildUrl($p));
        $html .= "<li class=\"page-item{$active}\"><a class=\"page-link\" href=\"{$href}\">{$p}</a></li>";
        $prevPage = $p;
    }

    // Sonraki
    $nextDisabled = $currentPage >= $totalPages ? ' disabled' : '';
    $nextHref = $currentPage < $totalPages ? e($buildUrl($currentPage + 1)) : '#';
    $html .= "<li class=\"page-item{$nextDisabled}\"><a class=\"page-link\" href=\"{$nextHref}\">&raquo;</a></li>";

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Aktif kullanıcı rolünü döndürür: 'admin', 'user' veya null (giriş yapılmamış).
 */
function getUserRole(): ?string
{
    $role = $_SESSION['role'] ?? null;
    return in_array($role, ['admin', 'user'], true) ? $role : null;
}

function isAdmin(): bool
{
    return getUserRole() === 'admin';
}

function isNormalUser(): bool
{
    return getUserRole() === 'user';
}

/**
 * Normal kullanıcının oturuma bağlı YOLCU profilini veritabanından getirir.
 * Eğer kayıt silinmişse oturumdaki kimlik_no bilgisini de temizler.
 */
function getCurrentUserProfile(PDO $pdo): ?array
{
    $kimlikNo = $_SESSION['user_kimlik_no'] ?? null;
    if (!is_string($kimlikNo) || $kimlikNo === '') {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM `YOLCU` WHERE `kimlik_no` = ?');
    $stmt->execute([$kimlikNo]);
    $profile = $stmt->fetch();

    if (!$profile) {
        unset($_SESSION['user_kimlik_no']);
        return null;
    }

    return $profile;
}

/**
 * Benzersiz bir PNR (rezervasyon_kodu) üretir.
 */
function generateUniquePnr(PDO $pdo): string
{
    $stmt = $pdo->prepare('SELECT 1 FROM `REZERVASYON` WHERE `rezervasyon_kodu` = ?');
    for ($i = 0; $i < 20; $i++) {
        $pnr = 'PNR' . random_int(20000, 99999);
        $stmt->execute([$pnr]);
        if (!$stmt->fetchColumn()) {
            return $pnr;
        }
    }
    return 'PNR' . substr((string)time(), -6);
}
