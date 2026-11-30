<?php
declare(strict_types=1);
/**
 * Normal Kullanıcı Bilet Alma & Rezervasyonlarım Ekranı
 * - Bilet uygulaması tarzında uçuş arama (Nereden / Nereye / Şirket / Tarih)
 * - Boarding-pass tarzında sayfalı uçuş kartları
 * - İnteraktif 30x6 uçak koltuk haritası modalı + canlı SQL önizleme
 * - Kullanıcının kendi biletleri ve iptal işlemi
 */
$profile = getCurrentUserProfile($pdo);
$lastSql = getLastSql('bilet');

$perPage = 10;
$nereden = trim((string)($_GET['nereden'] ?? ''));
$nereye  = trim((string)($_GET['nereye'] ?? ''));
$sirket  = trim((string)($_GET['sirket'] ?? ''));
$tarih   = trim((string)($_GET['tarih'] ?? ''));
$page    = max(1, (int)($_GET['page'] ?? 1));

// Arama dropdown seçenekleri
$departureCities = $pdo->query('SELECT DISTINCT `kalkis_yeri` FROM `UCUS` ORDER BY `kalkis_yeri` ASC')->fetchAll(PDO::FETCH_COLUMN);
$arrivalCities   = $pdo->query('SELECT DISTINCT `varis_yeri` FROM `UCUS` ORDER BY `varis_yeri` ASC')->fetchAll(PDO::FETCH_COLUMN);
$airlines        = $pdo->query('SELECT `sirket_kodu`, `sirket_adi` FROM `HAVAYOLU_SIRKETI` ORDER BY `sirket_adi` ASC')->fetchAll();

// Uçuş sorgusu (filtre + sayfalama)
$conditions = [];
$params = [];
if ($nereden !== '') {
    $conditions[] = 'u.`kalkis_yeri` = ?';
    $params[] = $nereden;
}
if ($nereye !== '') {
    $conditions[] = 'u.`varis_yeri` = ?';
    $params[] = $nereye;
}
if ($sirket !== '') {
    $conditions[] = 'u.`sirket_kodu` = ?';
    $params[] = $sirket;
}
if ($tarih !== '') {
    $conditions[] = 'DATE(u.`kalkis_saati`) = ?';
    $params[] = $tarih;
}
$where = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM `UCUS` u {$where}");
$stmtCount->execute($params);
$totalFlights = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalFlights / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$stmtFlights = $pdo->prepare(
    "SELECT u.*, h.`sirket_adi`,
            (SELECT COUNT(DISTINCT r.`koltuk_no`) FROM `REZERVASYON` r WHERE r.`ucus_no` = u.`ucus_no`) AS dolu_koltuk
     FROM `UCUS` u
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.`sirket_kodu` = h.`sirket_kodu`
     {$where}
     ORDER BY u.`kalkis_saati` ASC
     LIMIT {$perPage} OFFSET {$offset}"
);
$stmtFlights->execute($params);
$flights = $stmtFlights->fetchAll();

// Kullanıcının kendi biletleri
$myTickets = [];
if ($profile !== null) {
    $stmtMy = $pdo->prepare(
        'SELECT r.`rezervasyon_kodu`, r.`tarih`, r.`koltuk_no`,
                u.`ucus_no`, u.`kalkis_yeri`, u.`varis_yeri`, u.`kalkis_saati`, u.`varis_saati`,
                h.`sirket_kodu`, h.`sirket_adi`
         FROM `REZERVASYON` r
         INNER JOIN `UCUS` u ON r.`ucus_no` = u.`ucus_no`
         INNER JOIN `HAVAYOLU_SIRKETI` h ON u.`sirket_kodu` = h.`sirket_kodu`
         WHERE r.`kimlik_no` = ?
         ORDER BY r.`tarih` DESC, r.`rezervasyon_kodu` DESC'
    );
    $stmtMy->execute([$profile['kimlik_no']]);
    $myTickets = $stmtMy->fetchAll();
}

$queryParams = array_filter([
    'tab'     => 'bilet',
    'nereden' => $nereden !== '' ? $nereden : null,
    'nereye'  => $nereye !== '' ? $nereye : null,
    'sirket'  => $sirket !== '' ? $sirket : null,
    'tarih'   => $tarih !== '' ? $tarih : null,
], static fn($v) => $v !== null);
$returnQuery = http_build_query(array_merge($queryParams, ['page' => $page]));
$suggestedPnr = generateUniquePnr($pdo);
?>

