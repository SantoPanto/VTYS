<?php
declare(strict_types=1);

/**
 * Tüm POST isteklerini (Populate, Insert, Delete) işler ve PRG (Post-Redirect-Get) uygular.
 */
function handlePostActions(PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $action = $_POST['action'] ?? '';
    $redirectTab = $_POST['redirect_tab'] ?? 'ozet';

    try {
        switch ($action) {
            case 'populate':
                $reset = isset($_POST['reset']) && $_POST['reset'] === '1';
                $result = populateSampleData($pdo, $reset);
                if ($result['reset']) {
                    setFlash('success', "Tablolar sıfırlandı ve {$result['inserted']} örnek kayıt başarıyla yüklendi.");
                } elseif ($result['inserted'] > 0) {
                    setFlash('success', "{$result['inserted']} yeni örnek kayıt veritabanına eklendi.");
                } else {
                    setFlash('info', 'Örnek verilerin tamamı veritabanında zaten mevcut (yeni kayıt eklenmedi).');
                }
                break;

            case 'add_airline':
                $kodu = strtoupper(trim((string)($_POST['sirket_kodu'] ?? '')));
                $adi  = trim((string)($_POST['sirket_adi'] ?? ''));
                $adres = trim((string)($_POST['adres'] ?? ''));

                if ($kodu === '' || $adi === '' || $adres === '') {
                    setFlash('danger', 'Lütfen şirket kodu, şirket adı ve adres alanlarının tamamını doldurunuz.');
                    break;
                }
                $stmt = $pdo->prepare('INSERT INTO `HAVAYOLU_SIRKETI` (`sirket_kodu`, `sirket_adi`, `adres`) VALUES (?, ?, ?)');
                $stmt->execute([$kodu, $adi, $adres]);
                setFlash('success', "Havayolu şirketi ({$kodu} - {$adi}) başarıyla eklendi.");
                break;

            case 'delete_airline':
                $kodu = trim((string)($_POST['sirket_kodu'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `HAVAYOLU_SIRKETI` WHERE `sirket_kodu` = ?');
                $stmt->execute([$kodu]);
                setFlash('warning', "'{$kodu}' kodlu havayolu şirketi ve ilişkili tüm telefon/uçuş/rezervasyon kayıtları silindi.");
                break;

            case 'add_phone':
                $kodu = trim((string)($_POST['sirket_kodu'] ?? ''));
                $tel  = trim((string)($_POST['telefon_no'] ?? ''));
                if ($kodu === '' || $tel === '') {
                    setFlash('danger', 'Lütfen havayolu şirketi seçiniz ve telefon numarasını giriniz.');
                    break;
                }
                $stmt = $pdo->prepare('INSERT INTO `HAVAYOLU_TELEFON` (`sirket_kodu`, `telefon_no`) VALUES (?, ?)');
                $stmt->execute([$kodu, $tel]);
                setFlash('success', "{$kodu} şirketine '{$tel}' telefon numarası eklendi.");
                break;

            case 'delete_phone':
                $kodu = trim((string)($_POST['sirket_kodu'] ?? ''));
                $tel  = trim((string)($_POST['telefon_no'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `HAVAYOLU_TELEFON` WHERE `sirket_kodu` = ? AND `telefon_no` = ?');
                $stmt->execute([$kodu, $tel]);
                setFlash('warning', "'{$tel}' telefon numarası silindi.");
                break;

            case 'add_flight':
                $ucusNo = strtoupper(trim((string)($_POST['ucus_no'] ?? '')));
                $sirketKodu = trim((string)($_POST['sirket_kodu'] ?? ''));
                $kalkisYeri = trim((string)($_POST['kalkis_yeri'] ?? ''));
                $varisYeri = trim((string)($_POST['varis_yeri'] ?? ''));
                $kalkisSaatiRaw = trim((string)($_POST['kalkis_saati'] ?? ''));
                $varisSaatiRaw = trim((string)($_POST['varis_saati'] ?? ''));

                if ($ucusNo === '' || $sirketKodu === '' || $kalkisYeri === '' || $varisYeri === '' || $kalkisSaatiRaw === '' || $varisSaatiRaw === '') {
                    setFlash('danger', 'Lütfen uçuş eklemek için tüm alanları doldurunuz.');
                    break;
                }

                $kalkisSaati = str_replace('T', ' ', $kalkisSaatiRaw);
                if (strlen($kalkisSaati) === 16) {
                    $kalkisSaati .= ':00';
                }
                $varisSaati = str_replace('T', ' ', $varisSaatiRaw);
                if (strlen($varisSaati) === 16) {
                    $varisSaati .= ':00';
                }

                if (strtotime($varisSaati) <= strtotime($kalkisSaati)) {
                    setFlash('danger', 'Varış saati, kalkış saatinden sonra olmalıdır.');
                    break;
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO `UCUS` (`ucus_no`, `kalkis_saati`, `varis_saati`, `kalkis_yeri`, `varis_yeri`, `sirket_kodu`) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$ucusNo, $kalkisSaati, $varisSaati, $kalkisYeri, $varisYeri, $sirketKodu]);
                setFlash('success', "'{$ucusNo}' numaralı uçuş başarıyla eklendi.");
                break;

            case 'delete_flight':
                $ucusNo = trim((string)($_POST['ucus_no'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `UCUS` WHERE `ucus_no` = ?');
                $stmt->execute([$ucusNo]);
                setFlash('warning', "'{$ucusNo}' numaralı uçuş ve bağlı rezervasyonlar silindi.");
                break;

            case 'add_passenger':
                $kimlikNo = trim((string)($_POST['kimlik_no'] ?? ''));
                $ad = trim((string)($_POST['ad'] ?? ''));
                $yas = filter_var($_POST['yas'] ?? '', FILTER_VALIDATE_INT);
                $cinsiyet = trim((string)($_POST['cinsiyet'] ?? ''));
                $adres = trim((string)($_POST['adres'] ?? ''));

                if ($kimlikNo === '' || $ad === '' || $yas === false || $cinsiyet === '' || $adres === '') {
                    setFlash('danger', 'Lütfen yolcu bilgilerinin tamamını geçerli formatta doldurunuz.');
                    break;
                }
                if ($yas < 0 || $yas > 120) {
                    setFlash('danger', 'Yaş 0 ile 120 arasında olmalıdır.');
                    break;
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO `YOLCU` (`kimlik_no`, `ad`, `yas`, `cinsiyet`, `adres`) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$kimlikNo, $ad, $yas, $cinsiyet, $adres]);
                setFlash('success', "Yolcu '{$ad}' ({$kimlikNo}) başarıyla kaydedildi.");
                break;

            case 'delete_passenger':
                $kimlikNo = trim((string)($_POST['kimlik_no'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `YOLCU` WHERE `kimlik_no` = ?');
                $stmt->execute([$kimlikNo]);
                setFlash('warning', "'{$kimlikNo}' kimlik numaralı yolcu ve rezervasyonları silindi.");
                break;

            case 'add_reservation':
                $rezKodu = strtoupper(trim((string)($_POST['rezervasyon_kodu'] ?? '')));
                $kimlikNo = trim((string)($_POST['kimlik_no'] ?? ''));
                $ucusNo = trim((string)($_POST['ucus_no'] ?? ''));
                $tarih = trim((string)($_POST['tarih'] ?? ''));
                $koltukNo = strtoupper(trim((string)($_POST['koltuk_no'] ?? '')));

                if ($rezKodu === '' || $kimlikNo === '' || $ucusNo === '' || $tarih === '' || $koltukNo === '') {
                    setFlash('danger', 'Lütfen rezervasyon oluşturmak için tüm alanları doldurunuz.');
                    break;
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO `REZERVASYON` (`rezervasyon_kodu`, `tarih`, `koltuk_no`, `kimlik_no`, `ucus_no`) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$rezKodu, $tarih, $koltukNo, $kimlikNo, $ucusNo]);
                setFlash('success', "'{$rezKodu}' kodlu rezervasyon başarıyla oluşturuldu.");
                break;

            case 'delete_reservation':
                $rezKodu = trim((string)($_POST['rezervasyon_kodu'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `REZERVASYON` WHERE `rezervasyon_kodu` = ?');
                $stmt->execute([$rezKodu]);
                setFlash('warning', "'{$rezKodu}' kodlu rezervasyon silindi.");
                break;

            default:
                setFlash('danger', 'Geçersiz işlem isteği.');
        }
    } catch (PDOException $e) {
        setFlash('danger', getTurkishDbError($e));
    } catch (Throwable $e) {
        setFlash('danger', 'Beklenmeyen bir hata oluştu: ' . $e->getMessage());
    }

    header('Location: index.php?tab=' . urlencode($redirectTab));
    exit;
}
