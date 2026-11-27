# Havayolu Uçuş ve Rezervasyon Sistemi (VTYS Dönem Projesi)

Bu proje, Veri Tabanı Yönetim Sistemleri (VTYS) dersi kapsamında **3NF (Üçüncü Normal Form)** kurallarına uygun olarak tasarlanmış **PHP 8+ (PDO Prepared Statements)** ve **MySQL/MariaDB** tabanlı web uygulamasıdır. Hem akademik dokümantasyonu (Senaryo, Varlıklar, Mermaid.js ER Diyagramı, Elmasri & Navathe 7 Mapping Kuralı, Normalizasyon Analizi) hem de tam fonksiyonel CRUD yönetim arayüzünü tek bir uygulamada birleştirir.

---

## XAMPP Üzerinde 3 Adımda Kurulum ve Çalıştırma

### 1. Proje Dosyalarını `htdocs` Klasörüne Kopyalayın
Bu proje klasörünü (`VTYS`) XAMPP kurulum dizininizdeki `htdocs` klasörünün içine yerleştirin:
- Windows: `C:\xampp\htdocs\VTYS`
- macOS / Linux: `/opt/lampp/htdocs/VTYS`

### 2. Apache ve MySQL Servislerini Başlatın
1. **XAMPP Control Panel** uygulamasını açın.
2. **Apache** ve **MySQL** modüllerinin yanındaki **Start** butonlarına tıklayın.
3. *(İsteğe Bağlı)* `database.sql` dosyasını phpMyAdmin (`http://localhost/phpmyadmin`) üzerinden içe aktarabilirsiniz. **Not:** Uygulama açıldığında `config/db.php` dosyası `havayolu_db` veritabanını ve tüm 5 tabloyu otomatik olarak oluşturacak şekilde yapılandırılmıştır.

### 3. Uygulamayı Tarayıcıda Açın ve Örnek Verileri Yükleyin
1. Tarayıcınızdan `http://localhost/VTYS/` adresine gidin.
2. Sol menüden **Özet & Populate** sekmesine tıklayın ve **"Örnek Verileri Yükle (Populate)"** butonuna basın.
3. Tüm sekmeler üzerinden **Ekleme (INSERT), Listeleme (SELECT/JOIN) ve Silme (DELETE CASCADE)** işlemlerini test edebilirsiniz.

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
├── database.sql              # Veritabanı şeması ve başlangıç verileri
├── index.php                 # Ana uygulama giriş noktası ve Bootstrap 5 arayüzü
└── README.md                 # Kurulum ve kullanım kılavuzu
```
