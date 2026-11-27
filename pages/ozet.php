<?php
declare(strict_types=1);
/**
 * Özet Paneli, Populate (Veri Doldurma) ve SQL Komut Örnekleri
 */
$counts = getTableCounts($pdo);

// Canlı JOIN'li SELECT sorgusu sonuçları (SQL Örnekleri Kutusu için)
$liveFlights = $pdo->query(
    'SELECT u.ucus_no, h.sirket_adi, u.kalkis_yeri, u.varis_yeri, u.kalkis_saati
     FROM UCUS u
     INNER JOIN HAVAYOLU_SIRKETI h ON u.sirket_kodu = h.sirket_kodu
     ORDER BY u.kalkis_saati ASC'
)->fetchAll();

$liveReservations = $pdo->query(
    'SELECT r.rezervasyon_kodu, y.ad AS yolcu_adi, h.sirket_adi, u.ucus_no, u.kalkis_yeri, u.varis_yeri, r.tarih, r.koltuk_no
     FROM REZERVASYON r
     INNER JOIN YOLCU y ON r.kimlik_no = y.kimlik_no
     INNER JOIN UCUS u ON r.ucus_no = u.ucus_no
     INNER JOIN HAVAYOLU_SIRKETI h ON u.sirket_kodu = h.sirket_kodu
     ORDER BY r.tarih DESC'
)->fetchAll();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="h4 mb-1 fw-bold text-primary">
            <i class="bi bi-speedometer2 me-2"></i>Özet Paneli &amp; Örnek Veri Yükleme (Populate)
        </h2>
        <p class="text-muted mb-0 small">
            Veritabanı kayıt durumunu görüntüleyin, tek tıkla örnek verileri yükleyin ve SQL sorgu sonuçlarını inceleyin.
        </p>
    </div>
    <div class="d-flex gap-2">
        <form method="post" action="index.php" class="d-inline">
            <input type="hidden" name="action" value="populate">
            <input type="hidden" name="redirect_tab" value="ozet">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-database-fill-add me-1"></i>Örnek Verileri Yükle (Populate)
            </button>
        </form>
        <form method="post" action="index.php" class="d-inline"
              onsubmit="return confirm('Tüm tablolardaki mevcut veriler silinip başlangıç örnek verileri yeniden yüklenecek. Onaylıyor musunuz?');">
            <input type="hidden" name="action" value="populate">
            <input type="hidden" name="reset" value="1">
            <input type="hidden" name="redirect_tab" value="ozet">
            <button type="submit" class="btn btn-outline-danger">
                <i class="bi bi-arrow-clockwise me-1"></i>Sıfırla ve Yükle
            </button>
        </form>
    </div>
</div>

<!-- İstatistik Kartları -->
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['label' => 'Havayolu Şirketi', 'table' => 'HAVAYOLU_SIRKETI', 'icon' => 'bi-building', 'color' => 'primary', 'tab' => 'sirketler'],
        ['label' => 'Şirket Telefonu', 'table' => 'HAVAYOLU_TELEFON', 'icon' => 'bi-telephone-fill', 'color' => 'info', 'tab' => 'sirketler'],
        ['label' => 'Uçuşlar', 'table' => 'UCUS', 'icon' => 'bi-airplane-fill', 'color' => 'success', 'tab' => 'ucuslar'],
        ['label' => 'Yolcular', 'table' => 'YOLCU', 'icon' => 'bi-people-fill', 'color' => 'warning', 'tab' => 'yolcular'],
        ['label' => 'Rezervasyonlar', 'table' => 'REZERVASYON', 'icon' => 'bi-ticket-perforated-fill', 'color' => 'danger', 'tab' => 'rezervasyonlar'],
    ];
    foreach ($cards as $c):
    ?>
    <div class="col-6 col-md-4 col-lg">
        <a href="?tab=<?= e($c['tab']) ?>" class="text-decoration-none">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold"><?= e($c['label']) ?></span>
                        <i class="bi <?= e($c['icon']) ?> fs-4 text-<?= e($c['color']) ?>"></i>
                    </div>
                    <div class="fs-2 fw-bold text-dark"><?= e($counts[$c['table']]) ?></div>
                    <div class="small text-muted font-monospace"><?= e($c['table']) ?></div>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<!-- SQL Komut Örnekleri Kutusu -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h3 class="h5 mb-0 fw-semibold">
            <i class="bi bi-code-square me-2 text-primary"></i>SQL Komut Örnekleri (POPULATE, INSERT, SELECT JOIN, DELETE)
        </h3>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <!-- POPULATE -->
            <div class="col-lg-6">
                <h4 class="h6 fw-bold text-success"><i class="bi bi-1-circle me-1"></i>POPULATE (Toplu Örnek Veri Ekleme)</h4>
                <pre class="bg-dark text-light p-3 rounded small mb-0"><code>INSERT IGNORE INTO HAVAYOLU_SIRKETI (sirket_kodu, sirket_adi, adres) VALUES
