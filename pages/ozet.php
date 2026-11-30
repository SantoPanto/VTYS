<?php
declare(strict_types=1);
/**
 * Özet Paneli, Populate (Veri Doldurma), Verileri Sıfırlama ve Sayfalanmış Canlı SQL Sonuçları
 */
$counts = getTableCounts($pdo);

$perPage = 8;
$fq = trim((string)($_GET['fq'] ?? ''));
$rq = trim((string)($_GET['rq'] ?? ''));
$fp = max(1, (int)($_GET['fp'] ?? 1));
$rp = max(1, (int)($_GET['rp'] ?? 1));

// 1) Canlı Uçuş JOIN (Arama + Pagination)
$fWhere = '';
$fParams = [];
if ($fq !== '') {
    $fWhere = 'WHERE u.ucus_no LIKE ? OR h.sirket_adi LIKE ? OR u.kalkis_yeri LIKE ? OR u.varis_yeri LIKE ?';
    $fLike = '%' . $fq . '%';
    $fParams = [$fLike, $fLike, $fLike, $fLike];
}
$stmtFCount = $pdo->prepare(
    "SELECT COUNT(*) FROM `UCUS` u INNER JOIN `HAVAYOLU_SIRKETI` h ON u.sirket_kodu = h.sirket_kodu {$fWhere}"
);
$stmtFCount->execute($fParams);
$totalLiveFlights = (int)$stmtFCount->fetchColumn();
$totalFlightPages = max(1, (int)ceil($totalLiveFlights / $perPage));
if ($fp > $totalFlightPages) {
    $fp = $totalFlightPages;
}
$fOffset = ($fp - 1) * $perPage;

$stmtFlights = $pdo->prepare(
    "SELECT u.ucus_no, h.sirket_adi, u.kalkis_yeri, u.varis_yeri, u.kalkis_saati
     FROM `UCUS` u
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.sirket_kodu = h.sirket_kodu
     {$fWhere}
     ORDER BY u.kalkis_saati ASC
     LIMIT {$perPage} OFFSET {$fOffset}"
);
$stmtFlights->execute($fParams);
$liveFlights = $stmtFlights->fetchAll();

// 2) Canlı Rezervasyon 4-Tablo JOIN (Arama + Pagination)
$rWhere = '';
$rParams = [];
if ($rq !== '') {
    $rWhere = 'WHERE r.rezervasyon_kodu LIKE ? OR y.ad LIKE ? OR u.ucus_no LIKE ? OR h.sirket_adi LIKE ? OR r.koltuk_no LIKE ?';
    $rLike = '%' . $rq . '%';
    $rParams = [$rLike, $rLike, $rLike, $rLike, $rLike];
}
$stmtRCount = $pdo->prepare(
    "SELECT COUNT(*)
     FROM `REZERVASYON` r
     INNER JOIN `YOLCU` y ON r.kimlik_no = y.kimlik_no
     INNER JOIN `UCUS` u ON r.ucus_no = u.ucus_no
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.sirket_kodu = h.sirket_kodu
     {$rWhere}"
);
$stmtRCount->execute($rParams);
$totalLiveRes = (int)$stmtRCount->fetchColumn();
$totalResPages = max(1, (int)ceil($totalLiveRes / $perPage));
if ($rp > $totalResPages) {
    $rp = $totalResPages;
}
$rOffset = ($rp - 1) * $perPage;

$stmtRes = $pdo->prepare(
    "SELECT r.rezervasyon_kodu, y.ad AS yolcu_adi, h.sirket_adi, u.ucus_no, u.kalkis_yeri, u.varis_yeri, r.tarih, r.koltuk_no
     FROM `REZERVASYON` r
     INNER JOIN `YOLCU` y ON r.kimlik_no = y.kimlik_no
     INNER JOIN `UCUS` u ON r.ucus_no = u.ucus_no
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.sirket_kodu = h.sirket_kodu
     {$rWhere}
     ORDER BY r.tarih DESC, r.rezervasyon_kodu ASC
     LIMIT {$perPage} OFFSET {$rOffset}"
);
$stmtRes->execute($rParams);
$liveReservations = $stmtRes->fetchAll();

