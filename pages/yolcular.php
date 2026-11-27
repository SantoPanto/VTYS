<?php
declare(strict_types=1);
/**
 * Yolcu Yönetimi (SELECT, INSERT, DELETE)
 */
$passengers = $pdo->query('SELECT * FROM `YOLCU` ORDER BY `ad` ASC')->fetchAll();
?>

<div class="mb-4">
    <h2 class="h4 mb-1 fw-bold text-primary">
        <i class="bi bi-people-fill me-2"></i>Yolcu Yönetimi
    </h2>
    <p class="text-muted mb-0 small">
        <code>YOLCU</code> tablosu üzerinde yolcu ekleme, listeleme ve silme işlemleri.
    </p>
</div>

<!-- Yeni Yolcu Ekleme Formu -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h3 class="h6 mb-0 fw-bold"><i class="bi bi-person-plus-fill me-1 text-success"></i>Yeni Yolcu Kaydet</h3>
    </div>
    <div class="card-body">
        <form method="post" action="index.php">
            <input type="hidden" name="action" value="add_passenger">
            <input type="hidden" name="redirect_tab" value="yolcular">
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
    </div>
</div>

<!-- Yolcular Listesi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h3 class="h6 mb-0 fw-bold"><i class="bi bi-list-ul me-1"></i>Kayıtlı Yolcular</h3>
        <span class="badge bg-warning text-dark"><?= count($passengers) ?> yolcu</span>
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
                            <td colspan="6" class="text-center text-muted py-4">Henüz kayıtlı yolcu bulunmamaktadır.</td>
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
</div>
