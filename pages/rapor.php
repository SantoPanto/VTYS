<?php
declare(strict_types=1);
/**
 * Akademik Proje Raporu (Ödev Yönergesi Maddeleri 1-5)
 * Alt sekmeler veya akıcı bölümler halinde tüm akademik dokümantasyonu sunar.
 */
$subTab = $_GET['bolum'] ?? 'tumu';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h4 mb-1 fw-bold text-primary">
            <i class="bi bi-journal-bookmark-fill me-2"></i>Akademik Proje Raporu (VTYS)
        </h2>
        <p class="text-muted mb-0 small">
            Senaryo Analizi, Varlık-Nitelik Tablosu, ER Diyagramı, Elmasri &amp; Navathe 7 Mapping Kuralı ve 3NF Normalizasyon
        </p>
    </div>
    <div class="btn-group btn-group-sm" role="group" aria-label="Rapor Bölümleri">
        <a href="?tab=rapor&bolum=tumu" class="btn <?= $subTab === 'tumu' ? 'btn-primary' : 'btn-outline-primary' ?>">Tümü</a>
        <a href="?tab=rapor&bolum=senaryo" class="btn <?= $subTab === 'senaryo' ? 'btn-primary' : 'btn-outline-primary' ?>">1. Senaryo</a>
        <a href="?tab=rapor&bolum=varliklar" class="btn <?= $subTab === 'varliklar' ? 'btn-primary' : 'btn-outline-primary' ?>">2. Varlıklar</a>
        <a href="?tab=rapor&bolum=er" class="btn <?= $subTab === 'er' ? 'btn-primary' : 'btn-outline-primary' ?>">3. ER Diyagramı</a>
        <a href="?tab=rapor&bolum=mapping" class="btn <?= $subTab === 'mapping' ? 'btn-primary' : 'btn-outline-primary' ?>">4. Mapping</a>
        <a href="?tab=rapor&bolum=normalizasyon" class="btn <?= $subTab === 'normalizasyon' ? 'btn-primary' : 'btn-outline-primary' ?>">5. Normalizasyon</a>
    </div>
</div>

<?php if ($subTab === 'tumu' || $subTab === 'senaryo'): ?>
<!-- 1. GİRİŞ & SENARYO -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h3 class="h5 mb-0 fw-semibold">
            <span class="badge bg-primary me-2">1</span>Giriş ve Senaryo
        </h3>
    </div>
    <div class="card-body">
        <p class="mb-3">
            Bu projenin amacı, Veri Tabanı Yönetim Sistemleri (VTYS) dersi kapsamında verilen havayolu taşımacılığı senaryosunu
            kavramsal modelden (ER Diyagramı) mantıksal modele (İlişkisel Şema / Mapping) dönüştürmek,
            <strong>Üçüncü Normal Form (3NF)</strong> kurallarına uygun olarak MySQL veritabanında gerçekleştirmek ve
            PHP 8+ (PDO &amp; Prepared Statements) tabanlı tam fonksiyonel bir yönetim arayüzü sunmaktır.
        </p>
        <blockquote class="blockquote bg-light p-3 rounded border-start border-4 border-primary mb-3 fs-6">
            <p class="mb-0 fst-italic">
                "Yolcular kimlik numarası, ad, yaş, cinsiyet ve adres bilgilerine göre kaydedilir. Yolcular, havayolu şirketleri tarafından
                gerçekleştirilen uçuşlar için rezervasyon yapar. Her rezervasyonun benzersiz bir rezervasyon kodu, tarihi ve koltuk numarası vardır.
                Havayolu şirketlerinin benzersiz bir kodu, adı, adresi ve birden fazla telefon numarası bulunur. Her havayolu şirketi uçuşlar
                gerçekleştirir. Her uçuşun benzersiz bir uçuş numarası, kalkış saati, varış saati, kalkış yeri ve varış yeri vardır."
            </p>
        </blockquote>
        <div class="row g-3 small">
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="fw-bold text-dark mb-1"><i class="bi bi-diagram-2 me-1 text-primary"></i>İş Kuralları (Kardinalite)</div>
                    <ul class="mb-0 ps-3">
                        <li>Bir havayolu şirketi birden fazla uçuş gerçekleştirir (<strong>1:N</strong>).</li>
                        <li>Bir havayolu şirketinin birden fazla telefon numarası olabilir (<strong>Çok Değerli Nitelik</strong>).</li>
                        <li>Bir yolcu birden fazla rezervasyon yapabilir (<strong>1:N</strong>).</li>
                        <li>Bir uçuş için birden fazla rezervasyon yapılabilir (<strong>1:N</strong>).</li>
                    </ul>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="fw-bold text-dark mb-1"><i class="bi bi-shield-check me-1 text-success"></i>Veri Bütünlüğü</div>
                    <ul class="mb-0 ps-3">
                        <li>Tüm tablolarda <code>INNODB</code> motoru ve <code>ON DELETE CASCADE</code> kısıtları aktiftir.</li>
                        <li>Karakter seti Türkçe uyumlu <code>utf8mb4_turkish_ci</code> olarak yapılandırılmıştır.</li>
                        <li>SQL Enjeksiyonuna karşı tüm sorgularda <strong>Prepared Statements</strong> kullanılır.</li>
                    </ul>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="fw-bold text-dark mb-1"><i class="bi bi-layers me-1 text-info"></i>Sistem Katmanları</div>
                    <ul class="mb-0 ps-3">
                        <li><strong>Kavramsal:</strong> ER Diyagramı (Mermaid.js)</li>
                        <li><strong>Mantıksal:</strong> 7 Mapping Kuralı &amp; 3NF</li>
                        <li><strong>Fiziksel:</strong> MySQL/MariaDB + PHP 8+</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($subTab === 'tumu' || $subTab === 'varliklar'): ?>
