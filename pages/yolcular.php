<?php
declare(strict_types=1);
/**
 * Yolcu Yönetimi (Arama + Filtre + Pagination + Canlı SQL)
 */
$perPage = 20;
$q = trim((string)($_GET['q'] ?? ''));
$cinsiyetFilter = trim((string)($_GET['cinsiyet'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(`kimlik_no` LIKE ? OR `ad` LIKE ? OR `adres` LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($cinsiyetFilter !== '') {
    $conditions[] = '`cinsiyet` = ?';
    $params[] = $cinsiyetFilter;
}
$where = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM `YOLCU` {$where}");
$stmtCount->execute($params);
$totalRows = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$stmtPassengers = $pdo->prepare(
    "SELECT * FROM `YOLCU` {$where} ORDER BY `ad` ASC, `kimlik_no` ASC LIMIT {$perPage} OFFSET {$offset}"
);
$stmtPassengers->execute($params);
$passengers = $stmtPassengers->fetchAll();

$queryParams = array_filter([
    'tab'      => 'yolcular',
    'q'        => $q !== '' ? $q : null,
    'cinsiyet' => $cinsiyetFilter !== '' ? $cinsiyetFilter : null,
], static fn($v) => $v !== null);
$returnQuery = http_build_query(array_merge($queryParams, ['page' => $page]));
$lastSql = getLastSql('yolcular');
?>

<div class="mb-4">
    <h2 class="h4 mb-1 fw-bold text-primary">
        <i class="bi bi-people-fill me-2"></i>Yolcu Yönetimi
    </h2>
    <p class="text-muted mb-0 small">
        <code>YOLCU</code> tablosu üzerinde yolcu ekleme, arama, sayfalı listeleme ve silme işlemleri.
    </p>
</div>

<!-- Yeni Yolcu Ekleme Formu -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h3 class="h6 mb-0 fw-bold"><i class="bi bi-person-plus-fill me-1 text-success"></i>Yeni Yolcu Kaydet</h3>
    </div>
    <div class="card-body">
        <form id="formAddPassenger" method="post" action="index.php">
            <input type="hidden" name="action" value="add_passenger">
            <input type="hidden" name="redirect_tab" value="yolcular">
            <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Kimlik No (PK) *</label>
                    <input type="text" name="kimlik_no" class="form-control" maxlength="11" placeholder="11 haneli Kimlik No" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Ad Soyad *</label>
                    <input type="text" name="ad" class="form-control" maxlength="100" placeholder="Örn: Ahmet Yılmaz" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Yaş *</label>
                    <input type="number" name="yas" class="form-control" min="0" max="120" placeholder="29" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Cinsiyet *</label>
                    <select name="cinsiyet" class="form-select" required>
                        <option value="">-- Seçiniz --</option>
                        <option value="Erkek">Erkek</option>
                        <option value="Kadın">Kadın</option>
                        <option value="Diğer">Diğer</option>
                    </select>
                </div>
                <div class="col-md-9">
                    <label class="form-label small fw-semibold">Adres *</label>
                    <input type="text" name="adres" class="form-control" maxlength="255" placeholder="Açık adres..." required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i>Yolcuyu Kaydet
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
            <pre class="sql-preview-box p-2 mb-0"><code id="sqlPreviewPassenger"></code></pre>
            <?php if ($lastSql !== null): ?>
                <div class="mt-2 small text-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Son Çalıştırılan SQL:</div>
                <pre class="sql-preview-box p-2 mb-0 border border-success"><code><?= e($lastSql) ?></code></pre>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Yolcular Listesi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h3 class="h6 mb-0 fw-bold"><i class="bi bi-list-ul me-1"></i>Kayıtlı Yolcular</h3>
            <span class="badge bg-warning text-dark"><?= number_format($totalRows, 0, ',', '.') ?> yolcu</span>
        </div>
        <form method="get" action="index.php" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="hidden" name="tab" value="yolcular">
            <select name="cinsiyet" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="">Tüm Cinsiyetler</option>
                <option value="Erkek" <?= $cinsiyetFilter === 'Erkek' ? 'selected' : '' ?>>Erkek</option>
                <option value="Kadın" <?= $cinsiyetFilter === 'Kadın' ? 'selected' : '' ?>>Kadın</option>
                <option value="Diğer" <?= $cinsiyetFilter === 'Diğer' ? 'selected' : '' ?>>Diğer</option>
            </select>
            <div class="input-group input-group-sm" style="width: 240px;">
                <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Kimlik no, ad veya adres ara...">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            </div>
            <?php if ($q !== '' || $cinsiyetFilter !== ''): ?>
                <a href="?tab=yolcular" class="btn btn-sm btn-outline-secondary" title="Filtreleri Temizle"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kimlik No</th>
                        <th>Ad Soyad</th>
                        <th>Yaş</th>
                        <th>Cinsiyet</th>
                        <th>Adres</th>
                        <th class="text-end">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($passengers)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Kriterlere uygun yolcu bulunamadı.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($passengers as $p): ?>
                            <tr>
                                <td class="fw-bold font-monospace"><?= e($p['kimlik_no']) ?></td>
                                <td><?= e($p['ad']) ?></td>
                                <td><?= e($p['yas']) ?></td>
                                <td><?= e($p['cinsiyet']) ?></td>
                                <td class="small text-muted"><?= e($p['adres']) ?></td>
                                <td class="text-end">
                                    <form method="post" action="index.php" class="d-inline"
                                          onsubmit="return confirm('<?= e($p['ad']) ?> adlı yolcuyu ve tüm rezervasyonlarını silmek istediğinize emin misiniz?');">
                                        <input type="hidden" name="action" value="delete_passenger">
                                        <input type="hidden" name="redirect_tab" value="yolcular">
                                        <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                        <input type="hidden" name="kimlik_no" value="<?= e($p['kimlik_no']) ?>">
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
        <span class="text-muted small">Sayfa <?= $page ?> / <?= $totalPages ?> (Toplam <?= number_format($totalRows, 0, ',', '.') ?> yolcu)</span>
        <?= renderPagination($page, $totalPages, $queryParams, 'page') ?>
    </div>
    <?php endif; ?>
</div>

<script>
window.addEventListener('DOMContentLoaded', function () {
    bindLiveSqlPreview('formAddPassenger', 'sqlPreviewPassenger', function (f, esc) {
        var tc = esc(f.kimlik_no.value, '12345678901');
        var ad = esc(f.ad.value, 'Ahmet Yılmaz');
        var yas = (f.yas.value || '').trim() || '29';
        var cins = esc(f.cinsiyet.value, 'Erkek');
        var adr = esc(f.adres.value, 'Ankara');
        return "INSERT INTO `YOLCU` (`kimlik_no`, `ad`, `yas`, `cinsiyet`, `adres`)\nVALUES (" + tc + ", " + ad + ", " + yas + ", " + cins + ", " + adr + ");";
    });
});
</script>
