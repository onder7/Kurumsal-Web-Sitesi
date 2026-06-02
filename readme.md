# Mikrop Bilgisayar — Kurumsal Web Sitesi

Slim Framework 4 + SQLite + Twig tabanlı kurumsal web sitesi ve yönetim paneli.

---

## Teknoloji Yığını

| Katman | Teknoloji |
|---|---|
| Framework | Slim 4 |
| Şablon Motoru | Twig 3 |
| Veritabanı | SQLite (PDO) |
| DI Container | PHP-DI 7 |
| CSS | Bootstrap 5 |
| Editör | Summernote (bülten) |
| Sürükle-Bırak | SortableJS (menü yönetimi) |

---

## Proje Yapısı

```
mikrop-bilgisayar/
├── config/
│   ├── bootstrap.php       # Slim uygulaması, rotalar
│   └── container.php       # DI container, DB bağlantısı ve migrasyonlar
├── src/
│   ├── Controllers/
│   │   ├── AdminController.php
│   │   ├── BlogController.php
│   │   ├── ContactController.php
│   │   ├── HomeController.php
│   │   ├── PageController.php
│   │   ├── ProductController.php
│   │   └── ServiceController.php
│   ├── Middleware/
│   │   ├── AuthMiddleware.php      # Admin oturum & güvenlik
│   │   └── SettingsMiddleware.php  # Global Twig değişkenleri
│   └── Repositories/
│       ├── AdminRepository.php
│       ├── BlogRepository.php
│       ├── ContactRepository.php
│       ├── NewsletterRepository.php
│       ├── PageRepository.php
│       ├── ProductRepository.php
│       ├── ReferenceRepository.php
│       ├── ServiceRepository.php
│       ├── SettingRepository.php
│       ├── TestimonialRepository.php
│       └── (diğerleri)
├── templates/
│   ├── admin/              # Admin panel şablonları
│   └── *.twig              # Ön yüz şablonları
├── public/
│   ├── index.php           # Front Controller
│   ├── assets/             # CSS, JS, görseller
│   ├── uploads/            # Yüklenen dosyalar
│   └── .htaccess
├── mikrop_bilgisayar.db    # SQLite veritabanı
└── composer.json
```

---

## Veritabanı Tabloları

| Tablo | Açıklama |
|---|---|
| `settings` | Tüm site ayarları (key-value) |
| `pages` | Kurumsal sayfalar (hakkımızda, kvkk…) |
| `service_categories` | Hizmet kategorileri |
| `services` | Hizmetler |
| `products` | Ürünler & çözümler |
| `references_partners` | Logo bazlı referanslar ve iş ortakları |
| `testimonials` | Müşteri referans yorumları |
| `blog_posts` | Blog & duyurular |
| `contact_messages` | İletişim formu mesajları |
| `newsletter_subscribers` | Bülten aboneleri |
| `newsletter_campaigns` | Bülten kampanyaları (taslak/gönderildi) |
| `admin_users` | Yönetici kullanıcılar |

---

## Admin Panel Modülleri

| URL | Açıklama |
|---|---|
| `/admin` | Dashboard |
| `/admin/homepage` | Anasayfa içerik yönetimi (Hero, Özellikler, Hakkımızda, Video, Neden Biz, Sayaç, SSS, Referanslar, Blog) |
| `/admin/menu` | Navigasyon menüsü (sıralama, gizle/göster, yeniden adlandırma) |
| `/admin/settings` | Site ayarları (logo upload dahil) |
| `/admin/pages` | Kurumsal sayfalar CRUD |
| `/admin/services` | Hizmetler CRUD |
| `/admin/service-categories` | Hizmet kategorileri CRUD |
| `/admin/products` | Ürünler CRUD |
| `/admin/blogs` | Blog yazıları CRUD |
| `/admin/testimonials` | Referans yorumları CRUD |
| `/admin/messages` | İletişim mesajları |
| `/admin/newsletter` | Bülten aboneleri + kampanya yönetimi |

---

## Ön Yüz Sayfaları

| URL | Açıklama |
|---|---|
| `/` | Anasayfa |
| `/kurumsal/{slug}` | Kurumsal sayfalar |
| `/hizmetler` | Hizmetler listesi |
| `/hizmetler/{slug}` | Hizmet detay + teklif formu |
| `/urunler` | Ürünler (marka filtreli) |
| `/urunler/{slug}` | Ürün detay + teklif formu |
| `/blog` | Blog listesi |
| `/blog/{slug}` | Blog detay |
| `/iletisim` | İletişim formu |

---

## Gerçekleştirilen İyileştirmeler

