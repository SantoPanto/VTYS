<?php
declare(strict_types=1);
/**
 * Normal Kullanıcı Profil Yönetimi
 * - Kullanıcı yalnızca 1 adet yolcu profili oluşturabilir.
 * - Oluşturduktan sonra profilini düzenleyebilir (kimlik_no PK çakışma kontrolü ile) veya silebilir.
 */
$profile = getCurrentUserProfile($pdo);
$lastSql = getLastSql('profil');

$myTicketCount = 0;
if ($profile !== null) {
    $stmtCnt = $pdo->prepare('SELECT COUNT(*) FROM `REZERVASYON` WHERE `kimlik_no` = ?');
    $stmtCnt->execute([$profile['kimlik_no']]);
    $myTicketCount = (int)$stmtCnt->fetchColumn();
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h4 mb-1 fw-bold text-primary">
            <i class="bi bi-person-badge-fill me-2"></i>Yolcu Profilim
        </h2>
        <p class="text-muted mb-0 small">
            Bilet rezervasyonu yapabilmek için kendi yolcu profilinizi oluşturun. En fazla <strong>1 profil</strong> oluşturabilir, mevcut profilinizi dilediğiniz zaman düzenleyebilir veya silebilirsiniz.
        </p>
    </div>
    <?php if ($profile !== null): ?>
        <a href="?tab=bilet" class="btn btn-success">
            <i class="bi bi-ticket-detailed-fill me-1"></i>Bilet Al &amp; Rezervasyonlarım (<?= $myTicketCount ?>)
        </a>
    <?php endif; ?>
</div>

<?php if ($profile === null): ?>
    <!-- PROFİL OLUŞTURMA EKRANI -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h3 class="h6 mb-0 fw-bold">
                <i class="bi bi-person-plus-fill me-1 text-success"></i>Yeni Yolcu Profili Oluştur
            </h3>
        </div>
        <div class="card-body">
            <div class="alert alert-info small mb-3">
                <i class="bi bi-info-circle-fill me-1"></i>
                Henüz bir yolcu profiliniz yok. Bilgilerinizi girerek profilinizi oluşturun. <code>kimlik_no</code> alanı Primary Key olduğu için sistemde kayıtlı başka bir kimlik numarasıyla çakışmasına izin verilmez.
            </div>

            <form id="formUserProfileCreate" method="post" action="index.php">
                <input type="hidden" name="action" value="user_create_profile">
                <input type="hidden" name="redirect_tab" value="profil">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kimlik No (PK) *</label>
                        <input type="text" name="kimlik_no" class="form-control" maxlength="11" placeholder="Örn: 55512345678" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Ad Soyad *</label>
                        <input type="text" name="ad" class="form-control" maxlength="100" placeholder="Adınız Soyadınız" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Yaş *</label>
                        <input type="number" name="yas" class="form-control" min="0" max="120" placeholder="25" required>
                    </div>
                    <div class="col-md-2">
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
                        <input type="text" name="adres" class="form-control" maxlength="255" placeholder="Açık adresiniz..." required>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check2-circle me-1"></i>Profilimi Oluştur
                        </button>
                    </div>
                </div>
            </form>

            <!-- SQL Önizleme -->
            <div class="mt-3 pt-3 border-top">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-secondary"><i class="bi bi-terminal me-1"></i>SQL İşlem Kodu (INSERT)</span>
                    <span class="badge bg-secondary-subtle text-secondary border">Prepared Statement</span>
                </div>
                <pre class="sql-preview-box p-2 mb-0"><code id="sqlPreviewProfileCreate"></code></pre>
                <?php if ($lastSql !== null): ?>
                    <div class="mt-2 small text-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Son Çalıştırılan SQL:</div>
                    <pre class="sql-preview-box p-2 mb-0 border border-success"><code><?= e($lastSql) ?></code></pre>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    window.addEventListener('DOMContentLoaded', function () {
        bindLiveSqlPreview('formUserProfileCreate', 'sqlPreviewProfileCreate', function (f, esc) {
            var tc = esc(f.kimlik_no.value, '55512345678');
            var ad = esc(f.ad.value, 'Ad Soyad');
            var yas = (f.yas.value || '').trim() || '25';
            var cins = esc(f.cinsiyet.value, 'Erkek');
            var adr = esc(f.adres.value, 'İstanbul');
            return "INSERT INTO `YOLCU` (`kimlik_no`, `ad`, `yas`, `cinsiyet`, `adres`)\nVALUES (" + tc + ", " + ad + ", " + yas + ", " + cins + ", " + adr + ");";
        });
    });
    </script>

<?php else: ?>
    <!-- MEVCUT PROFİL ÖZETİ + DÜZENLEME + SİLME -->
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px;">
                        <i class="bi bi-person-fill fs-1"></i>
                    </div>
                    <h3 class="h5 fw-bold mb-1"><?= e($profile['ad']) ?></h3>
                    <div class="badge bg-light text-dark border font-monospace mb-3"><?= e($profile['kimlik_no']) ?></div>
                    <ul class="list-group list-group-flush text-start small mb-4">
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Yaş</span>
                            <span class="fw-semibold"><?= e($profile['yas']) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Cinsiyet</span>
                            <span class="fw-semibold"><?= e($profile['cinsiyet']) ?></span>
                        </li>
                        <li class="list-group-item px-0">
                            <div class="text-muted mb-1">Adres</div>
                            <div class="fw-semibold"><?= e($profile['adres']) ?></div>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Aktif Biletlerim</span>
                            <span class="badge bg-success"><?= $myTicketCount ?></span>
                        </li>
                    </ul>

                    <form method="post" action="index.php"
                          onsubmit="return confirm('Profilinizi silmek istediğinize emin misiniz? Profilinize bağlı tüm bilet rezervasyonlarınız da kalıcı olarak silinecektir (ON DELETE CASCADE).');">
                        <input type="hidden" name="action" value="user_delete_profile">
                        <input type="hidden" name="redirect_tab" value="profil">
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-trash3 me-1"></i>Profilimi Sil
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h3 class="h6 mb-0 fw-bold">
                        <i class="bi bi-pencil-square me-1 text-primary"></i>Profil Bilgilerini Düzenle
                    </h3>
                </div>
                <div class="card-body">
                    <form id="formUserProfileEdit" method="post" action="index.php">
                        <input type="hidden" name="action" value="user_update_profile">
                        <input type="hidden" name="redirect_tab" value="profil">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kimlik No (PK) *</label>
                                <input type="text" name="kimlik_no" class="form-control" maxlength="11" value="<?= e($profile['kimlik_no']) ?>" required>
                                <div class="form-text small">Değiştirirseniz PK çakışma kontrolü yapılır.</div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Ad Soyad *</label>
                                <input type="text" name="ad" class="form-control" maxlength="100" value="<?= e($profile['ad']) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Yaş *</label>
                                <input type="number" name="yas" class="form-control" min="0" max="120" value="<?= e($profile['yas']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Cinsiyet *</label>
                                <select name="cinsiyet" class="form-select" required>
                                    <option value="Erkek" <?= $profile['cinsiyet'] === 'Erkek' ? 'selected' : '' ?>>Erkek</option>
                                    <option value="Kadın" <?= $profile['cinsiyet'] === 'Kadın' ? 'selected' : '' ?>>Kadın</option>
                                    <option value="Diğer" <?= $profile['cinsiyet'] === 'Diğer' ? 'selected' : '' ?>>Diğer</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Adres *</label>
                                <input type="text" name="adres" class="form-control" maxlength="255" value="<?= e($profile['adres']) ?>" required>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i>Değişiklikleri Kaydet
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- SQL Önizleme -->
                    <div class="mt-3 pt-3 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold text-secondary"><i class="bi bi-terminal me-1"></i>SQL İşlem Kodu (UPDATE)</span>
                            <span class="badge bg-secondary-subtle text-secondary border">Prepared Statement</span>
                        </div>
                        <pre class="sql-preview-box p-2 mb-0"><code id="sqlPreviewProfileEdit"></code></pre>
                        <?php if ($lastSql !== null): ?>
                            <div class="mt-2 small text-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Son Çalıştırılan SQL:</div>
                            <pre class="sql-preview-box p-2 mb-0 border border-success"><code><?= e($lastSql) ?></code></pre>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    window.addEventListener('DOMContentLoaded', function () {
        var oldTc = <?= json_encode($profile['kimlik_no']) ?>;
        bindLiveSqlPreview('formUserProfileEdit', 'sqlPreviewProfileEdit', function (f, esc) {
            var tc = esc(f.kimlik_no.value, oldTc);
            var ad = esc(f.ad.value, '');
            var yas = (f.yas.value || '').trim() || '0';
            var cins = esc(f.cinsiyet.value, 'Erkek');
            var adr = esc(f.adres.value, '');
            return "UPDATE `YOLCU`\nSET `kimlik_no` = " + tc + ", `ad` = " + ad + ", `yas` = " + yas + ", `cinsiyet` = " + cins + ", `adres` = " + adr + "\nWHERE `kimlik_no` = '" + oldTc.replace(/'/g, "''") + "';";
        });
    });
    </script>
<?php endif; ?>
