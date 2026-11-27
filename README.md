# Havayolu Uçuş ve Rezervasyon Sistemi (VTYS Dönem Projesi)

Bu proje, Veri Tabanı Yönetim Sistemleri (VTYS) dersi kapsamında **3NF (Üçüncü Normal Form)** kurallarına uygun olarak tasarlanmış **PHP 8+ (PDO Prepared Statements)** ve **MySQL/MariaDB** tabanlı web uygulamasıdır. Hem akademik dokümantasyonu (Senaryo, Varlıklar, Mermaid.js ER Diyagramı, Elmasri & Navathe 7 Mapping Kuralı, Normalizasyon Analizi) hem de tam fonksiyonel CRUD yönetim arayüzünü tek bir uygulamada birleştirir.

---

## Kurulum ve Çalıştırma

### Seçenek 1: Docker Compose ile Çalıştırma (Önerilen)

**Ön Koşul:** Sisteminizde **Docker Desktop** uygulamasının açık ve çalışır durumda olduğundan emin olun.

1. Proje kök dizininde terminali açın ve konteynerleri derleyip başlatın:
   ```bash
   docker compose up -d --build
   ```
   *(Bu komut PHP 8.2 + Apache web sunucusunu ve MySQL 8.0 veritabanı servisini başlatır. `config/db.php` üzerinden `havayolu_db` veritabanı ve 5 tablo otomatik olarak hazırlanır.)*

2. Tarayıcınızdan uygulamayı açın:
   - **Adres:** `http://localhost:8000`

3. Sol menüden **Özet & Populate** sekmesine tıklayıp **"Örnek Verileri Yükle (Populate)"** butonuna basarak tüm tablolara ilişkili başlangıç verilerini ekleyebilirsiniz.

4. Çalışmayı tamamladığınızda konteynerleri durdurmak için:
   ```bash
   docker compose down
   ```

---

### Seçenek 2: XAMPP ile Çalıştırma (Alternatif)

1. **Proje Dosyalarını `htdocs` Klasörüne Kopyalayın:**
   Bu proje klasörünü (`VTYS`) XAMPP kurulum dizininizdeki `htdocs` klasörünün içine yerleştirin:
   - Windows: `C:\xampp\htdocs\VTYS`
   - macOS / Linux: `/opt/lampp/htdocs/VTYS`

2. **`config/db.php` Bağlantı Ayarını Güncelleyin:**
   > **Önemli Not:** `config/db.php` dosyasında `DB_HOST` sabiti Docker ortamı için `'db'` olarak ayarlıdır. XAMPP üzerinde çalıştırmadan önce `config/db.php` dosyasındaki ilgili satırı şu şekilde güncelleyin:
   > ```php
   > define('DB_HOST', '127.0.0.1');
   > ```

3. **Apache ve MySQL Servislerini Başlatın:**
   - **XAMPP Control Panel** uygulamasını açın ve **Apache** ile **MySQL** modüllerinin yanındaki **Start** butonlarına tıklayın.
   - *(İsteğe Bağlı)* `database.sql` dosyasını phpMyAdmin (`http://localhost/phpmyadmin`) üzerinden içe aktarabilirsiniz. Uygulama açıldığında `config/db.php` dosyası `havayolu_db` veritabanını ve tüm 5 tabloyu otomatik olarak oluşturacak şekilde yapılandırılmıştır.

4. **Uygulamayı Tarayıcıda Açın ve Örnek Verileri Yükleyin:**
   - Tarayıcınızdan `http://localhost/VTYS/` adresine gidin.
   - Sol menüden **Özet & Populate** sekmesine tıklayıp **"Örnek Verileri Yükle (Populate)"** butonuna basın.
   - Tüm sekmeler üzerinden **Ekleme (INSERT), Listeleme (SELECT/JOIN) ve Silme (DELETE CASCADE)** işlemlerini test edebilirsiniz.

---

## Dosya Yapısı

```text
VTYS/
├── config/
│   └── db.php                # PDO MySQL bağlantısı ve otomatik şema kurulumu
├── includes/
│   ├── actions.php           # POST işlemleri (Populate, Insert, Delete) ve PRG yönlendirmesi
│   └── helpers.php           # XSS kaçışı, flash mesajları, Türkçe PDO hata çevirisi
├── pages/
│   ├── rapor.php             # Akademik rapor (Senaryo, Varlıklar, ER, 7 Mapping, 3NF)
│   ├── ozet.php              # Özet paneli, Populate ve SQL komut örnekleri
│   ├── sirketler.php         # Havayolu şirketleri ve çoklu telefon numaraları yönetimi
│   ├── ucuslar.php           # Uçuş ekleme, JOIN listeleme ve silme
│   ├── yolcular.php          # Yolcu ekleme, listeleme ve silme
│   └── rezervasyonlar.php    # 4-Tablo JOIN ile rezervasyon yönetimi
├── Dockerfile                # PHP 8.2 Apache imajı ve PDO MySQL eklenti kurulumu
├── docker-compose.yml        # Web (PHP/Apache) ve MySQL 8.0 servis tanımları
├── database.sql              # Veritabanı şeması ve başlangıç verileri
├── index.php                 # Ana uygulama giriş noktası ve Bootstrap 5 arayüzü
└── README.md                 # Kurulum ve kullanım kılavuzu
```