### İçerik Yönetimi
- **Hero Slider** — Her slide için arka plan resim yükleme
- **Anasayfa Bölümleri** — Neden Biz bölümüne resim yükleme (2 adet)
- **Logo Yönetimi** — Ayarlar panelinden ana logo ve footer logosu yükleme
- **Menü Yönetimi** — SortableJS ile drag-drop sıralama, gizle/göster toggle, yeniden adlandırma; JSON olarak settings'te saklanır
- **Referans Yorumları** — Testimonials CRUD: avatar yükleme, sıralama, aktif/pasif; home.twig'de dinamik render
- **Ürün Detay Sayfası** — `/urunler/{slug}` rotası: ilgili ürünler sidebar, WYSIWYG içerik, teklif formu

### Bülten Sistemi
- Footer'da gerçek AJAX abone formu (sayfa yenilemeden geri bildirim)
- Tekrar abone olan kullanıcılar için re-aktivasyon
- Admin paneli: Aboneler sekmesi (toggle aktif/pasif, sil, CSV export) + Kampanyalar sekmesi
- Summernote WYSIWYG editörü ile bülten yazımı
- Taslak kaydet / gönder iş akışı; gönderim sonucu DB'ye kaydedilir

### Hata Düzeltmeleri
- Ürün güncellemede resim sıfırlanma hatası — `COALESCE(:image_url, image_url)` ile düzeltildi
- Hizmet detay sayfası sidebar metin rengi — `color: #1e293b !important` ile tema CSS çakışması giderildi
- `admin/references` 404 hatası — homepage.twig'deki bağlantı `/admin/testimonials` olarak güncellendi

---

## Güvenlik Sıkılaştırmaları

### Admin Giriş Güvenliği
| Önlem | Detay |
|---|---|
| **Brute-force koruması** | 5 başarısız denemede 15 dakika hesap kilidi |
| **Matematik CAPTCHA** | Her yüklemede yeni soru (`a + b = ?`), cevap session'da saklanır |
| **CSRF Token** | Tek kullanımlık `bin2hex(random_bytes(32))` token, POST'ta `hash_equals` ile doğrulama |
| **Session Regeneration** | Başarılı girişte `session_regenerate_id(true)` |
| **Kalan deneme bildirimi** | Kullanıcıya kaç deneme hakkı kaldığı gösterilir |

### Oturum Güvenliği
| Önlem | Detay |
|---|---|
| **Session Timeout** | 2 saat hareketsizlikte otomatik oturum sonlandırma |
| **IP Bağlama** | Session IP'si değişirse oturum sonlandırılır (hijacking önlemi) |
| **Güvenli Logout** | `session_unset` + `session_destroy` + `session_regenerate_id` |

### HTTP Güvenlik Başlıkları (`public/.htaccess`)
| Header | Değer |
|---|---|
| `X-Frame-Options` | `SAMEORIGIN` — clickjacking koruması |
| `X-Content-Type-Options` | `nosniff` — MIME sniffing koruması |
| `X-XSS-Protection` | `1; mode=block` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | geolocation, microphone, camera devre dışı |
| `X-Powered-By` | Kaldırıldı |

### Dosya Erişim Koruması
- `.db`, `.sqlite`, `.sql`, `.env`, `.log`, `.bak` uzantılı dosyalara erişim engellendi
- `composer.json`, `composer.lock`, `README.md`, `.gitignore` erişim engellendi
- Directory listing kapalı (`Options -Indexes`)

---

## Kurulum

```bash
# 1. Bağımlılıkları yükle
composer install

# 2. Veritabanını oluştur (opsiyonel — container.php migrasyonları otomatik çalışır)
php db_init.php

# 3. WAMP/XAMPP ile çalıştır
# Document Root: /public veya root .htaccess üzerinden yönlendirme
```

### İlk Admin Kullanıcısı

```php
// db_init.php veya doğrudan SQLite'a:
INSERT INTO admin_users (username, password_hash, email)
VALUES ('admin', '<password_hash($sifre)>', 'admin@example.com');
```

---

## Notlar

- **Bülten e-posta gönderimi** PHP `mail()` fonksiyonunu kullanır. Canlı ortamda `php.ini`'de SMTP ayarlarının yapılması gerekir.
- **SQLite veritabanı** `public/` dizininin dışında tutulur — web üzerinden erişilemez.
- **Yüklenen görseller** `public/uploads/{hero,choose,logos,services,products,blogs,testimonials,pages}/` altında saklanır.
- **Twig cache** kapalıdır (`'cache' => false`). Canlı ortamda `tmp/cache` yolu ile açılabilir.
