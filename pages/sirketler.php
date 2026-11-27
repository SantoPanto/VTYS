<?php
declare(strict_types=1);
/**
 * Havayolu Şirketleri & Telefon Numaraları Yönetimi
 */
$airlines = $pdo->query('SELECT * FROM `HAVAYOLU_SIRKETI` ORDER BY `sirket_kodu` ASC')->fetchAll();

// Telefonları şirket koduna göre grupla
$phonesByAirline = [];
$phonesStmt = $pdo->query('SELECT `sirket_kodu`, `telefon_no` FROM `HAVAYOLU_TELEFON` ORDER BY `sirket_kodu`, `telefon_no`');
foreach ($phonesStmt->fetchAll() as $p) {
    $phonesByAirline[$p['sirket_kodu']][] = $p['telefon_no'];
}
?>

<div class="mb-4">
    <h2 class="h4 mb-1 fw-bold text-primary">
        <i class="bi bi-building me-2"></i>Havayolu Şirketleri ve Telefon Numaraları
    </h2>
    <p class="text-muted mb-0 small">
        <code>HAVAYOLU_SIRKETI</code> ve çok değerli nitelik tablosu <code>HAVAYOLU_TELEFON</code> üzerinde ekleme, listeleme ve silme işlemleri.
    </p>
</div>

<div class="row g-4 mb-4">
    <!-- Yeni Havayolu Şirketi Ekleme -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h3 class="h6 mb-0 fw-bold"><i class="bi bi-plus-circle me-1 text-success"></i>Yeni Havayolu Şirketi Ekle</h3>
            </div>
            <div class="card-body">
                <form method="post" action="index.php">
                    <input type="hidden" name="action" value="add_airline">
                    <input type="hidden" name="redirect_tab" value="sirketler">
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
            </div>
        </div>
    </div>

    <!-- Şirkete Telefon Numarası Ekleme -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h3 class="h6 mb-0 fw-bold"><i class="bi bi-telephone-plus me-1 text-info"></i>Şirkete Telefon Numarası Ekle</h3>
            </div>
            <div class="card-body">
                <form method="post" action="index.php">
                    <input type="hidden" name="action" value="add_phone">
                    <input type="hidden" name="redirect_tab" value="sirketler">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Havayolu Şirketi (FK) *</label>
                            <select name="sirket_kodu" class="form-select" required <?= empty($airlines) ? 'disabled' : '' ?>>
                                <option value="">-- Şirket Seçiniz --</option>
                                <?php foreach ($airlines as $a): ?>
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
                            <button type="submit" class="btn btn-info text-white" <?= empty($airlines) ? 'disabled' : '' ?>>
                                <i class="bi bi-plus-lg me-1"></i>Telefon Ekle
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Şirketler ve Telefonları Listesi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h3 class="h6 mb-0 fw-bold"><i class="bi bi-list-ul me-1"></i>Kayıtlı Havayolu Şirketleri</h3>
        <span class="badge bg-primary"><?= count($airlines) ?> şirket</span>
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
                            <td colspan="5" class="text-center text-muted py-4">Henüz kayıtlı havayolu şirketi bulunmamaktadır.</td>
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
</div>
