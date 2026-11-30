<?php
declare(strict_types=1);
/**
 * Havayolu Şirketleri & Telefon Numaraları Yönetimi (Arama + Pagination + Canlı SQL)
 */
$perPage = 5;
$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));

// Telefon ekleme dropdown'ı için tüm şirket kodları (hafif sorgu)
$allAirlinesForSelect = $pdo->query('SELECT `sirket_kodu`, `sirket_adi` FROM `HAVAYOLU_SIRKETI` ORDER BY `sirket_kodu` ASC')->fetchAll();

// Arama ve Sayfalama
$where = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE h.`sirket_kodu` LIKE ? OR h.`sirket_adi` LIKE ? OR h.`adres` LIKE ?
              OR EXISTS (SELECT 1 FROM `HAVAYOLU_TELEFON` t WHERE t.`sirket_kodu` = h.`sirket_kodu` AND t.`telefon_no` LIKE ?)';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like, $like];
}

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM `HAVAYOLU_SIRKETI` h {$where}");
$stmtCount->execute($params);
$totalRows = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$stmtAirlines = $pdo->prepare(
    "SELECT h.* FROM `HAVAYOLU_SIRKETI` h {$where} ORDER BY h.`sirket_kodu` ASC LIMIT {$perPage} OFFSET {$offset}"
);
$stmtAirlines->execute($params);
$airlines = $stmtAirlines->fetchAll();

// Yalnızca bu sayfada listelenen şirketlerin telefonlarını çek (N+1 ve gereksiz yük yok)
$phonesByAirline = [];
if (!empty($airlines)) {
    $codes = array_column($airlines, 'sirket_kodu');
    $inPlaceholders = implode(', ', array_fill(0, count($codes), '?'));
    $phonesStmt = $pdo->prepare(
        "SELECT `sirket_kodu`, `telefon_no` FROM `HAVAYOLU_TELEFON` WHERE `sirket_kodu` IN ({$inPlaceholders}) ORDER BY `sirket_kodu`, `telefon_no`"
    );
    $phonesStmt->execute($codes);
    foreach ($phonesStmt->fetchAll() as $p) {
        $phonesByAirline[$p['sirket_kodu']][] = $p['telefon_no'];
    }
}

$queryParams = array_filter(['tab' => 'sirketler', 'q' => $q !== '' ? $q : null], static fn($v) => $v !== null);
$returnQuery = http_build_query(array_merge($queryParams, ['page' => $page]));
$lastAirlineSql = getLastSql('sirketler_airline');
$lastPhoneSql = getLastSql('sirketler_phone');
?>

<div class="mb-4">
    <h2 class="h4 mb-1 fw-bold text-primary">
        <i class="bi bi-building me-2"></i>Havayolu Şirketleri ve Telefon Numaraları
    </h2>
    <p class="text-muted mb-0 small">
        <code>HAVAYOLU_SIRKETI</code> ve çok değerli nitelik tablosu <code>HAVAYOLU_TELEFON</code> üzerinde ekleme, arama, sayfalı listeleme ve silme işlemleri.
    </p>
</div>

