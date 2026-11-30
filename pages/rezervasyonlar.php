<?php
declare(strict_types=1);
/**
 * Rezervasyon Yönetimi (4-Tablo JOIN + Arama + Filtre + Pagination + Canlı SQL + Hızlı Yolcu Arama)
 */
$perPage = 20;
$q = trim((string)($_GET['q'] ?? ''));
$sirketFilter = trim((string)($_GET['sirket'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));

// 2000+ yolcuyu <select> içine basmak yerine yalnızca sayı + ilk 25 öneri + AJAX arama kullan
$passengerCount = (int)$pdo->query('SELECT COUNT(*) FROM `YOLCU`')->fetchColumn();
$initialPassengers = $pdo->query('SELECT `kimlik_no`, `ad` FROM `YOLCU` ORDER BY `ad` ASC LIMIT 25')->fetchAll();

$airlines = $pdo->query('SELECT `sirket_kodu`, `sirket_adi` FROM `HAVAYOLU_SIRKETI` ORDER BY `sirket_adi` ASC')->fetchAll();
$flights = $pdo->query(
    'SELECT u.`ucus_no`, u.`kalkis_yeri`, u.`varis_yeri`, h.`sirket_adi`
     FROM `UCUS` u
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.`sirket_kodu` = h.`sirket_kodu`
     ORDER BY u.`ucus_no` ASC'
)->fetchAll();

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(r.`rezervasyon_kodu` LIKE ? OR y.`ad` LIKE ? OR y.`kimlik_no` LIKE ? OR u.`ucus_no` LIKE ? OR h.`sirket_adi` LIKE ? OR r.`koltuk_no` LIKE ? OR u.`kalkis_yeri` LIKE ? OR u.`varis_yeri` LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like, $like, $like, $like);
}
if ($sirketFilter !== '') {
    $conditions[] = 'h.`sirket_kodu` = ?';
    $params[] = $sirketFilter;
}
$where = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

$stmtCount = $pdo->prepare(
    "SELECT COUNT(*)
     FROM `REZERVASYON` r
     INNER JOIN `YOLCU` y ON r.`kimlik_no` = y.`kimlik_no`
     INNER JOIN `UCUS` u ON r.`ucus_no` = u.`ucus_no`
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.`sirket_kodu` = h.`sirket_kodu`
     {$where}"
);
$stmtCount->execute($params);
$totalRows = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$stmtRes = $pdo->prepare(
    "SELECT r.`rezervasyon_kodu`, r.`tarih`, r.`koltuk_no`,
            y.`kimlik_no`, y.`ad` AS yolcu_adi,
            u.`ucus_no`, u.`kalkis_yeri`, u.`varis_yeri`,
            h.`sirket_kodu`, h.`sirket_adi`
     FROM `REZERVASYON` r
     INNER JOIN `YOLCU` y ON r.`kimlik_no` = y.`kimlik_no`
     INNER JOIN `UCUS` u ON r.`ucus_no` = u.`ucus_no`
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.`sirket_kodu` = h.`sirket_kodu`
     {$where}
     ORDER BY r.`tarih` DESC, r.`rezervasyon_kodu` ASC
     LIMIT {$perPage} OFFSET {$offset}"
);
$stmtRes->execute($params);
$reservations = $stmtRes->fetchAll();

$queryParams = array_filter([
    'tab'    => 'rezervasyonlar',
    'q'      => $q !== '' ? $q : null,
    'sirket' => $sirketFilter !== '' ? $sirketFilter : null,
], static fn($v) => $v !== null);
$returnQuery = http_build_query(array_merge($queryParams, ['page' => $page]));
$lastSql = getLastSql('rezervasyonlar');
?>

<div class="mb-4">
    <h2 class="h4 mb-1 fw-bold text-primary">
        <i class="bi bi-ticket-perforated-fill me-2"></i>Rezervasyon Yönetimi
    </h2>
    <p class="text-muted mb-0 small">
        Kayıtlı yolcu ve uçuşları seçerek yeni rezervasyon oluşturun ve 4 tabloyu birleştiren (JOIN) sayfalı listeden yönetin.
    </p>