$baseQuery = array_filter([
    'tab' => 'ozet',
    'fq'  => $fq !== '' ? $fq : null,
    'rq'  => $rq !== '' ? $rq : null,
    'fp'  => $fp,
    'rp'  => $rp,
], static fn($v) => $v !== null);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="h4 mb-1 fw-bold text-primary">
            <i class="bi bi-speedometer2 me-2"></i>Özet Paneli &amp; Örnek Veri Yükleme (Populate)
        </h2>
        <p class="text-muted mb-0 small">
            Tek tıkla <strong>10 şirket, 25 telefon, 180 uçuş, 2500 yolcu ve 4500 rezervasyon</strong> yükleyin veya tüm verileri sıfırlayın.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="post" action="index.php" class="d-inline">
            <input type="hidden" name="action" value="populate">
            <input type="hidden" name="redirect_tab" value="ozet">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-database-fill-add me-1"></i>Örnek Verileri Yükle (Populate)
            </button>
        </form>
        <form method="post" action="index.php" class="d-inline"
              onsubmit="return confirm('Tüm tablolardaki mevcut veriler kalıcı olarak silinecek (örnek veriler yeniden yüklenmeyecek). Onaylıyor musunuz?');">
            <input type="hidden" name="action" value="reset_data">
            <input type="hidden" name="redirect_tab" value="ozet">
            <button type="submit" class="btn btn-outline-danger">
                <i class="bi bi-trash3-fill me-1"></i>Verileri Sıfırla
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
                    <div class="fs-2 fw-bold text-dark"><?= number_format($counts[$c['table']], 0, ',', '.') ?></div>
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
-- Örnek: ('PNR10001', '2026-10-02', '01A', '10000000001', 'TK1001')</code></pre>
            </div>

            <!-- SELECT (JOIN + LIMIT/OFFSET) -->
            <div class="col-lg-6">
                <h4 class="h6 fw-bold text-info-emphasis"><i class="bi bi-3-circle me-1"></i>SELECT (Çoklu Tablo JOIN + Pagination)</h4>
                <pre class="bg-dark text-light p-3 rounded small mb-0"><code>SELECT r.rezervasyon_kodu, y.ad AS yolcu_adi, h.sirket_adi,
       u.ucus_no, u.kalkis_yeri, u.varis_yeri, r.tarih, r.koltuk_no
FROM REZERVASYON r
INNER JOIN YOLCU y ON r.kimlik_no = y.kimlik_no
INNER JOIN UCUS u ON r.ucus_no = u.ucus_no
INNER JOIN HAVAYOLU_SIRKETI h ON u.sirket_kodu = h.sirket_kodu
LIMIT 8 OFFSET 0;</code></pre>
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

<!-- Canlı SELECT JOIN Sonuçları (Sayfalamalı ve Aramalı) -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-2">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-semibold small"><i class="bi bi-table me-1 text-primary"></i>Canlı Sonuç: UCUS + HAVAYOLU_SIRKETI (JOIN)</span>
                    <span class="badge bg-primary"><?= number_format($totalLiveFlights, 0, ',', '.') ?> kayıt</span>
                </div>
                <form method="get" action="index.php" class="d-flex gap-1">
                    <input type="hidden" name="tab" value="ozet">
                    <?php if ($rq !== ''): ?><input type="hidden" name="rq" value="<?= e($rq) ?>"><?php endif; ?>
                    <input type="hidden" name="rp" value="<?= $rp ?>">
                    <input type="text" name="fq" value="<?= e($fq) ?>" class="form-control form-control-sm" placeholder="Uçuş no, şirket veya rota ara...">
                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
                    <?php if ($fq !== ''): ?>
                        <a href="index.php?<?= e(http_build_query(array_filter(['tab' => 'ozet', 'rq' => $rq !== '' ? $rq : null, 'rp' => $rp]))) ?>" class="btn btn-sm btn-outline-secondary" title="Temizle"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </form>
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
                                <tr><td colspan="4" class="text-center text-muted py-3">Kayıt bulunamadı.</td></tr>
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
            <?php if ($totalFlightPages > 1): ?>
            <div class="card-footer bg-white border-top py-2 d-flex justify-content-between align-items-center">
                <span class="text-muted small">Sayfa <?= $fp ?> / <?= $totalFlightPages ?></span>
                <?= renderPagination($fp, $totalFlightPages, $baseQuery, 'fp') ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-2">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-semibold small"><i class="bi bi-table me-1 text-danger"></i>Canlı Sonuç: REZERVASYON 4-Tablo JOIN</span>
                    <span class="badge bg-danger"><?= number_format($totalLiveRes, 0, ',', '.') ?> kayıt</span>
                </div>
                <form method="get" action="index.php" class="d-flex gap-1">
                    <input type="hidden" name="tab" value="ozet">
                    <?php if ($fq !== ''): ?><input type="hidden" name="fq" value="<?= e($fq) ?>"><?php endif; ?>
                    <input type="hidden" name="fp" value="<?= $fp ?>">
                    <input type="text" name="rq" value="<?= e($rq) ?>" class="form-control form-control-sm" placeholder="PNR, yolcu, uçuş veya koltuk ara...">
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-search"></i></button>
                    <?php if ($rq !== ''): ?>
                        <a href="index.php?<?= e(http_build_query(array_filter(['tab' => 'ozet', 'fq' => $fq !== '' ? $fq : null, 'fp' => $fp]))) ?>" class="btn btn-sm btn-outline-secondary" title="Temizle"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </form>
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
                                <tr><td colspan="4" class="text-center text-muted py-3">Kayıt bulunamadı.</td></tr>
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
            <?php if ($totalResPages > 1): ?>
            <div class="card-footer bg-white border-top py-2 d-flex justify-content-between align-items-center">
                <span class="text-muted small">Sayfa <?= $rp ?> / <?= $totalResPages ?></span>
                <?= renderPagination($rp, $totalResPages, $baseQuery, 'rp') ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