<div class="row g-4 mb-4">
    <!-- Yeni Havayolu Şirketi Ekleme -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h3 class="h6 mb-0 fw-bold"><i class="bi bi-plus-circle me-1 text-success"></i>Yeni Havayolu Şirketi Ekle</h3>
            </div>
            <div class="card-body d-flex flex-column">
                <form id="formAddAirline" method="post" action="index.php">
                    <input type="hidden" name="action" value="add_airline">
                    <input type="hidden" name="redirect_tab" value="sirketler">
                    <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Şirket Kodu (PK) *</label>
                            <input type="text" name="sirket_kodu" class="form-control" maxlength="10" placeholder="Örn: THY" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Şirket Adı *</label>
                            <input type="text" name="sirket_adi" class="form-control" maxlength="100" placeholder="Örn: Türk Hava Yolları" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Merkez Adresi *</label>
                            <input type="text" name="adres" class="form-control" maxlength="255" placeholder="Şirket adresi..." required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>Şirketi Kaydet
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
                    <pre class="sql-preview-box p-2 mb-0"><code id="sqlPreviewAirline"></code></pre>
                    <?php if ($lastAirlineSql !== null): ?>
                        <div class="mt-2 small text-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Son Çalıştırılan SQL:</div>
                        <pre class="sql-preview-box p-2 mb-0 border border-success"><code><?= e($lastAirlineSql) ?></code></pre>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Şirkete Telefon Numarası Ekleme -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h3 class="h6 mb-0 fw-bold"><i class="bi bi-telephone-plus me-1 text-info"></i>Şirkete Telefon Numarası Ekle</h3>
            </div>
            <div class="card-body d-flex flex-column">
                <form id="formAddPhone" method="post" action="index.php">
                    <input type="hidden" name="action" value="add_phone">
                    <input type="hidden" name="redirect_tab" value="sirketler">
                    <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Havayolu Şirketi (FK) *</label>
                            <select name="sirket_kodu" class="form-select" required <?= empty($allAirlinesForSelect) ? 'disabled' : '' ?>>
                                <option value="">-- Şirket Seçiniz --</option>
                                <?php foreach ($allAirlinesForSelect as $a): ?>
                                    <option value="<?= e($a['sirket_kodu']) ?>">
                                        <?= e($a['sirket_kodu']) ?> - <?= e($a['sirket_adi']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Telefon Numarası *</label>
                            <input type="text" name="telefon_no" class="form-control" maxlength="20" placeholder="Örn: +90 212 444 0 849" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-info text-white" <?= empty($allAirlinesForSelect) ? 'disabled' : '' ?>>
                                <i class="bi bi-plus-lg me-1"></i>Telefon Ekle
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
                    <pre class="sql-preview-box p-2 mb-0"><code id="sqlPreviewPhone"></code></pre>
                    <?php if ($lastPhoneSql !== null): ?>
                        <div class="mt-2 small text-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Son Çalıştırılan SQL:</div>
                        <pre class="sql-preview-box p-2 mb-0 border border-success"><code><?= e($lastPhoneSql) ?></code></pre>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Şirketler ve Telefonları Listesi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h3 class="h6 mb-0 fw-bold"><i class="bi bi-list-ul me-1"></i>Kayıtlı Havayolu Şirketleri</h3>
            <span class="badge bg-primary"><?= number_format($totalRows, 0, ',', '.') ?> şirket</span>
        </div>
        <form method="get" action="index.php" class="d-flex gap-2" style="max-width: 360px; width: 100%;">
            <input type="hidden" name="tab" value="sirketler">
            <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Kod, ad, adres veya telefon ara...">
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
            <?php if ($q !== ''): ?>
                <a href="?tab=sirketler" class="btn btn-sm btn-outline-secondary" title="Aramayı Temizle"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Şirket Kodu</th>
                        <th>Şirket Adı</th>
                        <th>Adres</th>
                        <th>Telefon Numaraları (1:N)</th>
                        <th class="text-end">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($airlines)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Kriterlere uygun havayolu şirketi bulunamadı.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($airlines as $a): ?>
                            <?php $telList = $phonesByAirline[$a['sirket_kodu']] ?? []; ?>
                            <tr>
                                <td class="fw-bold font-monospace"><?= e($a['sirket_kodu']) ?></td>
                                <td><?= e($a['sirket_adi']) ?></td>
                                <td class="small text-muted"><?= e($a['adres']) ?></td>
                                <td>
                                    <?php if (empty($telList)): ?>
                                        <span class="text-muted small fst-italic">Telefon yok</span>
                                    <?php else: ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($telList as $tel): ?>
                                                <form method="post" action="index.php" class="d-inline"
                                                      onsubmit="return confirm('<?= e($tel) ?> numarasını silmek istediğinize emin misiniz?');">
                                                    <input type="hidden" name="action" value="delete_phone">
                                                    <input type="hidden" name="redirect_tab" value="sirketler">
                                                    <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                                    <input type="hidden" name="sirket_kodu" value="<?= e($a['sirket_kodu']) ?>">
                                                    <input type="hidden" name="telefon_no" value="<?= e($tel) ?>">
                                                    <span class="badge bg-light text-dark border d-inline-flex align-items-center gap-1 py-1 px-2">
                                                        <i class="bi bi-telephone text-primary"></i><?= e($tel) ?>
                                                        <button type="submit" class="btn-close btn-close-sm ms-1" style="font-size: 0.6rem;" title="Telefonu Sil"></button>
                                                    </span>
                                                </form>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <form method="post" action="index.php" class="d-inline"
                                          onsubmit="return confirm('<?= e($a['sirket_adi']) ?> şirketini silmek istediğinize emin misiniz? Bu işlem şirkete ait telefonları, uçuşları ve ilgili rezervasyonları da silecektir (ON DELETE CASCADE).');">
                                        <input type="hidden" name="action" value="delete_airline">
                                        <input type="hidden" name="redirect_tab" value="sirketler">
                                        <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                        <input type="hidden" name="sirket_kodu" value="<?= e($a['sirket_kodu']) ?>">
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
        <span class="text-muted small">Sayfa <?= $page ?> / <?= $totalPages ?> (Toplam <?= number_format($totalRows, 0, ',', '.') ?> kayıt)</span>
        <?= renderPagination($page, $totalPages, $queryParams, 'page') ?>
    </div>
    <?php endif; ?>
</div>

<script>
window.addEventListener('DOMContentLoaded', function () {
    bindLiveSqlPreview('formAddAirline', 'sqlPreviewAirline', function (f, esc) {
        var kod = esc((f.sirket_kodu.value || '').toUpperCase(), 'THY');
        var ad = esc(f.sirket_adi.value, 'Türk Hava Yolları');
        var adr = esc(f.adres.value, 'İstanbul');
        return "INSERT INTO `HAVAYOLU_SIRKETI` (`sirket_kodu`, `sirket_adi`, `adres`)\nVALUES (" + kod + ", " + ad + ", " + adr + ");";
    });
    bindLiveSqlPreview('formAddPhone', 'sqlPreviewPhone', function (f, esc) {
        var kod = esc(f.sirket_kodu.value, 'THY');
        var tel = esc(f.telefon_no.value, '+90 212 444 0 849');
        return "INSERT INTO `HAVAYOLU_TELEFON` (`sirket_kodu`, `telefon_no`)\nVALUES (" + kod + ", " + tel + ");";
    });
});
</script>