<style>
    .flight-card {
        border-left: 4px solid #0d6efd;
        transition: box-shadow 0.15s ease;
    }
    .flight-card:hover {
        box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .08) !important;
    }
    .flight-line {
        position: relative;
        height: 2px;
        background: #cbd5e1;
        flex-grow: 1;
    }
    .flight-line i {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(90deg);
        background: #fff;
        padding: 0 6px;
        color: #0d6efd;
    }
    .seat-grid {
        display: grid;
        grid-template-columns: repeat(3, 38px) 22px repeat(3, 38px);
        gap: 6px;
        justify-content: center;
    }
    .seat-btn {
        width: 38px;
        height: 34px;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0;
        border-radius: 6px;
    }
    .seat-aisle {
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        color: #94a3b8;
    }
    @media (max-width: 575.98px) {
        .seat-grid {
            grid-template-columns: repeat(3, 32px) 16px repeat(3, 32px);
            gap: 4px;
        }
        .seat-btn {
            width: 32px;
            height: 30px;
            font-size: 0.65rem;
        }
    }
    .boarding-pass {
        border-left: 5px solid #198754;
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h2 class="h4 mb-1 fw-bold text-primary">
            <i class="bi bi-ticket-detailed-fill me-2"></i>Uçak Bileti Ara &amp; Rezervasyon Yap
        </h2>
        <p class="text-muted mb-0 small">
            Rotanızı seçin, uygun uçuşları inceleyin ve uçak koltuk haritasından koltuğunuzu seçerek anında biletinizi oluşturun.
        </p>
    </div>
    <?php if ($profile !== null): ?>
        <span class="badge bg-success-subtle text-success border border-success-subtle py-2 px-3">
            <i class="bi bi-person-check-fill me-1"></i>Yolcu: <?= e($profile['ad']) ?> (<?= e($profile['kimlik_no']) ?>)
        </span>
    <?php endif; ?>
</div>

<?php if ($profile === null): ?>
    <div class="alert alert-warning border-0 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            <strong>Profiliniz henüz oluşturulmamış!</strong> Uçuşları inceleyebilirsiniz ancak bilet satın alabilmek için önce Yolcu Profilinizi oluşturmanız gerekir.
        </div>
        <a href="?tab=profil" class="btn btn-warning btn-sm fw-semibold">
            <i class="bi bi-person-plus-fill me-1"></i>Profil Oluştur
        </a>
    </div>
<?php endif; ?>

<?php if ($lastSql !== null): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-2 px-3">
            <div class="small text-success fw-semibold mb-1"><i class="bi bi-terminal me-1"></i>Son Çalıştırılan Rezervasyon SQL Sorgusu:</div>
            <pre class="sql-preview-box p-2 mb-0 border border-success"><code><?= e($lastSql) ?></code></pre>
        </div>
    </div>
<?php endif; ?>

<!-- Biletlerim (Kullanıcının Kendi Rezervasyonları) -->
<?php if (!empty($myTickets)): ?>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h3 class="h6 mb-0 fw-bold text-success">
            <i class="bi bi-bag-check-fill me-1"></i>Biletlerim / Aktif Rezervasyonlarım
        </h3>
        <span class="badge bg-success"><?= count($myTickets) ?> bilet</span>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($myTickets as $t): ?>
                <div class="col-md-6">
                    <div class="card boarding-pass border shadow-sm h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="badge bg-primary me-1"><?= e($t['sirket_kodu']) ?></span>
                                    <span class="fw-bold"><?= e($t['sirket_adi']) ?></span>
                                    <span class="text-muted small font-monospace ms-1"><?= e($t['ucus_no']) ?></span>
                                </div>
                                <span class="badge bg-dark font-monospace">PNR: <?= e($t['rezervasyon_kodu']) ?></span>
                            </div>
                            <div class="d-flex align-items-center justify-content-between my-2">
                                <div>
                                    <div class="fs-5 fw-bold"><?= e(date('H:i', strtotime($t['kalkis_saati']))) ?></div>
                                    <div class="small text-muted"><?= e($t['kalkis_yeri']) ?></div>
                                </div>
                                <div class="flight-line mx-3"><i class="bi bi-airplane-fill"></i></div>
                                <div class="text-end">
                                    <div class="fs-5 fw-bold"><?= e(date('H:i', strtotime($t['varis_saati']))) ?></div>
                                    <div class="small text-muted"><?= e($t['varis_yeri']) ?></div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                                <div>
                                    <span class="text-muted me-2"><i class="bi bi-calendar-event me-1"></i><?= e(date('d.m.Y', strtotime($t['kalkis_saati']))) ?></span>
                                    <span class="badge bg-success">Koltuk: <?= e($t['koltuk_no']) ?></span>
                                </div>
                                <form method="post" action="index.php" class="d-inline"
                                      onsubmit="return confirm('<?= e($t['rezervasyon_kodu']) ?> kodlu biletinizi iptal etmek istediğinize emin misiniz?');">
                                    <input type="hidden" name="action" value="user_cancel_reservation">
                                    <input type="hidden" name="redirect_tab" value="bilet">
                                    <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                    <input type="hidden" name="rezervasyon_kodu" value="<?= e($t['rezervasyon_kodu']) ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                        <i class="bi bi-x-circle me-1"></i>İptal Et
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Uçuş Arama Paneli -->
<div class="card border-0 shadow-sm mb-4 bg-white">
    <div class="card-body p-4">
        <form method="get" action="index.php">
            <input type="hidden" name="tab" value="bilet">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted"><i class="bi bi-geo-alt-fill text-primary me-1"></i>Nereden</label>
                    <select name="nereden" class="form-select">
                        <option value="">Tüm Kalkış Noktaları</option>
                        <?php foreach ($departureCities as $city): ?>
                            <option value="<?= e($city) ?>" <?= $nereden === $city ? 'selected' : '' ?>><?= e($city) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted"><i class="bi bi-geo-alt text-danger me-1"></i>Nereye</label>
                    <select name="nereye" class="form-select">
                        <option value="">Tüm Varış Noktaları</option>
                        <?php foreach ($arrivalCities as $city): ?>
                            <option value="<?= e($city) ?>" <?= $nereye === $city ? 'selected' : '' ?>><?= e($city) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted"><i class="bi bi-building me-1"></i>Havayolu</label>
                    <select name="sirket" class="form-select">
                        <option value="">Tümü</option>
                        <?php foreach ($airlines as $a): ?>
                            <option value="<?= e($a['sirket_kodu']) ?>" <?= $sirket === $a['sirket_kodu'] ? 'selected' : '' ?>>
                                <?= e($a['sirket_adi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted"><i class="bi bi-calendar3 me-1"></i>Uçuş Tarihi</label>
                    <input type="date" name="tarih" value="<?= e($tarih) ?>" class="form-control">
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-search me-1"></i>Uçuş Ara
                    </button>
                    <?php if ($nereden !== '' || $nereye !== '' || $sirket !== '' || $tarih !== ''): ?>
                        <a href="?tab=bilet" class="btn btn-outline-secondary" title="Filtreleri Temizle"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Uçuş Sonuçları (Bilet Kartları) -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="h6 fw-bold mb-0">
        <i class="bi bi-airplane me-1 text-primary"></i>Uygun Uçuşlar
        <span class="badge bg-primary ms-1"><?= number_format($totalFlights, 0, ',', '.') ?> uçuş</span>
    </h3>
    <?php if ($totalPages > 1): ?>
        <span class="text-muted small">Sayfa <?= $page ?> / <?= $totalPages ?></span>
    <?php endif; ?>
</div>

<?php if (empty($flights)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-airplane-engines fs-1 d-block mb-2 opacity-50"></i>
            Seçtiğiniz kriterlere uygun uçuş bulunamadı. Filtreleri değiştirerek tekrar deneyin.
        </div>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-3 mb-4">
        <?php foreach ($flights as $f): ?>
            <?php
            $depTs = strtotime($f['kalkis_saati']);
            $arrTs = strtotime($f['varis_saati']);
            $diffMin = max(1, (int)round(($arrTs - $depTs) / 60));
            $hrs = intdiv($diffMin, 60);
            $mins = $diffMin % 60;
            $durationText = ($hrs > 0 ? "{$hrs}s " : '') . "{$mins}dk";
            $dolu = (int)$f['dolu_koltuk'];
            $kalan = max(0, 180 - $dolu);
            ?>
            <div class="card border-0 shadow-sm flight-card">
                <div class="card-body p-3">
                    <div class="row align-items-center g-3">
                        <div class="col-md-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-2 font-monospace fs-6">
                                    <?= e($f['sirket_kodu']) ?>
                                </span>
                                <div>
                                    <div class="fw-bold text-dark"><?= e($f['sirket_adi']) ?></div>
                                    <div class="small text-muted font-monospace"><?= e($f['ucus_no']) ?> &bull; <?= e(date('d.m.Y', $depTs)) ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="text-center">
                                    <div class="fs-4 fw-bold text-dark lh-1"><?= e(date('H:i', $depTs)) ?></div>
                                    <div class="small text-muted mt-1"><?= e($f['kalkis_yeri']) ?></div>
                                </div>
                                <div class="px-3 flex-grow-1 text-center">
                                    <div class="small text-muted mb-1"><?= e($durationText) ?></div>
                                    <div class="d-flex align-items-center">
                                        <div class="flight-line"><i class="bi bi-airplane-fill"></i></div>
                                    </div>
                                    <div class="small text-success mt-1">Direkt</div>
                                </div>
                                <div class="text-center">
                                    <div class="fs-4 fw-bold text-dark lh-1"><?= e(date('H:i', $arrTs)) ?></div>
                                    <div class="small text-muted mt-1"><?= e($f['varis_yeri']) ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-2 text-md-center">
                            <span class="badge <?= $kalan > 20 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?> border">
                                <i class="bi bi-grid-3x3-gap me-1"></i><?= $kalan ?> boş koltuk
                            </span>
                            <div class="small text-muted mt-1"><?= $dolu ?> / 180 dolu</div>
                        </div>

                        <div class="col-md-2 text-md-end">
                            <?php if ($profile !== null): ?>
                                <button type="button"
                                        class="btn btn-primary w-100 fw-semibold btn-open-seat-picker"
                                        data-bs-toggle="modal"
                                        data-bs-target="#seatPickerModal"
                                        data-ucus-no="<?= e($f['ucus_no']) ?>"
                                        data-sirket="<?= e($f['sirket_adi']) ?>"
                                        data-rota="<?= e($f['kalkis_yeri'] . ' → ' . $f['varis_yeri']) ?>"
                                        data-zaman="<?= e(date('d.m.Y H:i', $depTs) . ' - ' . date('H:i', $arrTs)) ?>">
                                    <i class="bi bi-check2-square me-1"></i>Koltuk Seç
                                </button>
                            <?php else: ?>
                                <a href="?tab=profil" class="btn btn-outline-warning w-100 btn-sm fw-semibold">
                                    Önce Profil Oluştur
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-muted small">Sayfa <?= $page ?> / <?= $totalPages ?> (Toplam <?= number_format($totalFlights, 0, ',', '.') ?> uçuş)</span>
            <?= renderPagination($page, $totalPages, $queryParams, 'page') ?>
        </div>
    </div>
    <?php endif; ?>
<?php endif; ?>

<!-- İnteraktif Koltuk Seçimi ve Bilet Onay Modalı -->
<?php if ($profile !== null): ?>
<div class="modal fade" id="seatPickerModal" tabindex="-1" aria-labelledby="seatPickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="seatPickerModalLabel">
                        <i class="bi bi-airplane-fill me-2"></i>Koltuk Seçimi ve Bilet Onayı
                    </h5>
                    <div class="small text-white-50" id="modalFlightSummary"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <form method="post" action="index.php" id="formSeatBooking">
                <input type="hidden" name="action" value="user_book_flight">
                <input type="hidden" name="redirect_tab" value="bilet">
                <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                <input type="hidden" name="ucus_no" id="bookingUcusNo" value="">
                <input type="hidden" name="koltuk_no" id="bookingKoltukNo" value="">

                <div class="modal-body p-4">
                    <div class="row g-3 mb-3 align-items-center">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">
                                <i class="bi bi-lock-fill text-muted me-1"></i>Rezervasyon Kodu (PNR)
                            </label>
                            <input type="text" class="form-control form-control-sm font-monospace bg-light text-muted"
                                   value="Otomatik Atanır (Örn: <?= e($suggestedPnr) ?>)" readonly tabindex="-1">
                            <div class="form-text small">PNR kodu sistem tarafından otomatik oluşturulur, değiştirilemez.</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small fw-semibold mb-1">Koltuk Durumu</div>
                            <div class="d-flex gap-3 small">
                                <span><span class="badge bg-light text-dark border">&nbsp;</span> Boş</span>
                                <span><span class="badge bg-success">&nbsp;</span> Seçili: <strong id="selectedSeatBadge">Seçilmedi</strong></span>
                                <span><span class="badge bg-danger">&nbsp;</span> Dolu</span>
                            </div>
                        </div>
                    </div>

                    <!-- Uçak Kabini Koltuk Haritası -->
                    <div class="bg-light rounded p-3 border mb-3" style="max-height: 300px; overflow-y: auto;">
                        <div class="text-center text-muted small fw-semibold mb-2">
                            <i class="bi bi-caret-up-fill"></i> ÖN (KOKPİT) &mdash; A B C &nbsp;|&nbsp; KORİDOR &nbsp;|&nbsp; D E F
                        </div>
                        <div id="seatGridContainer" class="seat-grid"></div>
                    </div>

                    <!-- Canlı SQL Önizleme -->
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold text-secondary"><i class="bi bi-terminal me-1"></i>SQL İşlem Kodu (INSERT)</span>
                            <span class="badge bg-secondary-subtle text-secondary border">Prepared Statement</span>
                        </div>
                        <pre class="sql-preview-box p-2 mb-0"><code id="sqlPreviewTicket"></code></pre>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="submit" class="btn btn-success fw-semibold" id="btnConfirmBooking" disabled>
                        <i class="bi bi-check2-circle me-1"></i>Rezervasyonu Onayla (Bilet Al)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.addEventListener('DOMContentLoaded', function () {
    var userKimlik = <?= json_encode($profile['kimlik_no']) ?>;
    var todayDate  = <?= json_encode(date('Y-m-d')) ?>;
    var ucusInput  = document.getElementById('bookingUcusNo');
    var koltukInput = document.getElementById('bookingKoltukNo');
    var summaryEl  = document.getElementById('modalFlightSummary');
    var seatBadge  = document.getElementById('selectedSeatBadge');
    var gridEl     = document.getElementById('seatGridContainer');
    var confirmBtn = document.getElementById('btnConfirmBooking');
    var sqlEl      = document.getElementById('sqlPreviewTicket');

    function updateTicketSql() {
        var koltuk = koltukInput.value || '??';
        var ucus = ucusInput.value || 'TK1001';
        sqlEl.textContent =
            "INSERT INTO `REZERVASYON` (`rezervasyon_kodu`, `tarih`, `koltuk_no`, `kimlik_no`, `ucus_no`)\n" +
            "VALUES ('<OTOMATIK_PNR>', '" + todayDate + "', '" + koltuk + "', '" + userKimlik + "', '" + ucus + "');";
    }

    function renderSeats(occupiedSet) {
        gridEl.innerHTML = '';
        var colsLeft = ['A', 'B', 'C'];
        var colsRight = ['D', 'E', 'F'];

        for (var row = 1; row <= 30; row++) {
            var rowStr = row < 10 ? '0' + row : '' + row;

            colsLeft.forEach(function (c) {
                gridEl.appendChild(createSeatBtn(rowStr + c, occupiedSet.has(rowStr + c)));
            });

            var aisle = document.createElement('div');
            aisle.className = 'seat-aisle';
            aisle.textContent = rowStr;
            gridEl.appendChild(aisle);

            colsRight.forEach(function (c) {
                gridEl.appendChild(createSeatBtn(rowStr + c, occupiedSet.has(rowStr + c)));
            });
        }
    }

    function createSeatBtn(seatCode, isOccupied) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = seatCode;
        btn.className = 'btn seat-btn ' + (isOccupied ? 'btn-danger disabled' : 'btn-outline-primary bg-white');
        if (isOccupied) {
            btn.disabled = true;
            btn.title = 'Bu koltuk dolu';
        } else {
            btn.addEventListener('click', function () {
                gridEl.querySelectorAll('.seat-selected').forEach(function (el) {
                    el.classList.remove('btn-success', 'text-white', 'seat-selected');
                    el.classList.add('btn-outline-primary', 'bg-white');
                });
                btn.classList.remove('btn-outline-primary', 'bg-white');
                btn.classList.add('btn-success', 'text-white', 'seat-selected');
                koltukInput.value = seatCode;
                seatBadge.textContent = seatCode;
                confirmBtn.disabled = false;
                updateTicketSql();
            });
        }
        return btn;
    }

    document.querySelectorAll('.btn-open-seat-picker').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            var ucusNo = trigger.getAttribute('data-ucus-no');
            var sirket = trigger.getAttribute('data-sirket');
            var rota   = trigger.getAttribute('data-rota');
            var zaman  = trigger.getAttribute('data-zaman');

            ucusInput.value = ucusNo;
            koltukInput.value = '';
            seatBadge.textContent = 'Seçilmedi';
            confirmBtn.disabled = true;
            summaryEl.textContent = sirket + ' (' + ucusNo + ') • ' + rota + ' • ' + zaman;
            gridEl.innerHTML = '<div class="text-center text-muted small py-3" style="grid-column: 1 / -1;">Koltuklar yükleniyor...</div>';
            updateTicketSql();

            fetch('index.php?ajax=dolu_koltuklar&ucus_no=' + encodeURIComponent(ucusNo))
                .then(function (r) { return r.json(); })
                .then(function (list) {
                    renderSeats(new Set(list));
                })
                .catch(function () {
                    renderSeats(new Set());
                });
        });
    });
});
</script>
<?php endif; ?>
