<?php
declare(strict_types=1);
/**
 * Uçuş Yönetimi (Arama + Filtre + Pagination + Canlı SQL)
 */
$perPage = 15;
$q = trim((string)($_GET['q'] ?? ''));
$sirketFilter = trim((string)($_GET['sirket'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));

$airlines = $pdo->query('SELECT `sirket_kodu`, `sirket_adi` FROM `HAVAYOLU_SIRKETI` ORDER BY `sirket_adi` ASC')->fetchAll();

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(u.`ucus_no` LIKE ? OR u.`kalkis_yeri` LIKE ? OR u.`varis_yeri` LIKE ? OR h.`sirket_adi` LIKE ? OR u.`sirket_kodu` LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($sirketFilter !== '') {
    $conditions[] = 'u.`sirket_kodu` = ?';
    $params[] = $sirketFilter;
}
$where = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

$stmtCount = $pdo->prepare(
    "SELECT COUNT(*) FROM `UCUS` u INNER JOIN `HAVAYOLU_SIRKETI` h ON u.`sirket_kodu` = h.`sirket_kodu` {$where}"
);
$stmtCount->execute($params);
$totalRows = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$stmtFlights = $pdo->prepare(
    "SELECT u.*, h.`sirket_adi`
     FROM `UCUS` u
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.`sirket_kodu` = h.`sirket_kodu`
     {$where}
     ORDER BY u.`kalkis_saati` ASC
     LIMIT {$perPage} OFFSET {$offset}"
);
$stmtFlights->execute($params);
$flights = $stmtFlights->fetchAll();

$queryParams = array_filter([
    'tab'    => 'ucuslar',
    'q'      => $q !== '' ? $q : null,
    'sirket' => $sirketFilter !== '' ? $sirketFilter : null,
], static fn($v) => $v !== null);
$returnQuery = http_build_query(array_merge($queryParams, ['page' => $page]));
$lastSql = getLastSql('ucuslar');
?>

<div class="mb-4">
    <h2 class="h4 mb-1 fw-bold text-primary">
        <i class="bi bi-airplane-fill me-2"></i>Uçuş Yönetimi
    </h2>
    <p class="text-muted mb-0 small">
        Kayıtlı havayolu şirketlerine bağlı yeni uçuşlar ekleyin, tüm uçuşları şirket adıyla (JOIN) arayın, sayfalı listeleyin veya silin.
    </p>
</div>

<!-- Yeni Uçuş Ekleme Formu -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h3 class="h6 mb-0 fw-bold"><i class="bi bi-plus-circle me-1 text-success"></i>Yeni Uçuş Ekle</h3>
    </div>
    <div class="card-body">
        <?php if (empty($airlines)): ?>
            <div class="alert alert-warning mb-0">
                Uçuş ekleyebilmek için önce en az bir <a href="?tab=sirketler" class="alert-link">Havayolu Şirketi</a> eklemelisiniz.
            </div>
        <?php else: ?>
            <form id="formAddFlight" method="post" action="index.php">
                <input type="hidden" name="action" value="add_flight">
                <input type="hidden" name="redirect_tab" value="ucuslar">
                <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Uçuş No (PK) *</label>
                        <input type="text" name="ucus_no" class="form-control" maxlength="15" placeholder="Örn: TK2150" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Havayolu Şirketi (FK) *</label>
                        <select name="sirket_kodu" class="form-select" required>
                            <option value="">-- Seçiniz --</option>
                            <?php foreach ($airlines as $a): ?>
                                <option value="<?= e($a['sirket_kodu']) ?>">
                                    <?= e($a['sirket_kodu']) ?> - <?= e($a['sirket_adi']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Kalkış Yeri *</label>
                        <input type="text" name="kalkis_yeri" class="form-control" maxlength="50" placeholder="Örn: İstanbul (IST)" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Varış Yeri *</label>
                        <input type="text" name="varis_yeri" class="form-control" maxlength="50" placeholder="Örn: Ankara (ESB)" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kalkış Tarih &amp; Saati *</label>
                        <input type="datetime-local" name="kalkis_saati" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Varış Tarih &amp; Saati *</label>
                        <input type="datetime-local" name="varis_saati" class="form-control" required>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1"></i>Uçuşu Kaydet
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
                <pre class="sql-preview-box p-2 mb-0"><code id="sqlPreviewFlight"></code></pre>
                <?php if ($lastSql !== null): ?>
                    <div class="mt-2 small text-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Son Çalıştırılan SQL:</div>
                    <pre class="sql-preview-box p-2 mb-0 border border-success"><code><?= e($lastSql) ?></code></pre>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Uçuşlar Listesi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h3 class="h6 mb-0 fw-bold"><i class="bi bi-list-ul me-1"></i>Planlanan Uçuşlar (HAVAYOLU_SIRKETI JOIN)</h3>
            <span class="badge bg-success"><?= number_format($totalRows, 0, ',', '.') ?> uçuş</span>
        </div>
        <form method="get" action="index.php" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="hidden" name="tab" value="ucuslar">
            <select name="sirket" class="form-select form-select-sm" style="width: auto; max-width: 190px;" onchange="this.form.submit()">
                <option value="">Tüm Şirketler</option>
                <?php foreach ($airlines as $a): ?>
                    <option value="<?= e($a['sirket_kodu']) ?>" <?= $sirketFilter === $a['sirket_kodu'] ? 'selected' : '' ?>>
                        <?= e($a['sirket_kodu']) ?> - <?= e($a['sirket_adi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="input-group input-group-sm" style="width: 240px;">
                <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Uçuş no, rota veya şirket ara...">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            </div>
            <?php if ($q !== '' || $sirketFilter !== ''): ?>
                <a href="?tab=ucuslar" class="btn btn-sm btn-outline-secondary" title="Filtreleri Temizle"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Uçuş No</th>
                        <th>Havayolu Şirketi</th>
                        <th>Kalkış Yeri</th>
                        <th>Varış Yeri</th>
                        <th>Kalkış Saati</th>
                        <th>Varış Saati</th>
                        <th class="text-end">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($flights)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Kriterlere uygun uçuş bulunamadı.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($flights as $f): ?>
                            <tr>
                                <td class="fw-bold font-monospace"><?= e($f['ucus_no']) ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border me-1"><?= e($f['sirket_kodu']) ?></span>
                                    <?= e($f['sirket_adi']) ?>
                                </td>
                                <td><?= e($f['kalkis_yeri']) ?></td>
                                <td><?= e($f['varis_yeri']) ?></td>
                                <td class="small"><?= e(date('d.m.Y H:i', strtotime($f['kalkis_saati']))) ?></td>
                                <td class="small"><?= e(date('d.m.Y H:i', strtotime($f['varis_saati']))) ?></td>
                                <td class="text-end">
                                    <form method="post" action="index.php" class="d-inline"
                                          onsubmit="return confirm('<?= e($f['ucus_no']) ?> numaralı uçuşu ve buna bağlı tüm rezervasyonları silmek istediğinize emin misiniz?');">
                                        <input type="hidden" name="action" value="delete_flight">
                                        <input type="hidden" name="redirect_tab" value="ucuslar">
                                        <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                        <input type="hidden" name="ucus_no" value="<?= e($f['ucus_no']) ?>">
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
        <span class="text-muted small">Sayfa <?= $page ?> / <?= $totalPages ?> (Toplam <?= number_format($totalRows, 0, ',', '.') ?> uçuş)</span>
        <?= renderPagination($page, $totalPages, $queryParams, 'page') ?>
    </div>
    <?php endif; ?>
</div>

<script>
window.addEventListener('DOMContentLoaded', function () {
    bindLiveSqlPreview('formAddFlight', 'sqlPreviewFlight', function (f, esc) {
        var no = esc((f.ucus_no.value || '').toUpperCase(), 'TK2150');
        var ks = esc((f.kalkis_saati.value || '').replace('T', ' '), '2026-12-01 08:30:00');
        var vs = esc((f.varis_saati.value || '').replace('T', ' '), '2026-12-01 09:45:00');
        var ky = esc(f.kalkis_yeri.value, 'İstanbul (IST)');
        var vy = esc(f.varis_yeri.value, 'Ankara (ESB)');
        var sk = esc(f.sirket_kodu.value, 'THY');
        return "INSERT INTO `UCUS` (`ucus_no`, `kalkis_saati`, `varis_saati`, `kalkis_yeri`, `varis_yeri`, `sirket_kodu`)\nVALUES (" + no + ", " + ks + ", " + vs + ", " + ky + ", " + vy + ", " + sk + ");";
    });
});
</script>
