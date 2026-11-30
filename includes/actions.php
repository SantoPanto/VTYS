<?php
declare(strict_types=1);

/**
 * Tüm POST isteklerini (Login/Logout, Admin CRUD, Kullanıcı Profil & Bilet) işler ve PRG uygular.
 */
function handlePostActions(?PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $action = (string)($_POST['action'] ?? '');
    $redirectTab = (string)($_POST['redirect_tab'] ?? 'rapor');

    // 1) Giriş / Çıkış işlemleri (DB bağlantısı olmadan da çalışabilir)
    if ($action === 'login') {
        $role = (string)($_POST['role'] ?? '');
        if ($role === 'admin') {
            $_SESSION['role'] = 'admin';
            setFlash('success', 'Admin olarak giriş yapıldı. Tüm yönetim modüllerine erişebilirsiniz.');
            header('Location: index.php?tab=ozet');
            exit;
        }
        if ($role === 'user') {
            $_SESSION['role'] = 'user';
            setFlash('success', 'Kullanıcı olarak giriş yapıldı. Profilinizi oluşturup bilet rezervasyonu yapabilirsiniz.');
            header('Location: index.php?tab=profil');
            exit;
        }
        setFlash('danger', 'Geçersiz giriş rolü seçildi.');
        header('Location: index.php?tab=rapor');
        exit;
    }

    if ($action === 'logout') {
        unset($_SESSION['role'], $_SESSION['user_kimlik_no']);
        setFlash('info', 'Oturumunuz sonlandırıldı. Tekrar giriş yapmak için "Giriş Yap" butonunu kullanabilirsiniz.');
        header('Location: index.php?tab=rapor');
        exit;
    }

    if ($pdo === null) {
        setFlash('danger', 'Veritabanı bağlantısı kurulamadığı için işlem gerçekleştirilemedi.');
        header('Location: index.php?tab=' . urlencode($redirectTab));
        exit;
    }

    // 2) Rol bazlı yetkilendirme kontrolleri
    $adminActions = [
        'populate', 'reset_data',
        'add_airline', 'delete_airline',
        'add_phone', 'delete_phone',
        'add_flight', 'delete_flight',
        'add_passenger', 'delete_passenger',
        'add_reservation', 'delete_reservation',
    ];
    $userActions = [
        'user_create_profile', 'user_update_profile', 'user_delete_profile',
        'user_book_flight', 'user_cancel_reservation',
    ];

    if (in_array($action, $adminActions, true) && !isAdmin()) {
        setFlash('danger', 'Bu işlem yalnızca Admin yetkisine sahip kullanıcılar tarafından yapılabilir.');
        header('Location: index.php?tab=rapor');
        exit;
    }

    if (in_array($action, $userActions, true) && !isNormalUser()) {
        setFlash('danger', 'Bu işlem için Kullanıcı Girişi yapmalısınız.');
        header('Location: index.php?tab=rapor');
        exit;
    }

    try {
        switch ($action) {
            // ======================== ADMIN İŞLEMLERİ ========================
            case 'populate':
                $result = populateSampleData($pdo);
                if ($result['inserted'] > 0) {
                    $d = $result['details'];
                    setFlash(
                        'success',
                        sprintf(
                            'Toplam %d yeni örnek kayıt yüklendi (%d şirket, %d telefon, %d uçuş, %d yolcu, %d rezervasyon).',
                            $result['inserted'],
                            $d['HAVAYOLU_SIRKETI'],
                            $d['HAVAYOLU_TELEFON'],
                            $d['UCUS'],
                            $d['YOLCU'],
                            $d['REZERVASYON']
                        )
                    );
                } else {
                    setFlash('info', 'Örnek verilerin tamamı veritabanında zaten mevcut (yeni kayıt eklenmedi).');
                }
                break;

            case 'reset_data':
                $deleted = resetAllData($pdo);
                if ($deleted > 0) {
                    setFlash('warning', "Tüm tablolardaki veriler sıfırlandı (toplam {$deleted} kayıt silindi).");
                } else {
                    setFlash('info', 'Tablolar zaten boş (silinecek kayıt bulunamadı).');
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
                setLastSql(
                    'sirketler_airline',
                    sprintf(
                        "INSERT INTO `HAVAYOLU_SIRKETI` (`sirket_kodu`, `sirket_adi`, `adres`)\nVALUES (%s, %s, %s);",
                        sqlLit($kodu),
                        sqlLit($adi),
                        sqlLit($adres)
                    )
                );
                setFlash('success', "Havayolu şirketi ({$kodu} - {$adi}) başarıyla eklendi.");
                break;

            case 'delete_airline':
                $kodu = trim((string)($_POST['sirket_kodu'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `HAVAYOLU_SIRKETI` WHERE `sirket_kodu` = ?');
                $stmt->execute([$kodu]);
                setLastSql('sirketler_airline', sprintf("DELETE FROM `HAVAYOLU_SIRKETI` WHERE `sirket_kodu` = %s;", sqlLit($kodu)));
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
                setLastSql(
                    'sirketler_phone',
                    sprintf(
                        "INSERT INTO `HAVAYOLU_TELEFON` (`sirket_kodu`, `telefon_no`)\nVALUES (%s, %s);",
                        sqlLit($kodu),
                        sqlLit($tel)
                    )
                );
                setFlash('success', "{$kodu} şirketine '{$tel}' telefon numarası eklendi.");
                break;

            case 'delete_phone':
                $kodu = trim((string)($_POST['sirket_kodu'] ?? ''));
                $tel  = trim((string)($_POST['telefon_no'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `HAVAYOLU_TELEFON` WHERE `sirket_kodu` = ? AND `telefon_no` = ?');
                $stmt->execute([$kodu, $tel]);
                setLastSql(
                    'sirketler_phone',
                    sprintf("DELETE FROM `HAVAYOLU_TELEFON` WHERE `sirket_kodu` = %s AND `telefon_no` = %s;", sqlLit($kodu), sqlLit($tel))
                );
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
                setLastSql(
                    'ucuslar',
                    sprintf(
                        "INSERT INTO `UCUS` (`ucus_no`, `kalkis_saati`, `varis_saati`, `kalkis_yeri`, `varis_yeri`, `sirket_kodu`)\nVALUES (%s, %s, %s, %s, %s, %s);",
                        sqlLit($ucusNo),
                        sqlLit($kalkisSaati),
                        sqlLit($varisSaati),
                        sqlLit($kalkisYeri),
                        sqlLit($varisYeri),
                        sqlLit($sirketKodu)
                    )
                );
                setFlash('success', "'{$ucusNo}' numaralı uçuş başarıyla eklendi.");
                break;

            case 'delete_flight':
                $ucusNo = trim((string)($_POST['ucus_no'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `UCUS` WHERE `ucus_no` = ?');
                $stmt->execute([$ucusNo]);
                setLastSql('ucuslar', sprintf("DELETE FROM `UCUS` WHERE `ucus_no` = %s;", sqlLit($ucusNo)));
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
                setLastSql(
                    'yolcular',
                    sprintf(
                        "INSERT INTO `YOLCU` (`kimlik_no`, `ad`, `yas`, `cinsiyet`, `adres`)\nVALUES (%s, %s, %d, %s, %s);",
                        sqlLit($kimlikNo),
                        sqlLit($ad),
                        $yas,
                        sqlLit($cinsiyet),
                        sqlLit($adres)
                    )
                );
                setFlash('success', "Yolcu '{$ad}' ({$kimlikNo}) başarıyla kaydedildi.");
                break;

            case 'delete_passenger':
                $kimlikNo = trim((string)($_POST['kimlik_no'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `YOLCU` WHERE `kimlik_no` = ?');
                $stmt->execute([$kimlikNo]);
                setLastSql('yolcular', sprintf("DELETE FROM `YOLCU` WHERE `kimlik_no` = %s;", sqlLit($kimlikNo)));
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
                setLastSql(
                    'rezervasyonlar',
                    sprintf(
                        "INSERT INTO `REZERVASYON` (`rezervasyon_kodu`, `tarih`, `koltuk_no`, `kimlik_no`, `ucus_no`)\nVALUES (%s, %s, %s, %s, %s);",
                        sqlLit($rezKodu),
                        sqlLit($tarih),
                        sqlLit($koltukNo),
                        sqlLit($kimlikNo),
                        sqlLit($ucusNo)
                    )
                );
                setFlash('success', "'{$rezKodu}' kodlu rezervasyon başarıyla oluşturuldu.");
                break;

            case 'delete_reservation':
                $rezKodu = trim((string)($_POST['rezervasyon_kodu'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `REZERVASYON` WHERE `rezervasyon_kodu` = ?');
                $stmt->execute([$rezKodu]);
                setLastSql('rezervasyonlar', sprintf("DELETE FROM `REZERVASYON` WHERE `rezervasyon_kodu` = %s;", sqlLit($rezKodu)));
                setFlash('warning', "'{$rezKodu}' kodlu rezervasyon silindi.");
                break;

            // ======================== NORMAL KULLANICI İŞLEMLERİ ========================
            case 'user_create_profile':
                if (getCurrentUserProfile($pdo) !== null) {
                    setFlash('warning', 'Zaten aktif bir profiliniz bulunmaktadır. Yalnızca 1 profil oluşturabilirsiniz; mevcut profilinizi düzenleyebilir veya silebilirsiniz.');
                    break;
                }

                $kimlikNo = trim((string)($_POST['kimlik_no'] ?? ''));
                $ad = trim((string)($_POST['ad'] ?? ''));
                $yas = filter_var($_POST['yas'] ?? '', FILTER_VALIDATE_INT);
                $cinsiyet = trim((string)($_POST['cinsiyet'] ?? ''));
                $adres = trim((string)($_POST['adres'] ?? ''));

                if ($kimlikNo === '' || $ad === '' || $yas === false || $cinsiyet === '' || $adres === '') {
                    setFlash('danger', 'Lütfen profil oluşturmak için tüm alanları eksiksiz doldurunuz.');
                    break;
                }
                if ($yas < 0 || $yas > 120) {
                    setFlash('danger', 'Yaş 0 ile 120 arasında olmalıdır.');
                    break;
                }

                // Primary Key (kimlik_no) çakışma kontrolü
                $checkStmt = $pdo->prepare('SELECT 1 FROM `YOLCU` WHERE `kimlik_no` = ?');
                $checkStmt->execute([$kimlikNo]);
                if ($checkStmt->fetchColumn()) {
                    setFlash('danger', "'{$kimlikNo}' kimlik numarası sistemde zaten kayıtlı (Primary Key çakışması). Lütfen farklı bir kimlik numarası giriniz.");
                    break;
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO `YOLCU` (`kimlik_no`, `ad`, `yas`, `cinsiyet`, `adres`) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$kimlikNo, $ad, $yas, $cinsiyet, $adres]);
                $_SESSION['user_kimlik_no'] = $kimlikNo;

                setLastSql(
                    'profil',
                    sprintf(
                        "INSERT INTO `YOLCU` (`kimlik_no`, `ad`, `yas`, `cinsiyet`, `adres`)\nVALUES (%s, %s, %d, %s, %s);",
                        sqlLit($kimlikNo),
                        sqlLit($ad),
                        $yas,
                        sqlLit($cinsiyet),
                        sqlLit($adres)
                    )
                );
                setFlash('success', "Profiliniz başarıyla oluşturuldu! Artık 'Bilet Al & Rezervasyonlarım' sekmesinden uçuş rezervasyonu yapabilirsiniz.");
                break;

            case 'user_update_profile':
                $currentProfile = getCurrentUserProfile($pdo);
                if ($currentProfile === null) {
                    setFlash('danger', 'Düzenlenecek aktif bir profil bulunamadı.');
                    break;
                }

                $oldKimlikNo = $currentProfile['kimlik_no'];
                $newKimlikNo = trim((string)($_POST['kimlik_no'] ?? ''));
                $ad = trim((string)($_POST['ad'] ?? ''));
                $yas = filter_var($_POST['yas'] ?? '', FILTER_VALIDATE_INT);
                $cinsiyet = trim((string)($_POST['cinsiyet'] ?? ''));
                $adres = trim((string)($_POST['adres'] ?? ''));

                if ($newKimlikNo === '' || $ad === '' || $yas === false || $cinsiyet === '' || $adres === '') {
                    setFlash('danger', 'Lütfen profil bilgilerinin tamamını doldurunuz.');
                    break;
                }
                if ($yas < 0 || $yas > 120) {
                    setFlash('danger', 'Yaş 0 ile 120 arasında olmalıdır.');
                    break;
                }

                // Kimlik no değiştiriliyorsa çakışma kontrolü yap
                if ($newKimlikNo !== $oldKimlikNo) {
                    $checkStmt = $pdo->prepare('SELECT 1 FROM `YOLCU` WHERE `kimlik_no` = ?');
                    $checkStmt->execute([$newKimlikNo]);
                    if ($checkStmt->fetchColumn()) {
                        setFlash('danger', "'{$newKimlikNo}' kimlik numarası başka bir yolcuya ait (Primary Key çakışması). Güncelleme iptal edildi.");
                        break;
                    }
                }

                $stmt = $pdo->prepare(
                    'UPDATE `YOLCU` SET `kimlik_no` = ?, `ad` = ?, `yas` = ?, `cinsiyet` = ?, `adres` = ? WHERE `kimlik_no` = ?'
                );
                $stmt->execute([$newKimlikNo, $ad, $yas, $cinsiyet, $adres, $oldKimlikNo]);
                $_SESSION['user_kimlik_no'] = $newKimlikNo;

                setLastSql(
                    'profil',
                    sprintf(
                        "UPDATE `YOLCU`\nSET `kimlik_no` = %s, `ad` = %s, `yas` = %d, `cinsiyet` = %s, `adres` = %s\nWHERE `kimlik_no` = %s;",
                        sqlLit($newKimlikNo),
                        sqlLit($ad),
                        $yas,
                        sqlLit($cinsiyet),
                        sqlLit($adres),
                        sqlLit($oldKimlikNo)
                    )
                );
                setFlash('success', 'Profil bilgileriniz başarıyla güncellendi.');
                break;

            case 'user_delete_profile':
                $currentProfile = getCurrentUserProfile($pdo);
                if ($currentProfile === null) {
                    setFlash('warning', 'Silinecek aktif bir profil bulunamadı.');
                    break;
                }

                $kimlikNo = $currentProfile['kimlik_no'];
                $stmt = $pdo->prepare('DELETE FROM `YOLCU` WHERE `kimlik_no` = ?');
                $stmt->execute([$kimlikNo]);
                unset($_SESSION['user_kimlik_no']);

                setLastSql('profil', sprintf("DELETE FROM `YOLCU` WHERE `kimlik_no` = %s;", sqlLit($kimlikNo)));
                setFlash('warning', 'Profiliniz ve profilinize bağlı tüm bilet rezervasyonlarınız silindi. Dilerseniz yeni bir profil oluşturabilirsiniz.');
                break;

            case 'user_book_flight':
                $currentProfile = getCurrentUserProfile($pdo);
                if ($currentProfile === null) {
                    setFlash('warning', 'Bilet alabilmek için önce Yolcu Profilinizi oluşturmalısınız.');
                    $redirectTab = 'profil';
                    break;
                }

                $ucusNo = trim((string)($_POST['ucus_no'] ?? ''));
                $koltukNo = strtoupper(trim((string)($_POST['koltuk_no'] ?? '')));
                $tarih = date('Y-m-d');
                $kimlikNo = $currentProfile['kimlik_no'];

                if ($ucusNo === '' || $koltukNo === '') {
                    setFlash('danger', 'Lütfen bir uçuş ve koltuk numarası seçiniz.');
                    break;
                }

                // Aynı uçuşta aynı koltuk daha önce alınmış mı kontrol et
                $seatCheck = $pdo->prepare('SELECT 1 FROM `REZERVASYON` WHERE `ucus_no` = ? AND `koltuk_no` = ?');
                $seatCheck->execute([$ucusNo, $koltukNo]);
                if ($seatCheck->fetchColumn()) {
                    setFlash('danger', "'{$ucusNo}' uçuşundaki {$koltukNo} numaralı koltuk az önce başka bir yolcu tarafından rezerve edildi. Lütfen başka bir koltuk seçiniz.");
                    break;
                }

                // PNR her zaman sunucu tarafında benzersiz olarak otomatik üretilir (kullanıcı değiştiremez)
                $rezKodu = generateUniquePnr($pdo);

                $stmt = $pdo->prepare(
                    'INSERT INTO `REZERVASYON` (`rezervasyon_kodu`, `tarih`, `koltuk_no`, `kimlik_no`, `ucus_no`) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$rezKodu, $tarih, $koltukNo, $kimlikNo, $ucusNo]);

                setLastSql(
                    'bilet',
                    sprintf(
                        "INSERT INTO `REZERVASYON` (`rezervasyon_kodu`, `tarih`, `koltuk_no`, `kimlik_no`, `ucus_no`)\nVALUES (%s, %s, %s, %s, %s);",
                        sqlLit($rezKodu),
                        sqlLit($tarih),
                        sqlLit($koltukNo),
                        sqlLit($kimlikNo),
                        sqlLit($ucusNo)
                    )
                );
                setFlash('success', "Biletiniz oluşturuldu! Rezervasyon Kodu (PNR): {$rezKodu} | Uçuş: {$ucusNo} | Koltuk: {$koltukNo}");
                break;

            case 'user_cancel_reservation':
                $currentProfile = getCurrentUserProfile($pdo);
                if ($currentProfile === null) {
                    setFlash('danger', 'Aktif profil bulunamadı.');
                    break;
                }
                $rezKodu = trim((string)($_POST['rezervasyon_kodu'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM `REZERVASYON` WHERE `rezervasyon_kodu` = ? AND `kimlik_no` = ?');
                $stmt->execute([$rezKodu, $currentProfile['kimlik_no']]);
                if ($stmt->rowCount() > 0) {
                    setLastSql(
                        'bilet',
                        sprintf(
                            "DELETE FROM `REZERVASYON` WHERE `rezervasyon_kodu` = %s AND `kimlik_no` = %s;",
                            sqlLit($rezKodu),
                            sqlLit($currentProfile['kimlik_no'])
                        )
                    );
                    setFlash('warning', "'{$rezKodu}' kodlu bilet rezervasyonunuz iptal edildi.");
                } else {
                    setFlash('danger', 'İptal edilmek istenen rezervasyon bulunamadı.');
                }
                break;

            default:
                setFlash('danger', 'Geçersiz işlem isteği.');
        }
    } catch (PDOException $e) {
        setFlash('danger', getTurkishDbError($e));
    } catch (Throwable $e) {
        setFlash('danger', 'Beklenmeyen bir hata oluştu: ' . $e->getMessage());
    }

    // Sayfalama / arama durumunu koruyarak yönlendir
    $redirectQuery = ['tab' => $redirectTab];
    if (!empty($_POST['return_query'])) {
        parse_str((string)$_POST['return_query'], $extra);
        unset($extra['tab']);
        $redirectQuery = array_merge($redirectQuery, $extra);
    }

    header('Location: index.php?' . http_build_query($redirectQuery));
    exit;
}
