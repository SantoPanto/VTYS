<?php
declare(strict_types=1);
/**
 * Uçuş Yönetimi (SELECT JOIN, INSERT, DELETE)
 */
$airlines = $pdo->query('SELECT `sirket_kodu`, `sirket_adi` FROM `HAVAYOLU_SIRKETI` ORDER BY `sirket_adi` ASC')->fetchAll();

$flights = $pdo->query(
    'SELECT u.*, h.sirket_adi
     FROM `UCUS` u
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.sirket_kodu = h.sirket_kodu
     ORDER BY u.kalkis_saati ASC'
)->fetchAll();
?>

<div class="mb-4">
    <h2 class="h4 mb-1 fw-bold text-primary">
        <i class="bi bi-airplane-fill me-2"></i>Uçuş Yönetimi
    </h2>
    <p class="text-muted mb-0 small">
        Kayıtlı havayolu şirketlerine bağlı yeni uçuşlar ekleyin, tüm uçuşları şirket adıyla (JOIN) listeleyin veya silin.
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
            <form method="post" action="index.php">
                <input type="hidden" name="action" value="add_flight">
                <input type="hidden" name="redirect_tab" value="ucuslar">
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
        <?php endif; ?>
    </div>
</div>

<!-- Uçuşlar Listesi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h3 class="h6 mb-0 fw-bold"><i class="bi bi-list-ul me-1"></i>Planlanan Uçuşlar (HAVAYOLU_SIRKETI JOIN)</h3>
        <span class="badge bg-success"><?= count($flights) ?> uçuş</span>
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
                            <td colspan="7" class="text-center text-muted py-4">Henüz kayıtlı uçuş bulunmamaktadır.</td>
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
</div>