<!-- 2. VARLIKLAR VE NİTELİKLER TABLOSU -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h3 class="h5 mb-0 fw-semibold">
            <span class="badge bg-primary me-2">2</span>Varlıklar ve Nitelikler Tablosu
        </h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Varlık / İlişki Adı</th>
                        <th>Nitelik (Sütun)</th>
                        <th>Veri Tipi</th>
                        <th>Anahtar Durumu</th>
                        <th>Nitelik Türü &amp; Açıklama</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- HAVAYOLU_SIRKETI -->
                    <tr>
                        <td rowspan="3" class="fw-bold bg-white">HAVAYOLU_SIRKETI</td>
                        <td><code>sirket_kodu</code></td>
                        <td><code>VARCHAR(10)</code></td>
                        <td><span class="badge bg-warning text-dark">PK</span></td>
                        <td>Anahtar Nitelik (Benzersiz şirket kodu, örn: THY)</td>
                    </tr>
                    <tr>
                        <td><code>sirket_adi</code></td>
                        <td><code>VARCHAR(100)</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tek Değerli Nitelik</td>
                    </tr>
                    <tr>
                        <td><code>adres</code></td>
                        <td><code>VARCHAR(255)</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tek Değerli Nitelik</td>
                    </tr>

                    <!-- HAVAYOLU_TELEFON -->
                    <tr>
                        <td rowspan="2" class="fw-bold bg-white">HAVAYOLU_TELEFON<br><span class="badge bg-info text-dark fw-normal mt-1">Çok Değerli Nitelik</span></td>
                        <td><code>sirket_kodu</code></td>
                        <td><code>VARCHAR(10)</code></td>
                        <td><span class="badge bg-warning text-dark">PK</span> <span class="badge bg-danger">FK</span></td>
                        <td>Composite PK parçası, <code>HAVAYOLU_SIRKETI</code> referansı</td>
                    </tr>
                    <tr>
                        <td><code>telefon_no</code></td>
                        <td><code>VARCHAR(20)</code></td>
                        <td><span class="badge bg-warning text-dark">PK</span></td>
                        <td>Çok Değerli Nitelik (Composite PK parçası)</td>
                    </tr>

                    <!-- YOLCU -->
                    <tr>
                        <td rowspan="5" class="fw-bold bg-white">YOLCU</td>
                        <td><code>kimlik_no</code></td>
                        <td><code>VARCHAR(11)</code></td>
                        <td><span class="badge bg-warning text-dark">PK</span></td>
                        <td>Anahtar Nitelik (Benzersiz T.C. / Pasaport No)</td>
                    </tr>
                    <tr>
                        <td><code>ad</code></td>
                        <td><code>VARCHAR(100)</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tek Değerli Nitelik</td>
                    </tr>
                    <tr>
                        <td><code>yas</code></td>
                        <td><code>INT</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Sayısal Nitelik</td>
                    </tr>
                    <tr>
                        <td><code>cinsiyet</code></td>
                        <td><code>VARCHAR(10)</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tek Değerli Nitelik</td>
                    </tr>
                    <tr>
                        <td><code>adres</code></td>
                        <td><code>VARCHAR(255)</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tek Değerli Nitelik</td>
                    </tr>

                    <!-- UCUS -->
                    <tr>
                        <td rowspan="6" class="fw-bold bg-white">UCUS</td>
                        <td><code>ucus_no</code></td>
                        <td><code>VARCHAR(15)</code></td>
                        <td><span class="badge bg-warning text-dark">PK</span></td>
                        <td>Anahtar Nitelik (Benzersiz uçuş numarası, örn: TK2150)</td>
                    </tr>
                    <tr>
                        <td><code>kalkis_saati</code></td>
                        <td><code>DATETIME</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tarih-Saat Niteliği</td>
                    </tr>
                    <tr>
                        <td><code>varis_saati</code></td>
                        <td><code>DATETIME</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tarih-Saat Niteliği</td>
                    </tr>
                    <tr>
                        <td><code>kalkis_yeri</code></td>
                        <td><code>VARCHAR(50)</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tek Değerli Nitelik</td>
                    </tr>
                    <tr>
                        <td><code>varis_yeri</code></td>
                        <td><code>VARCHAR(50)</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tek Değerli Nitelik</td>
                    </tr>
                    <tr>
                        <td><code>sirket_kodu</code></td>
                        <td><code>VARCHAR(10)</code></td>
                        <td><span class="badge bg-danger">FK</span></td>
                        <td><code>HAVAYOLU_SIRKETI(sirket_kodu)</code> referansı (1:N)</td>
                    </tr>

                    <!-- REZERVASYON -->
                    <tr>
                        <td rowspan="5" class="fw-bold bg-white">REZERVASYON</td>
                        <td><code>rezervasyon_kodu</code></td>
                        <td><code>VARCHAR(15)</code></td>
                        <td><span class="badge bg-warning text-dark">PK</span></td>
                        <td>Anahtar Nitelik (Benzersiz PNR kodu)</td>
                    </tr>
                    <tr>
                        <td><code>tarih</code></td>
                        <td><code>DATE</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tarih Niteliği</td>
                    </tr>
                    <tr>
                        <td><code>koltuk_no</code></td>
                        <td><code>VARCHAR(5)</code></td>
                        <td><span class="badge bg-secondary">Normal</span></td>
                        <td>Basit, Tek Değerli Nitelik</td>
                    </tr>
                    <tr>
                        <td><code>kimlik_no</code></td>
                        <td><code>VARCHAR(11)</code></td>
                        <td><span class="badge bg-danger">FK</span></td>
                        <td><code>YOLCU(kimlik_no)</code> referansı (1:N)</td>
                    </tr>
                    <tr>
                        <td><code>ucus_no</code></td>
                        <td><code>VARCHAR(15)</code></td>
                        <td><span class="badge bg-danger">FK</span></td>
                        <td><code>UCUS(ucus_no)</code> referansı (1:N)</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($subTab === 'tumu' || $subTab === 'er'): ?>