</div>

<!-- Yeni Rezervasyon Oluşturma Formu -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h3 class="h6 mb-0 fw-bold"><i class="bi bi-plus-circle me-1 text-success"></i>Yeni Rezervasyon Oluştur</h3>
    </div>
    <div class="card-body">
        <?php if ($passengerCount === 0 || empty($flights)): ?>
            <div class="alert alert-warning mb-0">
                Rezervasyon oluşturabilmek için en az bir <a href="?tab=yolcular" class="alert-link">Yolcu</a> ve bir <a href="?tab=ucuslar" class="alert-link">Uçuş</a> kaydı bulunmalıdır.
            </div>
        <?php else: ?>
            <form id="formAddReservation" method="post" action="index.php">
                <input type="hidden" name="action" value="add_reservation">
                <input type="hidden" name="redirect_tab" value="rezervasyonlar">
                <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Rezervasyon Kodu (PK) *</label>
                        <input type="text" name="rezervasyon_kodu" class="form-control" maxlength="15" placeholder="Örn: PNR20001" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">
                            Yolcu Kimlik No (FK) *
                            <span class="text-muted fw-normal">(Ad veya Kimlik No yazarak arayın)</span>
                        </label>
                        <input type="text" id="yolcuKimlikInput" name="kimlik_no" list="yolcuDatalist"
                               class="form-control" maxlength="11" placeholder="Örn: 10000000001 veya Ahmet..." autocomplete="off" required>
                        <datalist id="yolcuDatalist">
                            <?php foreach ($initialPassengers as $p): ?>
                                <option value="<?= e($p['kimlik_no']) ?>"><?= e($p['ad']) ?> (<?= e($p['kimlik_no']) ?>)</option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Uçuş (FK) *</label>
                        <select name="ucus_no" class="form-select" required>
                            <option value="">-- Uçuş Seçiniz --</option>
                            <?php foreach ($flights as $f): ?>
                                <option value="<?= e($f['ucus_no']) ?>">
                                    <?= e($f['ucus_no']) ?> — <?= e($f['sirket_adi']) ?> (<?= e($f['kalkis_yeri']) ?> &rarr; <?= e($f['varis_yeri']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Rezervasyon Tarihi *</label>
                        <input type="date" name="tarih" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Koltuk No *</label>
                        <input type="text" name="koltuk_no" class="form-control" maxlength="5" placeholder="Örn: 14A" required>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1"></i>Rezervasyonu Oluştur
                        </button>
                    </div>
                </div>
            </form>

            <!-- SQL Önizleme / Son Çalıştırılan SQL -->
            <div class="mt-3 pt-3 border-top">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-secondary"><i class="bi bi-terminal me-1"></i>SQL İşlem Kodu (INSERT)</span>
                    <span class="badge bg-secondary-subtle text-secondary border">Prepared Statement</span>
                </div>
                <pre class="sql-preview-box p-2 mb-0"><code id="sqlPreviewReservation"></code></pre>
                <?php if ($lastSql !== null): ?>
                    <div class="mt-2 small text-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Son Çalıştırılan SQL:</div>
                    <pre class="sql-preview-box p-2 mb-0 border border-success"><code><?= e($lastSql) ?></code></pre>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Rezervasyonlar Listesi (4-Tablo JOIN) -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h3 class="h6 mb-0 fw-bold"><i class="bi bi-list-ul me-1"></i>Tüm Rezervasyonlar (4-Tablo JOIN)</h3>
            <span class="badge bg-danger"><?= number_format($totalRows, 0, ',', '.') ?> rezervasyon</span>
        </div>
        <form method="get" action="index.php" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="hidden" name="tab" value="rezervasyonlar">
            <select name="sirket" class="form-select form-select-sm" style="width: auto; max-width: 190px;" onchange="this.form.submit()">
                <option value="">Tüm Şirketler</option>
                <?php foreach ($airlines as $a): ?>
                    <option value="<?= e($a['sirket_kodu']) ?>" <?= $sirketFilter === $a['sirket_kodu'] ? 'selected' : '' ?>>
                        <?= e($a['sirket_kodu']) ?> - <?= e($a['sirket_adi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="input-group input-group-sm" style="width: 260px;">
                <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="PNR, yolcu, uçuş, koltuk ara...">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            </div>
            <?php if ($q !== '' || $sirketFilter !== ''): ?>
                <a href="?tab=rezervasyonlar" class="btn btn-sm btn-outline-secondary" title="Filtreleri Temizle"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Rezervasyon Kodu</th>
                        <th>Yolcu Adı</th>
                        <th>Şirket</th>
                        <th>Uçuş No</th>
                        <th>Rota</th>
                        <th>Tarih</th>
                        <th>Koltuk</th>
                        <th class="text-end">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Kriterlere uygun rezervasyon bulunamadı.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reservations as $r): ?>
                            <tr>
                                <td class="fw-bold font-monospace"><?= e($r['rezervasyon_kodu']) ?></td>
                                <td>
                                    <?= e($r['yolcu_adi']) ?>
                                    <div class="small text-muted font-monospace"><?= e($r['kimlik_no']) ?></div>
                                </td>
                                <td><?= e($r['sirket_adi']) ?></td>
                                <td class="font-monospace fw-semibold"><?= e($r['ucus_no']) ?></td>
                                <td class="small"><?= e($r['kalkis_yeri']) ?> &rarr; <?= e($r['varis_yeri']) ?></td>
                                <td class="small"><?= e(date('d.m.Y', strtotime($r['tarih']))) ?></td>
                                <td><span class="badge bg-primary"><?= e($r['koltuk_no']) ?></span></td>
                                <td class="text-end">
                                    <form method="post" action="index.php" class="d-inline"
                                          onsubmit="return confirm('<?= e($r['rezervasyon_kodu']) ?> kodlu rezervasyonu silmek istediğinize emin misiniz?');">
                                        <input type="hidden" name="action" value="delete_reservation">
                                        <input type="hidden" name="redirect_tab" value="rezervasyonlar">
                                        <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                        <input type="hidden" name="rezervasyon_kodu" value="<?= e($r['rezervasyon_kodu']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash me-1"></i>Sil
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="card-footer bg-white border-top py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="text-muted small">Sayfa <?= $page ?> / <?= $totalPages ?> (Toplam <?= number_format($totalRows, 0, ',', '.') ?> rezervasyon)</span>
        <?= renderPagination($page, $totalPages, $queryParams, 'page') ?>
    </div>
    <?php endif; ?>
</div>

<script>
window.addEventListener('DOMContentLoaded', function () {
    bindLiveSqlPreview('formAddReservation', 'sqlPreviewReservation', function (f, esc) {
        var kod = esc((f.rezervasyon_kodu.value || '').toUpperCase(), 'PNR20001');
        var trh = esc(f.tarih.value, '<?= date('Y-m-d') ?>');
        var klt = esc((f.koltuk_no.value || '').toUpperCase(), '14A');
        var tc  = esc(f.kimlik_no.value, '10000000001');
        var ucs = esc(f.ucus_no.value, 'TK1001');
        return "INSERT INTO `REZERVASYON` (`rezervasyon_kodu`, `tarih`, `koltuk_no`, `kimlik_no`, `ucus_no`)\nVALUES (" + kod + ", " + trh + ", " + klt + ", " + tc + ", " + ucs + ");";
    });

    // 2000+ yolcu için debounced AJAX datalist araması
    var input = document.getElementById('yolcuKimlikInput');
    var datalist = document.getElementById('yolcuDatalist');
    if (input && datalist) {
        var timer = null;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            timer = setTimeout(function () {
                fetch('index.php?ajax=yolcu_ara&q=' + encodeURIComponent(q))
                    .then(function (r) { return r.json(); })
                    .then(function (items) {
                        datalist.innerHTML = '';
                        items.forEach(function (item) {
                            var opt = document.createElement('option');
                            opt.value = item.kimlik_no;
                            opt.textContent = item.ad + ' (' + item.kimlik_no + ')';
                            datalist.appendChild(opt);
                        });
                    })
                    .catch(function () {});
            }, 180);
        });
    }
});
</script>
