<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/actions.php';

// Hafif JSON AJAX uç noktaları (session kilidini hemen bırakarak paralel tıklamalarda takılmayı önler)
if (isset($_GET['ajax']) && $pdo !== null) {
    $isAdminAjax = isAdmin();
    session_write_close();
    header('Content-Type: application/json; charset=utf-8');
    $ajax = (string)$_GET['ajax'];

    if ($ajax === 'yolcu_ara' && $isAdminAjax) {
        $q = trim((string)($_GET['q'] ?? ''));
        if ($q === '') {
            $stmt = $pdo->query('SELECT `kimlik_no`, `ad` FROM `YOLCU` ORDER BY `ad` ASC LIMIT 25');
            echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
        } else {
            $like = '%' . $q . '%';
            $stmt = $pdo->prepare(
                'SELECT `kimlik_no`, `ad` FROM `YOLCU`
                 WHERE `kimlik_no` LIKE ? OR `ad` LIKE ?
                 ORDER BY `ad` ASC LIMIT 25'
            );
            $stmt->execute([$like, $like]);
            echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    if ($ajax === 'dolu_koltuklar') {
        $ucusNo = trim((string)($_GET['ucus_no'] ?? ''));
        if ($ucusNo === '') {
            echo json_encode([]);
            exit;
        }
        $stmt = $pdo->prepare('SELECT DISTINCT `koltuk_no` FROM `REZERVASYON` WHERE `ucus_no` = ?');
        $stmt->execute([$ucusNo]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_COLUMN), JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([]);
    exit;
}

handlePostActions($pdo);

$role = getUserRole();
$userProfile = ($pdo !== null && isNormalUser()) ? getCurrentUserProfile($pdo) : null;

$activeTab = (string)($_GET['tab'] ?? 'rapor');
$adminTabs = ['ozet', 'sirketler', 'ucuslar', 'yolcular', 'rezervasyonlar'];
$userTabs  = ['profil', 'bilet'];
$allTabs   = array_merge(['rapor'], $adminTabs, $userTabs);

if (!in_array($activeTab, $allTabs, true)) {
    $activeTab = 'rapor';
}

// Sunucu taraflı rol erişim kontrolü
if (in_array($activeTab, $adminTabs, true)) {
    if ($role === null) {
        setFlash('warning', 'Bu bölümü görüntülemek için lütfen giriş yapınız.');
        header('Location: index.php?tab=rapor');
        exit;
    }
    if (!isAdmin()) {
        setFlash('danger', 'Özet, Şirket, Uçuş ve Yönetim modülleri yalnızca Admin kullanıcılarına özeldir.');
        header('Location: index.php?tab=profil');
        exit;
    }
}

if (in_array($activeTab, $userTabs, true)) {
    if ($role === null) {
        setFlash('warning', 'Profil ve bilet işlemlerine erişmek için lütfen Kullanıcı Girişi yapınız.');
        header('Location: index.php?tab=rapor');
        exit;
    }
    if (!isNormalUser()) {
        setFlash('info', 'Profil ve Bilet Al ekranları Normal Kullanıcı rolüne özeldir.');
        header('Location: index.php?tab=ozet');
        exit;
    }
}

$loadMermaid = ($activeTab === 'rapor') && in_array($_GET['bolum'] ?? 'tumu', ['tumu', 'er'], true);
$flashes = consumeFlashes();
// GET isteklerinde session kilidini serbest bırak (hızlı modül geçişleri ve çift tıklama önleme)
session_write_close();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Havayolu Uçuş ve Rezervasyon Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --navbar-height: 56px;
            --sidebar-width: 255px;
        }
        body {
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        .app-navbar {
            min-height: var(--navbar-height);
            z-index: 1040;
        }
        .app-shell {
            display: flex;
            align-items: stretch;
            min-height: calc(100vh - var(--navbar-height));
            width: 100%;
            margin: 0;
            padding: 0;
        }
        /* Sol kenara tam yapışık, açılıp kapanabilen Sidebar */
        .app-sidebar {
            width: var(--sidebar-width);
            flex: 0 0 var(--sidebar-width);
            background-color: #ffffff;
            border-right: 1px solid #e2e8f0;
            position: sticky;
            top: var(--navbar-height);
            height: calc(100vh - var(--navbar-height));
            overflow-y: auto;
            overflow-x: hidden;
            transition: width 0.2s ease, flex-basis 0.2s ease, transform 0.2s ease;
            z-index: 1035;
        }
        .app-sidebar-inner {
            width: var(--sidebar-width);
            padding: 1rem 0.75rem;
        }
        /* Masaüstünde kapalı durum */
        @media (min-width: 992px) {
            body.sidebar-collapsed .app-sidebar {
                width: 0;
                flex-basis: 0;
                border-right-width: 0;
            }
        }
        /* Mobil & Tablet görünümünde çekmece (drawer) */
        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: var(--navbar-height) 0 0 0;
            background: rgba(15, 23, 42, 0.45);
            z-index: 1030;
        }
        @media (max-width: 991.98px) {
            .app-sidebar {
                position: fixed;
                top: var(--navbar-height);
                left: 0;
                bottom: 0;
                height: calc(100vh - var(--navbar-height));
                transform: translateX(-100%);
                box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.15);
            }
            body.sidebar-mobile-open .app-sidebar {
                transform: translateX(0);
            }
            body.sidebar-mobile-open .sidebar-backdrop {
                display: block;
            }
        }
        .app-main {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
        .sidebar-nav .nav-link {
            color: #334155;
            border-radius: 0.5rem;
            padding: 0.6rem 0.85rem;
            font-weight: 500;
            white-space: nowrap;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .sidebar-nav .nav-link:hover {
            background-color: #e2e8f0;
            color: #0f172a;
        }
        .sidebar-nav .nav-link.active {
            background-color: #0d6efd;
            color: #ffffff;
        }
        .hover-lift {
            transition: box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .hover-lift:hover {
            box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .08) !important;
        }
        pre code {
            white-space: pre-wrap;
            word-break: break-word;
        }
        .sql-preview-box {
            background-color: #0f172a;
            color: #e2e8f0;
            border-radius: 0.5rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.82rem;
        }
        .role-card {
            cursor: pointer;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }
        .role-card:hover {
            box-shadow: 0 .5rem 1.25rem rgba(13, 110, 253, .15);
            background-color: #f8fafc !important;
        }
        @media (max-width: 575.98px) {
            .navbar-brand-text {
                font-size: 0.95rem;
                max-width: 170px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
        }
    </style>
</head>
<body>
<script>
    // Sayfa yenilenirken masaüstü sidebar durumunu sıçrama olmadan uygula
    try {
        if (window.innerWidth >= 992 && localStorage.getItem('vtys_sidebar_collapsed') === '1') {
            document.body.classList.add('sidebar-collapsed');
        }
    } catch (e) {}
</script>

<!-- Yapışkan (Sticky) Üst Navbar -->
<nav class="navbar navbar-dark bg-primary shadow-sm sticky-top app-navbar">
    <div class="container-fluid px-2 px-sm-3">
        <div class="d-flex align-items-center min-w-0">
            <button type="button" id="sidebarToggleBtn"
                    class="btn btn-outline-light btn-sm me-2 d-inline-flex align-items-center justify-content-center"
                    style="width: 36px; height: 36px;"
                    title="Menüyü Aç / Kapat" aria-label="Menüyü Aç / Kapat">
                <i class="bi bi-list fs-5"></i>
            </button>
            <a class="navbar-brand fw-bold d-flex align-items-center mb-0 me-2" href="index.php">
                <i class="bi bi-airplane-engines-fill me-2 fs-4"></i>
                <span class="navbar-brand-text">Havayolu Uçuş &amp; Rezervasyon Sistemi</span>
            </a>
        </div>

        <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
            <?php if ($role === null): ?>
                <button type="button" class="btn btn-light btn-sm fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#loginModal">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Giriş Yap
                </button>
            <?php else: ?>
                <span class="badge bg-white text-primary py-2 px-3 d-none d-md-inline-flex align-items-center gap-1">
                    <?php if (isAdmin()): ?>
                        <i class="bi bi-shield-lock-fill"></i> Admin
                    <?php else: ?>
                        <i class="bi bi-person-circle"></i>
                        <?= $userProfile !== null ? e($userProfile['ad']) : 'Kullanıcı' ?>
                    <?php endif; ?>
                </span>
                <form method="post" action="index.php" class="d-inline m-0">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="btn btn-outline-light btn-sm fw-semibold px-2 px-sm-3">
                        <i class="bi bi-box-arrow-right me-1"></i><span class="d-none d-sm-inline">Çıkış Yap</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Mobil Sidebar Arka Plan Karartması -->
<div id="sidebarBackdrop" class="sidebar-backdrop"></div>

<!-- Ana Yerleşim: Sol Kenara Sıfır Yapışık Sidebar + Esnek İçerik -->
<div class="app-shell">
    <aside id="appSidebar" class="app-sidebar" aria-label="Ana Navigasyon">
        <div class="app-sidebar-inner">
            <div class="d-flex justify-content-between align-items-center d-lg-none pb-2 mb-2 border-bottom">
                <span class="fw-bold text-primary small">Menü</span>
                <button type="button" id="sidebarCloseMobileBtn" class="btn-close btn-sm" aria-label="Menüyü Kapat"></button>
            </div>

            <div class="text-uppercase text-muted fw-bold small mb-2 px-2" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                Akademik Dokümantasyon
            </div>
            <nav class="nav flex-column sidebar-nav gap-1 mb-3">
                <a class="nav-link <?= $activeTab === 'rapor' ? 'active' : '' ?>" href="?tab=rapor">
                    <i class="bi bi-journal-bookmark me-2"></i>Proje Raporu &amp; ER
                </a>
            </nav>

            <?php if (isAdmin()): ?>
                <div class="text-uppercase text-muted fw-bold small mb-2 px-2" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                    Admin Yönetimi (CRUD)
                </div>
                <nav class="nav flex-column sidebar-nav gap-1">
                    <a class="nav-link <?= $activeTab === 'ozet' ? 'active' : '' ?>" href="?tab=ozet">
                        <i class="bi bi-speedometer2 me-2"></i>Özet &amp; Populate
                    </a>
                    <a class="nav-link <?= $activeTab === 'sirketler' ? 'active' : '' ?>" href="?tab=sirketler">
                        <i class="bi bi-building me-2"></i>Şirketler &amp; Telefonlar
                    </a>
                    <a class="nav-link <?= $activeTab === 'ucuslar' ? 'active' : '' ?>" href="?tab=ucuslar">
                        <i class="bi bi-airplane me-2"></i>Uçuş Yönetimi
                    </a>
                    <a class="nav-link <?= $activeTab === 'yolcular' ? 'active' : '' ?>" href="?tab=yolcular">
                        <i class="bi bi-people me-2"></i>Yolcu Yönetimi
                    </a>
                    <a class="nav-link <?= $activeTab === 'rezervasyonlar' ? 'active' : '' ?>" href="?tab=rezervasyonlar">
                        <i class="bi bi-ticket-perforated me-2"></i>Rezervasyonlar
                    </a>
                </nav>
            <?php elseif (isNormalUser()): ?>
                <div class="text-uppercase text-muted fw-bold small mb-2 px-2" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                    Yolcu İşlemleri
                </div>
                <nav class="nav flex-column sidebar-nav gap-1">
                    <a class="nav-link <?= $activeTab === 'profil' ? 'active' : '' ?>" href="?tab=profil">
                        <i class="bi bi-person-badge me-2"></i>Profilim
                    </a>
                    <a class="nav-link <?= $activeTab === 'bilet' ? 'active' : '' ?>" href="?tab=bilet">
                        <i class="bi bi-ticket-detailed me-2"></i>Bilet Al &amp; Rezervasyonlarım
                    </a>
                </nav>
            <?php else: ?>
                <div class="border-top pt-3 mt-2 text-center px-1">
                    <p class="text-muted small mb-2">
                        Yönetim paneli veya bilet rezervasyonu için giriş yapın.
                    </p>
                    <button type="button" class="btn btn-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#loginModal">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Giriş Yap
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Ana İçerik Alanı -->
    <div class="app-main">
        <main class="flex-grow-1 p-3 p-md-4">
            <?php if ($dbConnectionError !== null): ?>
                <div class="alert alert-danger shadow-sm border-0 p-4" role="alert">
                    <h4 class="alert-heading fw-bold">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>MySQL Veritabanı Bağlantı Hatası
                    </h4>
                    <p class="mb-2">
                        Veritabanı sunucusuna bağlanılamadı. Lütfen <strong>Docker / XAMPP</strong> üzerinden
                        <strong>MySQL</strong> servisinin başlatıldığından emin olun ve <code>config/db.php</code> dosyasındaki bağlantı ayarlarını kontrol edin.
                    </p>
                    <hr>
                    <p class="mb-0 small font-monospace">Teknik Detay: <?= e($dbConnectionError) ?></p>
                </div>
            <?php endif; ?>

            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm border-0" role="alert">
                    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : ($flash['type'] === 'danger' ? 'bi-x-octagon-fill' : 'bi-info-circle-fill') ?> me-2"></i>
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Kapat"></button>
                </div>
            <?php endforeach; ?>

            <?php
            if ($activeTab === 'rapor') {
                require __DIR__ . '/pages/rapor.php';
            } elseif ($pdo !== null) {
                match ($activeTab) {
                    'ozet'           => require __DIR__ . '/pages/ozet.php',
                    'sirketler'      => require __DIR__ . '/pages/sirketler.php',
                    'ucuslar'        => require __DIR__ . '/pages/ucuslar.php',
                    'yolcular'       => require __DIR__ . '/pages/yolcular.php',
                    'rezervasyonlar' => require __DIR__ . '/pages/rezervasyonlar.php',
                    'profil'         => require __DIR__ . '/pages/profil.php',
                    'bilet'          => require __DIR__ . '/pages/bilet.php',
                };
            }
            ?>
        </main>

        <footer class="text-center text-muted small py-3 border-top bg-white mt-auto">
            Havayolu Uçuş ve Rezervasyon Sistemi &copy; <?= date('Y') ?>
        </footer>
    </div>
</div>

<!-- Giriş Yap Modalı (Admin / Kullanıcı Rol Seçimi) -->
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="loginModalLabel">
                    <i class="bi bi-person-check-fill me-2"></i>Giriş Türü Seçiniz
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-4 text-center">
                    Devam etmek istediğiniz rolü seçin. Kullanıcı adı veya şifre gerekmez.
                </p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <form method="post" action="index.php" class="h-100">
                            <input type="hidden" name="action" value="login">
                            <input type="hidden" name="role" value="user">
                            <button type="submit" class="card role-card border-primary border-opacity-50 h-100 w-100 text-start p-3 bg-white">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 me-3">
                                        <i class="bi bi-person-fill fs-3"></i>
                                    </span>
                                    <div>
                                        <div class="fw-bold fs-5 text-dark">Kullanıcı Girişi</div>
                                        <span class="badge bg-primary-subtle text-primary">Normal Kullanıcı</span>
                                    </div>
                                </div>
                                <p class="text-muted small mb-0">
                                    Kendi yolcu profilinizi oluşturun/düzenleyin, uçuşları arayın ve koltuk seçerek bilet rezervasyonu yapın.
                                </p>
                            </button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="post" action="index.php" class="h-100">
                            <input type="hidden" name="action" value="login">
                            <input type="hidden" name="role" value="admin">
                            <button type="submit" class="card role-card border-danger border-opacity-50 h-100 w-100 text-start p-3 bg-white">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="bg-danger bg-opacity-10 text-danger rounded-circle p-3 me-3">
                                        <i class="bi bi-shield-lock-fill fs-3"></i>
                                    </span>
                                    <div>
                                        <div class="fw-bold fs-5 text-dark">Admin Girişi</div>
                                        <span class="badge bg-danger-subtle text-danger">Tam Yetki</span>
                                    </div>
                                </div>
                                <p class="text-muted small mb-0">
                                    Özet &amp; Populate, Havayolu Şirketleri, Uçuş Yönetimi, Yolcu Yönetimi ve tüm Rezervasyonlara erişin.
                                </p>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($loadMermaid): ?>
<script src="https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.min.js" defer></script>
<script>
    window.addEventListener('DOMContentLoaded', function () {
        if (typeof mermaid !== 'undefined') {
            mermaid.initialize({
                startOnLoad: true,
                theme: 'default',
                securityLevel: 'loose'
            });
        }
    });
</script>
<?php endif; ?>
<script>
    // Responsive & Açılıp Kapanabilir Sidebar Kontrolü
    (function () {
        var toggleBtn = document.getElementById('sidebarToggleBtn');
        var closeMobileBtn = document.getElementById('sidebarCloseMobileBtn');
        var backdrop = document.getElementById('sidebarBackdrop');

        function toggleSidebar() {
            if (window.innerWidth >= 992) {
                var collapsed = document.body.classList.toggle('sidebar-collapsed');
                try {
                    localStorage.setItem('vtys_sidebar_collapsed', collapsed ? '1' : '0');
                } catch (e) {}
            } else {
                document.body.classList.toggle('sidebar-mobile-open');
            }
        }

        function closeMobileSidebar() {
            document.body.classList.remove('sidebar-mobile-open');
        }

        if (toggleBtn) toggleBtn.addEventListener('click', toggleSidebar);
        if (closeMobileBtn) closeMobileBtn.addEventListener('click', closeMobileSidebar);
        if (backdrop) backdrop.addEventListener('click', closeMobileSidebar);

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992) {
                closeMobileSidebar();
            }
        });
    })();

    /**
     * Form alanları değiştikçe altındaki SQL önizleme kutusunu canlı günceller.
     */
    function bindLiveSqlPreview(formId, codeId, builderFn) {
        var form = document.getElementById(formId);
        var codeEl = document.getElementById(codeId);
        if (!form || !codeEl) return;
        var escSql = function (v, fallback) {
            var s = (v || '').trim();
            if (!s) return "'" + fallback + "'";
            return "'" + s.replace(/'/g, "''") + "'";
        };
        var update = function () {
            codeEl.textContent = builderFn(form, escSql);
        };
        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    }
</script>
</body>
</html>