<!-- 3. VARLIK-İLİŞKİ (ER) DİYAGRAMI -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h3 class="h5 mb-0 fw-semibold">
            <span class="badge bg-primary me-2">3</span>Varlık-İlişki (ER) Diyagramı (Mermaid.js)
        </h3>
        <span class="badge bg-light text-dark border">1:N Kardinaliteler &amp; Çok Değerli Nitelik</span>
    </div>
    <div class="card-body text-center bg-light-subtle">
        <div class="mermaid bg-white p-4 rounded border overflow-auto">
erDiagram
    HAVAYOLU_SIRKETI {
        varchar sirket_kodu PK "Benzersiz Şirket Kodu"
        varchar sirket_adi "Şirket Adı"
        varchar adres "Merkez Adresi"
    }
    HAVAYOLU_TELEFON {
        varchar sirket_kodu PK,FK "Şirket Kodu"
        varchar telefon_no PK "Telefon Numarası (Çok Değerli)"
    }
    UCUS {
        varchar ucus_no PK "Benzersiz Uçuş No"
        datetime kalkis_saati "Kalkış Saati"
        datetime varis_saati "Varış Saati"
        varchar kalkis_yeri "Kalkış Yeri"
        varchar varis_yeri "Varış Yeri"
        varchar sirket_kodu FK "Şirket Kodu"
    }
    YOLCU {
        varchar kimlik_no PK "Benzersiz Kimlik No"
        varchar ad "Ad Soyad"
        int yas "Yaş"
        varchar cinsiyet "Cinsiyet"
        varchar adres "Adres"
    }
    REZERVASYON {
        varchar rezervasyon_kodu PK "Benzersiz Rezervasyon Kodu"
        date tarih "Rezervasyon Tarihi"
        varchar koltuk_no "Koltuk Numarası"
        varchar kimlik_no FK "Yolcu Kimlik No"
        varchar ucus_no FK "Uçuş Numarası"
    }

    HAVAYOLU_SIRKETI ||--o{ HAVAYOLU_TELEFON : "sahiptir (1:N)"
    HAVAYOLU_SIRKETI ||--o{ UCUS : "gerceklestirir (1:N)"
    YOLCU ||--o{ REZERVASYON : "yapar (1:N)"
    UCUS ||--o{ REZERVASYON : "icin_yapilir (1:N)"
        </div>
        <p class="text-muted small mt-3 mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Diyagram, <code>Mermaid.js</code> kullanılarak canlı olarak çizdirilmektedir.
            <code>||--o{</code> notasyonu <strong>1:N (Bire Çok)</strong> ilişkiyi ifade eder.
        </p>
    </div>
</div>
<?php endif; ?>

<?php if ($subTab === 'tumu' || $subTab === 'mapping'): ?>
<!-- 4. MAPPING (ELMASRI & NAVATHE 7 KURALI) -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h3 class="h5 mb-0 fw-semibold">
            <span class="badge bg-primary me-2">4</span>Mapping: ER Modelden İlişkisel Şemaya Dönüşüm (Elmasri &amp; Navathe 7 Kuralı)
        </h3>
    </div>
    <div class="card-body">
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 140px;">Kural</th>
                        <th style="width: 240px;">Kuralın Tanımı</th>
                        <th>Senaryomuzdaki Uygulaması</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-bold text-primary">Kural 1<br><span class="badge bg-success">Uygulandı</span></td>
                        <td><strong>Düzenli (Güçlü) Varlık Tiplerinin Dönüşümü</strong></td>
                        <td>
                            Senaryodaki tüm güçlü varlıklar ayrı birer tabloya dönüştürülüp birincil anahtarları (PK) belirlenmiştir:<br>
                            • <code>HAVAYOLU_SIRKETI</code> (PK: <u>sirket_kodu</u>)<br>
                            • <code>YOLCU</code> (PK: <u>kimlik_no</u>)<br>
                            • <code>UCUS</code> (PK: <u>ucus_no</u>)<br>
                            • <code>REZERVASYON</code> (PK: <u>rezervasyon_kodu</u>)
                        </td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Kural 2<br><span class="badge bg-secondary">Uygulanmadı</span></td>
                        <td><strong>Zayıf (Weak) Varlık Tiplerinin Dönüşümü</strong></td>
                        <td class="text-muted">Senaryoda kendi başına birincil anahtarı olmayan zayıf varlık tipi bulunmadığı için uygulanmadı. (Rezervasyon varlığının kendi benzersiz <code>rezervasyon_kodu</code> PK'sı vardır.)</td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-primary">Kural 3<br><span class="badge bg-success">Uygulandı</span></td>
                        <td><strong>İkili 1:N İlişki Tiplerinin Dönüşümü</strong></td>
                        <td>
                            "1" tarafındaki tablonun PK'sı, "N" (çok) tarafındaki tabloya Foreign Key (FK) olarak eklenmiştir:<br>
                            • <code>HAVAYOLU_SIRKETI (1) — (N) UCUS</code>: <code>sirket_kodu</code> FK olarak <code>UCUS</code> tablosuna eklendi.<br>
                            • <code>YOLCU (1) — (N) REZERVASYON</code>: <code>kimlik_no</code> FK olarak <code>REZERVASYON</code> tablosuna eklendi.<br>
                            • <code>UCUS (1) — (N) REZERVASYON</code>: <code>ucus_no</code> FK olarak <code>REZERVASYON</code> tablosuna eklendi.
                        </td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Kural 4<br><span class="badge bg-secondary">Uygulanmadı</span></td>
                        <td><strong>İkili 1:1 İlişki Tiplerinin Dönüşümü</strong></td>
                        <td class="text-muted">Senaryoda bire bir (1:1) ilişki bulunmadığı için uygulanmadı.</td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Kural 5<br><span class="badge bg-secondary">Uygulanmadı</span></td>
                        <td><strong>İkili M:N İlişki Tiplerinin Dönüşümü</strong></td>
                        <td class="text-muted">Senaryoda doğrudan çoktan çoka (M:N) ilişki bulunmadığı için uygulanmadı. (Yolcu-Uçuş bağlantısı, kendi PK'sına sahip <code>REZERVASYON</code> varlığı üzerinden iki adet 1:N ilişki ile modellenmiştir.)</td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-primary">Kural 6<br><span class="badge bg-success">Uygulandı</span></td>
                        <td><strong>Çok Değerli (Multivalued) Niteliklerin Dönüşümü</strong></td>
                        <td>
                            <code>HAVAYOLU_SIRKETI</code> varlığının birden fazla <code>telefon_no</code> değerine sahip olabilmesi nedeniyle ayrı bir ilişki oluşturuldu:<br>
                            • <code>HAVAYOLU_TELEFON</code> (<u>sirket_kodu</u> [FK], <u>telefon_no</u>) — Bileşik Birincil Anahtar (Composite PK).
                        </td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Kural 7<br><span class="badge bg-secondary">Uygulanmadı</span></td>
                        <td><strong>N-li (N-ary, n &gt; 2) İlişki Tiplerinin Dönüşümü</strong></td>
                        <td class="text-muted">Senaryoda üçlü veya daha yüksek dereceli (n-ary) bir ilişki bulunmadığı için uygulanmadı.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h4 class="h6 fw-bold text-dark mb-2">Nihai İlişkisel Şema:</h4>
        <div class="bg-dark text-light p-3 rounded font-monospace small">
            <div>1. HAVAYOLU_SIRKETI (<u>sirket_kodu</u>, sirket_adi, adres)</div>
            <div>2. HAVAYOLU_TELEFON (<u>sirket_kodu*</u>, <u>telefon_no</u>) &nbsp;&nbsp;<span class="text-info">[FK: sirket_kodu -&gt; HAVAYOLU_SIRKETI]</span></div>
            <div>3. YOLCU (<u>kimlik_no</u>, ad, yas, cinsiyet, adres)</div>
            <div>4. UCUS (<u>ucus_no</u>, kalkis_saati, varis_saati, kalkis_yeri, varis_yeri, <em>sirket_kodu*</em>) &nbsp;&nbsp;<span class="text-info">[FK: sirket_kodu -&gt; HAVAYOLU_SIRKETI]</span></div>
            <div>5. REZERVASYON (<u>rezervasyon_kodu</u>, tarih, koltuk_no, <em>kimlik_no*</em>, <em>ucus_no*</em>) &nbsp;&nbsp;<span class="text-info">[FK: kimlik_no -&gt; YOLCU, ucus_no -&gt; UCUS]</span></div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($subTab === 'tumu' || $subTab === 'normalizasyon'): ?>
<!-- 5. NORMALİZASYON ANALİZİ -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h3 class="h5 mb-0 fw-semibold">
            <span class="badge bg-primary me-2">5</span>Normalizasyon Analizi (1NF &rarr; 2NF &rarr; 3NF)
        </h3>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card h-100 border-primary border-opacity-25">
                    <div class="card-header bg-primary bg-opacity-10 fw-bold text-primary">
                        1. Normal Form (1NF) - Atomiklik
                    </div>
                    <div class="card-body small">
                        <p><strong>Kural:</strong> Her hücrede yalnızca tek bir atomik değer bulunmalı, tekrarlayan gruplar veya çok değerli nitelikler aynı tabloda tutulmamalıdır.</p>
                        <p class="mb-0"><strong>Uygulama:</strong> Havayolu şirketlerinin birden fazla telefon numarası olabileceği için <code>telefon_no</code> alanı <code>HAVAYOLU_SIRKETI</code> tablosunda virgülle ayrılmış şekilde tutulmamıştır. Bunun yerine <code>HAVAYOLU_TELEFON(sirket_kodu, telefon_no)</code> tablosuna ayrılarak tüm alanların atomik olması sağlanmıştır.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-success border-opacity-25">
                    <div class="card-header bg-success bg-opacity-10 fw-bold text-success">
                        2. Normal Form (2NF) - Tam Bağımlılık
                    </div>
                    <div class="card-body small">
                        <p><strong>Kural:</strong> Tablo 1NF'de olmalı ve anahtar olmayan her nitelik, birincil anahtarın tamamına (kısmi bağımlılık olmadan) tam fonksiyonel bağımlı olmalıdır.</p>
                        <p class="mb-0"><strong>Uygulama:</strong> <code>HAVAYOLU_SIRKETI</code>, <code>YOLCU</code>, <code>UCUS</code> ve <code>REZERVASYON</code> tablolarının birincil anahtarları tek sütunludur; bu nedenle kısmi bağımlılık mümkün değildir. Bileşik anahtara sahip <code>HAVAYOLU_TELEFON</code> tablosunda ise anahtar dışı nitelik bulunmadığından 2NF otomatik olarak sağlanır.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-info border-opacity-25">
                    <div class="card-header bg-info bg-opacity-10 fw-bold text-info-emphasis">
                        3. Normal Form (3NF) - Geçişli Bağımlılık Yok
                    </div>
                    <div class="card-body small">
                        <p><strong>Kural:</strong> Tablo 2NF'de olmalı ve anahtar olmayan hiçbir nitelik başka bir anahtar olmayan niteliğe geçişli (transitive) olarak bağımlı olmamalıdır.</p>
                        <p class="mb-0"><strong>Uygulama:</strong> <code>UCUS</code> tablosunda şirketin adı veya adresi tutulmayıp yalnızca <code>sirket_kodu</code> FK'sı tutulur. Benzer şekilde <code>REZERVASYON</code> tablosunda yolcunun adı/yaşı veya uçuşun kalkış/varış bilgileri tekrar edilmez; yalnızca <code>kimlik_no</code> ve <code>ucus_no</code> FK'ları yer alır. Böylece tüm anahtar dışı nitelikler yalnızca kendi tablosunun PK'sına doğrudan bağımlıdır.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
