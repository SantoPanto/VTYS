<?php
declare(strict_types=1);
/**
 * Rezervasyon Yönetimi (4-Tablo JOIN, INSERT, DELETE)
 */
$passengers = $pdo->query('SELECT `kimlik_no`, `ad` FROM `YOLCU` ORDER BY `ad` ASC')->fetchAll();
$flights = $pdo->query(
    'SELECT u.`ucus_no`, u.`kalkis_yeri`, u.`varis_yeri`, h.`sirket_adi`
     FROM `UCUS` u
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.`sirket_kodu` = h.`sirket_kodu`
     ORDER BY u.`ucus_no` ASC'
)->fetchAll();

$reservations = $pdo->query(
    'SELECT r.`rezervasyon_kodu`, r.`tarih`, r.`koltuk_no`,
            y.`kimlik_no`, y.`ad` AS yolcu_adi,
            u.`ucus_no`, u.`kalkis_yeri`, u.`varis_yeri`,
            h.`sirket_kodu`, h.`sirket_adi`
     FROM `REZERVASYON` r
     INNER JOIN `YOLCU` y ON r.`kimlik_no` = y.`kimlik_no`
     INNER JOIN `UCUS` u ON r.`ucus_no` = u.`ucus_no`
     INNER JOIN `HAVAYOLU_SIRKETI` h ON u.`sirket_kodu` = h.`sirket_kodu`
     ORDER BY r.`tarih` DESC, r.`rezervasyon_kodu` ASC'
)->fetchAll();
?>

<div class="mb-4">
    <h2 class="h4 mb-1 fw-bold text-primary">
        <i class="bi bi-ticket-perforated-fill me-2"></i>Rezervasyon Yönetimi
    </h2>
    <p class="text-muted mb-0 small">
        Kayıtlı yolcu ve uçuşları seçerek yeni rezervasyon oluşturun ve 4 tabloyu birleştiren (JOIN) listeden yönetin.
    </p>
</div>

<!-- Yeni Rezervasyon Oluşturma Formu -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h3 class="h6 mb-0 fw-bold"><i class="bi bi-plus-circle me-1 text-success"></i>Yeni Rezervasyon Oluştur</h3>
    </div>
    <div class="card-body">
        <?php if (empty($passengers) || empty($flights)): ?>
            <div class="alert alert-warning mb-0">
                Rezervasyon oluşturabilmek için en az bir <a href="?tab=yolcular" class="alert-link">Yolcu</a> ve bir <a href="?tab=ucuslar" class="alert-link">Uçuş</a> kaydı bulunmalıdır.
            </div>
        <?php else: ?>
            <form method="post" action="index.php">
                <input type="hidden" name="action" value="add_reservation">
                <input type="hidden" name="redirect_tab" value="rezervasyonlar">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Rezervasyon Kodu (PK) *</label>
                        <input type="text" name="rezervasyon_kodu" class="form-control" maxlength="15" placeholder="Örn: PNR1005" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Yolcu (FK) *</label>
                        <select name="kimlik_no" class="form-select" required>
                            <option value="">-- Yolcu Seçiniz --</option>
                            <?php foreach ($passengers as $p): ?>
                                <option value="<?= e($p['kimlik_no']) ?>">
                                    <?= e($p['ad']) ?> (<?= e($p['kimlik_no']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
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
        <?php endif; ?>
    </div>
</div>

<!-- Rezervasyonlar Listesi (4-Tablo JOIN) -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h3 class="h6 mb-0 fw-bold"><i class="bi bi-list-ul me-1"></i>Tüm Rezervasyonlar (REZERVASYON + YOLCU + UCUS + HAVAYOLU_SIRKETI)</h3>
        <span class="badge bg-danger"><?= count($reservations) ?> rezervasyon</span>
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
                            <td colspan="8" class="text-center text-muted py-4">Henüz kayıtlı rezervasyon bulunmamaktadır.</td>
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
</div>