('THY', 'Türk Hava Yolları', 'Atatürk Havalimanı, İstanbul'),
('PGS', 'Pegasus Hava Yolları', 'Pendik / İstanbul'),
('AJT', 'AJet Hava Taşımacılığı', 'Sabiha Gökçen, İstanbul');</code></pre>
            </div>

            <!-- INSERT -->
            <div class="col-lg-6">
                <h4 class="h6 fw-bold text-primary"><i class="bi bi-2-circle me-1"></i>INSERT (Prepared Statement ile Yeni Kayıt)</h4>
                <pre class="bg-dark text-light p-3 rounded small mb-0"><code>INSERT INTO REZERVASYON (rezervasyon_kodu, tarih, koltuk_no, kimlik_no, ucus_no)
VALUES (?, ?, ?, ?, ?);
-- Örnek: ('PNR1005', '2026-11-27', '14B', '12345678901', 'TK2150')</code></pre>
            </div>

            <!-- SELECT (JOIN) -->
            <div class="col-lg-6">
                <h4 class="h6 fw-bold text-info-emphasis"><i class="bi bi-3-circle me-1"></i>SELECT (Çoklu Tablo JOIN Sorgusu)</h4>
                <pre class="bg-dark text-light p-3 rounded small mb-0"><code>SELECT r.rezervasyon_kodu, y.ad AS yolcu_adi, h.sirket_adi,
       u.ucus_no, u.kalkis_yeri, u.varis_yeri, r.tarih, r.koltuk_no
FROM REZERVASYON r
INNER JOIN YOLCU y ON r.kimlik_no = y.kimlik_no
INNER JOIN UCUS u ON r.ucus_no = u.ucus_no
INNER JOIN HAVAYOLU_SIRKETI h ON u.sirket_kodu = h.sirket_kodu;</code></pre>
            </div>

            <!-- DELETE -->
            <div class="col-lg-6">
                <h4 class="h6 fw-bold text-danger"><i class="bi bi-4-circle me-1"></i>DELETE (ON DELETE CASCADE ile Silme)</h4>
                <pre class="bg-dark text-light p-3 rounded small mb-0"><code>DELETE FROM HAVAYOLU_SIRKETI WHERE sirket_kodu = ?;
-- Şirket silindiğinde ona bağlı HAVAYOLU_TELEFON, UCUS
-- ve ilgili REZERVASYON kayıtları da otomatik silinir.</code></pre>
            </div>
        </div>
    </div>
</div>

<!-- Canlı SELECT JOIN Sonuçları -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                <span class="fw-semibold small"><i class="bi bi-table me-1 text-primary"></i>Canlı Sonuç: UCUS + HAVAYOLU_SIRKETI (JOIN)</span>
                <span class="badge bg-primary"><?= count($liveFlights) ?> kayıt</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Uçuş No</th>
                                <th>Şirket</th>
                                <th>Rota</th>
                                <th>Kalkış</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($liveFlights)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Kayıt yok. Yukarıdan "Örnek Verileri Yükle" butonuna tıklayın.</td></tr>
                            <?php else: ?>
                                <?php foreach ($liveFlights as $f): ?>
                                    <tr>
                                        <td class="fw-bold font-monospace"><?= e($f['ucus_no']) ?></td>
                                        <td><?= e($f['sirket_adi']) ?></td>
                                        <td><?= e($f['kalkis_yeri']) ?> &rarr; <?= e($f['varis_yeri']) ?></td>
                                        <td><?= e(date('d.m.Y H:i', strtotime($f['kalkis_saati']))) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                <span class="fw-semibold small"><i class="bi bi-table me-1 text-danger"></i>Canlı Sonuç: REZERVASYON 4-Tablo JOIN</span>
                <span class="badge bg-danger"><?= count($liveReservations) ?> kayıt</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>PNR</th>
                                <th>Yolcu</th>
                                <th>Uçuş / Şirket</th>
                                <th>Koltuk</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($liveReservations)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Kayıt yok. Yukarıdan "Örnek Verileri Yükle" butonuna tıklayın.</td></tr>
                            <?php else: ?>
                                <?php foreach ($liveReservations as $r): ?>
                                    <tr>
                                        <td class="fw-bold font-monospace"><?= e($r['rezervasyon_kodu']) ?></td>
                                        <td><?= e($r['yolcu_adi']) ?></td>
                                        <td><?= e($r['ucus_no']) ?> (<?= e($r['sirket_adi']) ?>)</td>
                                        <td><span class="badge bg-secondary"><?= e($r['koltuk_no']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
