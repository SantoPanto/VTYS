<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/actions.php';

if ($pdo !== null) {
    handlePostActions($pdo);
}

$activeTab = $_GET['tab'] ?? 'rapor';
$allowedTabs = ['rapor', 'ozet', 'sirketler', 'ucuslar', 'yolcular', 'rezervasyonlar'];
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'rapor';
}

$flashes = consumeFlashes();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Havayolu Uçuş ve Rezervasyon Sistemi | VTYS Dönem Projesi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
        }
        .sidebar-nav .nav-link {
            color: #334155;
            border-radius: 0.5rem;
            padding: 0.6rem 0.9rem;
            font-weight: 500;
            transition: all 0.15s ease;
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
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .08) !important;
        }
        pre code {
            white-space: pre-wrap;
            word-break: break-word;
        }
    </style>
</head>
<body>

<!-- Üst Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
            <i class="bi bi-airplane-engines-fill me-2 fs-4"></i>
            <span>Havayolu Uçuş &amp; Rezervasyon Sistemi</span>
        </a>
        <span class="navbar-text text-white-50 small d-none d-md-inline">
            VTYS Dönem Projesi &bull; 3NF &bull; PHP 8+ PDO &amp; MySQL
        </span>
    </div>
</nav>

<div class="container-fluid px-4 py-4">
    <div class="row g-4">
        <!-- Sol Navigasyon Menüsü -->
        <div class="col-lg-3 col-xl-2">
            <div class="card border-0 shadow-sm sticky-top" style="top: 1rem;">
                <div class="card-body p-3">
                    <div class="text-uppercase text-muted fw-bold small mb-2 px-2" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                        Akademik Dokümantasyon
                    </div>
                    <nav class="nav flex-column sidebar-nav gap-1 mb-3">
                        <a class="nav-link <?= $activeTab === 'rapor' ? 'active' : '' ?>" href="?tab=rapor">
                            <i class="bi bi-journal-bookmark me-2"></i>Proje Raporu &amp; ER
                        </a>
                    </nav>

                    <div class="text-uppercase text-muted fw-bold small mb-2 px-2" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                        Veritabanı Yönetimi (CRUD)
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
                </div>
            </div>
        </div>

        <!-- Ana İçerik Alanı -->
        <div class="col-lg-9 col-xl-10">
            <?php if ($dbConnectionError !== null): ?>
                <div class="alert alert-danger shadow-sm border-0 p-4" role="alert">
                    <h4 class="alert-heading fw-bold">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>MySQL Veritabanı Bağlantı Hatası
                    </h4>
                    <p class="mb-2">
                        Veritabanı sunucusuna bağlanılamadı. Lütfen <strong>XAMPP Control Panel</strong> üzerinden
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
                };
            }
            ?>
        </div>
    </div>
</div>

<footer class="text-center text-muted small py-3 border-top bg-white mt-4">
    Havayolu Uçuş ve Rezervasyon Sistemi &bull; VTYS Dönem Projesi &copy; <?= date('Y') ?>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.min.js"></script>
<script>
    if (typeof mermaid !== 'undefined') {
        mermaid.initialize({
            startOnLoad: true,
            theme: 'default',
            securityLevel: 'loose'
        });
    }
</script>
</body>
</html>
