<?php
/**
 * Mikrop Bilgisayar - SQLite Database Seeder & Initializer
 */

$dbPath = __DIR__ . '/mikrop_bilgisayar.db';
echo "Veri tabanı başlatılıyor: $dbPath...\n";

try {
    $pdo = new PDO("sqlite:$dbPath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // 1. Tabloların oluşturulması
    $pdo->exec("
    -- 1. Genel Site Ayarları
    CREATE TABLE IF NOT EXISTS settings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        key TEXT UNIQUE NOT NULL,
        value TEXT,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    -- 2. Kurumsal Sayfalar
    CREATE TABLE IF NOT EXISTS pages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        slug TEXT UNIQUE NOT NULL,
        content TEXT NOT NULL,
        is_active INTEGER DEFAULT 1,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    -- 3. Hizmetler Kategorileri
    CREATE TABLE IF NOT EXISTS service_categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        slug TEXT UNIQUE NOT NULL,
        description TEXT
    );

    -- 4. Sunulan Hizmetler/Çözümler
    CREATE TABLE IF NOT EXISTS services (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        category_id INTEGER,
        title TEXT NOT NULL,
        slug TEXT UNIQUE NOT NULL,
        brief_description TEXT,
        content TEXT NOT NULL,
        image_url TEXT,
        is_featured INTEGER DEFAULT 0,
        is_active INTEGER DEFAULT 1,
        FOREIGN KEY(category_id) REFERENCES service_categories(id) ON DELETE SET NULL
    );

    -- 5. Ürünler veya Bayilikler
    CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        slug TEXT UNIQUE NOT NULL,
        brand TEXT,
        short_description TEXT,
        long_description TEXT,
        product_url TEXT,
        image_url TEXT,
        is_active INTEGER DEFAULT 1
    );

    -- 6. Referanslar / İş Ortakları
    CREATE TABLE IF NOT EXISTS references_partners (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        company_name TEXT NOT NULL,
        logo_url TEXT NOT NULL,
        project_description TEXT,
        type TEXT CHECK(type IN ('reference', 'partner')) NOT NULL,
        is_active INTEGER DEFAULT 1
    );

    -- 7. Blog / Duyurular
    CREATE TABLE IF NOT EXISTS blog_posts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        slug TEXT UNIQUE NOT NULL,
        summary TEXT,
        content TEXT NOT NULL,
        image_url TEXT,
        view_count INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        is_active INTEGER DEFAULT 1
    );

    -- 8. İletişim Formu Mesajları
    CREATE TABLE IF NOT EXISTS contact_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        full_name TEXT NOT NULL,
        email TEXT NOT NULL,
        phone TEXT,
        subject TEXT NOT NULL,
        message TEXT NOT NULL,
        is_read INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    -- 9. Yönetici Kullanıcılar
    CREATE TABLE IF NOT EXISTS admin_users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        password_hash TEXT NOT NULL,
        email TEXT UNIQUE NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    ");

    echo "Tablolar başarıyla oluşturuldu.\n";

    // 2. Ayarlar (Settings) Seeding
    $settings = [
        'site_title' => 'Mikrop Bilgisayar | Kurumsal Bilişim ve Teknoloji Çözümleri',
        'site_description' => 'Mikrop Bilgisayar, kurumsal firmalara sunucu, lisans, siber güvenlik, bulut çözümleri ve 7/24 teknik destek hizmetleri sunan öncü bilişim şirketidir.',
        'site_keywords' => 'mikrop bilgisayar, kurumsal bilişim, siber güvenlik, bulut çözümleri, teknik destek, sunucu kurulumu, veeam yedekleme, fortinet firewall',
        'company_name' => 'Mikrop Bilgisayar Danışmanlık ve Bilişim Hizmetleri San. Tic. Ltd. Şti.',
        'phone' => '+90 (212) 365 47 89',
        'email' => 'info@mikropbilgisayar.com.tr',
        'address' => 'Büyükdere Caddesi, No:123, Kat:4, Şişli, İstanbul / Türkiye',
        'maps_link' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3007.4109724127027!2d28.985671312389146!3d41.0709425150993!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x14cab65d4b53787d%3A0xe54d31481b9e846c!2sB%C3%BCy%C3%BCkdere%20Cd.%2C%20%C4%B0stanbul!5e0!3m2!1str!2str!4v1716383681234!5m2!1str!2str',
        'facebook' => 'https://facebook.com/mikropbilgisayar',
        'twitter' => 'https://twitter.com/mikropbilgisayar',
        'instagram' => 'https://instagram.com/mikropbilgisayar',
        'linkedin' => 'https://linkedin.com/company/mikropbilgisayar',
        'working_hours' => 'Pzt - Cmt (09:00 - 18:00)',
        'show_hero' => '1',
        'hero_title' => '',
        'hero_subtitle' => '',
        'show_features' => '1',
        'show_about' => '1',
        'show_gallery' => '1',
        'show_choose' => '1',
        'show_counter' => '1'
    ];

    $stmt = $pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (:key, :value)");
    foreach ($settings as $key => $value) {
        $stmt->execute([':key' => $key, ':value' => $value]);
    }
    echo "Ayarlar tablosu seed edildi.\n";

    // 3. Kurumsal Sayfalar (Pages) Seeding
    $pages = [
        [
            'title' => 'Hakkımızda',
            'slug' => 'hakkimizda',
            'content' => '<h3>Biz Kimiz?</h3><p>Mikrop Bilgisayar, 2010 yılında kurulmuş olup, Türkiye\'nin önde gelen kurumsal teknoloji entegratörlerinden biridir. Amacımız, müşterilerimize iş sürekliliği, siber güvenlik, bulut teknolojileri ve altyapı yönetimi konularında en yeni ve en kararlı çözümleri sunmaktır.</p><p>Alanında uzman sertifikalı mühendis kadromuzla, işletmelerin dijital dönüşüm yolculuklarında yanlarında yer alıyor, teknolojiyi karmaşık bir süreç olmaktan çıkarıp iş süreçlerine değer katan verimli bir araç haline getiriyoruz.</p><h4>Değerlerimiz</h4><ul><li><strong>Güvenilirlik:</strong> İş ortaklarımızın verilerini ve iş süreçlerini güvence altına alıyoruz.</li><li><strong>Yenilikçilik:</strong> Teknolojik gelişmeleri yakından takip ederek en güncel çözümleri sunuyoruz.</li><li><strong>Müşteri Odaklılık:</strong> Her işletmenin ihtiyacına özel terzi usulü çözümler üretiyoruz.</li></ul>'
        ],
        [
            'title' => 'Misyon & Vizyon',
            'slug' => 'misyon-vizyon',
            'content' => '<h3>Misyonumuz</h3><p>Teknolojinin sunduğu tüm olanakları müşterilerimizin iş süreçlerine entegre ederek, onların rekabet güçlerini artırmak, iş sürekliliklerini garanti altına almak ve verimliliklerini maksimum düzeye ulaştırmaktır.</p><h3>Vizyonumuz</h3><p>Yüksek mühendislik kalitemiz ve güvenilir teknoloji ortaklıklarımızla, Türkiye\'de ve bölgesel pazarda kurumsal bilişim dendiğinde akla gelen ilk marka olmak, dijital dönüşümün güvenli lideri haline gelmektir.</p>'
        ],
        [
            'title' => 'KVKK Politikası',
            'slug' => 'kvkk',
            'content' => '<h3>Kişisel Verilerin Korunması Kanunu (KVKK) Aydınlatma Metni</h3><p>Mikrop Bilgisayar olarak, kişisel verilerinizin güvenliğine ve gizliliğine büyük önem veriyoruz. 6698 sayılı Kişisel Verilerin Korunması Kanunu kapsamında, veri sorumlusu sıfatıyla, sizleri aydınlatmak amacıyla bu metni hazırladık.</p><p>Kişisel verileriniz, şirketimiz tarafından sunulan hizmetlerden faydalanabilmeniz, iş geliştirme ve analiz süreçleri, faturalandırma ve müşteri ilişkileri yönetimi amacıyla işlenebilmektedir. Detaylı bilgi ve haklarınız için info@mikropbilgisayar.com.tr adresine başvurabilirsiniz.</p>'
        ],
        [
            'title' => 'Çerez Politikası',
            'slug' => 'cerez-politikasi',
            'content' => '<h3>Çerez (Cookie) Politikası</h3><p>Web sitemizi ziyaret ettiğinizde, deneyiminizi geliştirmek, site trafiğini analiz etmek ve daha iyi bir hizmet sunabilmek adına çerezler kullanmaktayız. Çerezler, tarayıcınız aracılığıyla cihazınıza kaydedilen küçük metin dosyalarıdır.</p><p>Tarayıcınızın ayarlarından çerez tercihlerinizi değiştirebilir, çerezleri tamamen engelleyebilir veya silebilirsiniz. Ancak bazı çerezlerin engellenmesi durumunda sitemizin bazı fonksiyonları düzgün çalışmayabilir.</p>'
        ]
    ];

    $stmt = $pdo->prepare("INSERT OR REPLACE INTO pages (title, slug, content, is_active) VALUES (:title, :slug, :content, 1)");
    foreach ($pages as $p) {
        $stmt->execute([':title' => $p['title'], ':slug' => $p['slug'], ':content' => $p['content']]);
    }
    echo "Sayfalar tablosu seed edildi.\n";

    // 4. Hizmet Kategorileri (Service Categories) Seeding
    $categories = [
        ['id' => 1, 'name' => 'Siber Güvenlik', 'slug' => 'siber-guvenlik', 'description' => 'İşletmenizin dijital varlıklarını korumaya yönelik uçtan uca siber güvenlik çözümleri.'],
        ['id' => 2, 'name' => 'Bulut ve Sanallaştırma', 'slug' => 'bulut-ve-sanallastirma', 'description' => 'Modern, ölçeklenebilir ve yüksek performanslı bulut altyapıları.'],
        ['id' => 3, 'name' => 'Sistem ve Altyapı Entegrasyonu', 'slug' => 'sistem-ve-altyapi', 'description' => 'Sunucu, depolama ve ağ altyapılarınızın anahtar teslim kurulumu ve optimizasyonu.'],
        ['id' => 4, 'name' => 'Destek ve Yönetilen Hizmetler', 'slug' => 'destek-ve-yonetilen-hizmetler', 'description' => '7/24 kesintisiz teknik destek, sistem izleme (monitoring) ve SLA hizmetleri.']
    ];

    $stmt = $pdo->prepare("INSERT OR REPLACE INTO service_categories (id, name, slug, description) VALUES (:id, :name, :slug, :description)");
    foreach ($categories as $cat) {
        $stmt->execute([':id' => $cat['id'], ':name' => $cat['name'], ':slug' => $cat['slug'], ':description' => $cat['description']]);
    }
    echo "Hizmet kategorileri seed edildi.\n";

    // 5. Hizmetler (Services) Seeding
    $services = [
        [
            'category_id' => 1,
            'title' => 'Yönetilen Firewall ve Ağ Güvenliği',
            'slug' => 'yonetilen-firewall-ve-ag-guvenligi',
            'brief_description' => 'İşletmenizin internet trafiğini Fortinet UTM çözümleriyle analiz ediyor ve tehditleri kapıda durduruyoruz.',
            'content' => '<p>Siber saldırıların karmaşıklaştığı günümüzde sadece bir antivirüs programı kullanmak yeterli değildir. Mikrop Bilgisayar olarak, ağ sınırınızı korumak amacıyla Next-Generation Firewall (NGFW) cihazlarının kurulumu, kurallarının yapılandırılması, web filtreleme, IPS/IDS (Saldırı Engelleme/Tespit), VPN erişimleri ve düzenli raporlama hizmetlerini uçtan uca sunuyoruz.</p><p>Sertifikalı siber güvenlik uzmanlarımız ile ağınızı 7/24 izliyor, sızma girişimlerini anında engelliyoruz.</p>',
            'image_url' => 'assets/img/secure.svg',
            'is_featured' => 1
        ],
        [
            'category_id' => 1,
            'title' => 'Sızma Testi ve Güvenlik Analizi (Pentest)',
            'slug' => 'sizma-testi-ve-guvenlik-analizi',
            'brief_description' => 'Sistemlerinizdeki güvenlik açıklarını kötü niyetli hackerlardan önce biz tespit ediyor ve kapatıyoruz.',
            'content' => '<p>Bilgi sistemlerinizin güvenliğini test etmenin en iyi yolu, kontrollü bir saldırı gerçekleştirmektir. Pentest hizmetimiz kapsamında web uygulamalarınız, iç ve dış ağ altyapınız, aktif cihazlarınız ve sunucularınız detaylı taramalardan geçirilir. Bulunan kritik açıklar raporlanır ve çözüm önerileri ile birlikte sistem yöneticilerinize sunulur.</p>',
            'image_url' => 'assets/img/secure.svg',
            'is_featured' => 0
        ],
        [
            'category_id' => 2,
            'title' => 'Microsoft 365 & Bulut Göç Hizmetleri',
            'slug' => 'microsoft-365-ve-bulut-gocu',
            'brief_description' => 'E-posta ve kurumsal verilerinizi iş kaybı olmadan buluta güvenle taşıyoruz.',
            'content' => '<p>Şirket içi sunucu maliyetlerinizi ortadan kaldırarak Microsoft 365 ve Azure bulut platformlarına geçişinizi sağlıyoruz. Eski Exchange sunucularından, IMAP/POP3 altyapılarından Microsoft 365 Exchange Online sistemine veri kaybı yaşamadan, e-posta kesintisi olmadan geçiş yapıyoruz. Teams, OneDrive ve SharePoint kurulumları ile uzaktan çalışmayı güvenli ve verimli kılıyoruz.</p>',
            'image_url' => 'assets/img/tab.svg',
            'is_featured' => 1
        ],
        [
            'category_id' => 3,
            'title' => 'Kurumsal Sunucu ve Veri Depolama Kurulumu',
            'slug' => 'kurumsal-sunucu-ve-veri-depolama',
            'brief_description' => 'Dell ve HPE sunucu mimarileri üzerine sanallaştırma katmanlarını (VMware/Hyper-V) kurarak esnek ve güçlü altyapılar tasarlıyoruz.',
            'content' => '<p>İşletmenizin veri işleme ve depolama ihtiyaçlarına özel yüksek erişilebilirlikli (High Availability - HA) sunucu ve Storage çözümleri kuruyoruz. Active Directory kurulumu, dosya sunucusu yetkilendirmeleri (File Server), grup politikaları (GPO) yapılandırması ve veri depolama sistemleri (SAN/NAS) entegrasyonu ile merkezi bir bilişim altyapısı kuruyoruz.</p>',
            'image_url' => 'assets/img/laptop.svg',
            'is_featured' => 1
        ],
        [
            'category_id' => 4,
            'title' => '7/24 Kesintisiz Teknik Destek ve SLA',
            'slug' => 'kesintisiz-teknik-destek-ve-sla',
            'brief_description' => 'Bilişim sistemlerinizde oluşacak arızalara sözleşmeli reaksiyon süreleri dahilinde anında müdahale ediyoruz.',
            'content' => '<p>Mikrop Bilgisayar Teknik Destek Sözleşmesi (SLA) ile sisteminizde yaşanabilecek aksaklıklara uzaktan veya yerinde müdahale garantisi veriyoruz. Telefon desteği, uzak masaüstü bağlantısı ve yerinde mühendis desteği ile BT sorunlarınızı minimum sürede çözüyoruz. Düzenli bakım ziyaretlerimiz ile sisteminizin sağlığını koruyoruz.</p>',
            'image_url' => 'assets/img/recovery.svg',
            'is_featured' => 1
        ]
    ];

    $stmt = $pdo->prepare("INSERT OR REPLACE INTO services (category_id, title, slug, brief_description, content, image_url, is_featured, is_active) VALUES (:category_id, :title, :slug, :brief_description, :content, :image_url, :is_featured, 1)");
    foreach ($services as $srv) {
        $stmt->execute([
            ':category_id' => $srv['category_id'],
            ':title' => $srv['title'],
            ':slug' => $srv['slug'],
            ':brief_description' => $srv['brief_description'],
            ':content' => $srv['content'],
            ':image_url' => $srv['image_url'],
            ':is_featured' => $srv['is_featured']
        ]);
    }
    echo "Hizmetler tablosu seed edildi.\n";

    // 6. Ürünler (Products) Seeding
    $products = [
        [
            'name' => 'Fortinet FortiGate 60F NGFW',
            'slug' => 'fortigate-60f',
            'brand' => 'Fortinet',
            'short_description' => 'Küçük ve orta ölçekli işletmeler için yüksek performanslı, yapay zeka destekli siber güvenlik duvarı.',
            'long_description' => '<p>FortiGate 60F serisi, kurumsal şubeler ve orta ölçekli işletmeler için masaüstü form faktöründe mükemmel bir Güvenlik Duvarı ve SD-WAN çözümü sunar. Tehdit koruması performansı ve çok düşük gecikme süreleri ile siber tehditlere karşı tam koruma sağlar.</p><ul><li>SSL Denetleme Performansı: 750 Mbps</li><li>Güvenlik Duvarı Aktarım Hızı: 10 Gbps</li><li>IPS Performansı: 1.4 Gbps</li></ul>',
            'product_url' => 'https://www.fortinet.com/products/next-generation-firewall',
            'image_url' => 'assets/img/01.jpg'
        ],
        [
            'name' => 'Veeam Backup & Replication v12',
            'slug' => 'veeam-backup-replication-v12',
            'brand' => 'Veeam',
            'short_description' => 'Sanal, fiziksel ve bulut iş yükleri için endüstri standardı yedekleme, kurtarma ve veri güvenliği yazılımı.',
            'long_description' => '<p>Veeam Backup & Replication, tüm iş yükleriniz için basit, esnek ve güvenilir bir veri koruma çözümüdür. Fidye yazılımlarına karşı korumalı (immutable) yedekleme seçenekleri ve anında VM kurtarma özellikleri ile iş sürekliliğinizi en üst düzeye çıkarır.</p>',
            'product_url' => 'https://www.veeam.com/vm-backup-recovery-replication-software.html',
            'image_url' => 'assets/img/02.jpg'
        ],
        [
            'name' => 'Microsoft Windows Server 2022 Standard',
            'slug' => 'windows-server-2022-standard',
            'brand' => 'Microsoft',
            'short_description' => 'Güvenli hibrit yetenekler, gelişmiş güvenlik katmanları ve modern uygulama platformu sunan sunucu işletim sistemi.',
            'long_description' => '<p>Windows Server 2022, kurum içi altyapıları Azure hizmetleriyle bağlayan gelişmiş çok katmanlı güvenlik ve hibrit yetenekler sunar. Donanım tabanlı şifreleme ve güvenli bağlantı protokolleri ile verilerinizi en üst düzeyde korur.</p>',
            'product_url' => 'https://www.microsoft.com/en-us/windows-server',
            'image_url' => 'assets/img/03.jpg'
        ],
        [
            'name' => 'HPE ProLiant DL380 Gen10 Server',
            'slug' => 'hpe-proliant-dl380-gen10',
            'brand' => 'HPE',
            'short_description' => 'Güvenli, esnek ve dünya standartlarında performans sunan çift soketli 2U raf tipi sunucu çözümü.',
            'long_description' => '<p>HPE ProLiant DL380 Gen10 sunucu, en son güvenlik, performans ve genişletilebilirlik özelliklerini sunar. Kapsamlı garanti paketiyle desteklenen bu sunucu, her türlü BT altyapısı ve iş yükü için mükemmel bir tercihtir.</p>',
            'product_url' => 'https://www.hpe.com/us/en/servers/proliant-servers.html',
            'image_url' => 'assets/img/04.jpg'
        ]
    ];

    $stmt = $pdo->prepare("INSERT OR REPLACE INTO products (name, slug, brand, short_description, long_description, product_url, image_url, is_active) VALUES (:name, :slug, :brand, :short_description, :long_description, :product_url, :image_url, 1)");
    foreach ($products as $prd) {
        $stmt->execute([
            ':name' => $prd['name'],
            ':slug' => $prd['slug'],
            ':brand' => $prd['brand'],
            ':short_description' => $prd['short_description'],
            ':long_description' => $prd['long_description'],
            ':product_url' => $prd['product_url'],
            ':image_url' => $prd['image_url']
        ]);
    }
    echo "Ürünler tablosu seed edildi.\n";

    // 7. Referanslar ve İş Ortakları Seeding
    $partners = [
        ['company_name' => 'Microsoft', 'logo_url' => 'assets/img/01_1.png', 'project_description' => 'Altın Çözüm Ortağı', 'type' => 'partner'],
        ['company_name' => 'Veeam', 'logo_url' => 'assets/img/02_1.png', 'project_description' => 'Gümüş Bulut ve Yedekleme Sağlayıcısı', 'type' => 'partner'],
        ['company_name' => 'Fortinet', 'logo_url' => 'assets/img/03.png', 'project_description' => 'Kayıtlı İş Ortağı ve Entegratör', 'type' => 'partner'],
        ['company_name' => 'Cisco Systems', 'logo_url' => 'assets/img/04.png', 'project_description' => 'Sertifikalı Ağ Entegratörü', 'type' => 'partner'],
        ['company_name' => 'HP Enterprise', 'logo_url' => 'assets/img/05.png', 'project_description' => 'Sunucu ve Veri Depolama İş Ortağı', 'type' => 'partner'],
        ['company_name' => 'Dell Technologies', 'logo_url' => 'assets/img/06.png', 'project_description' => 'Çözüm Ortağı', 'type' => 'partner'],

        // Referanslar
        ['company_name' => 'Mega Lojistik A.Ş.', 'logo_url' => 'assets/img/01_1.png', 'project_description' => '50 Kullanıcılı Microsoft 365 Göçü ve FortiGate Firewall Kurulumu', 'type' => 'reference'],
        ['company_name' => 'Akdeniz Tekstil Ticaret', 'logo_url' => 'assets/img/02_1.png', 'project_description' => 'VMware Sanallaştırma ve Veeam Yedekleme Altyapısının Kurulması', 'type' => 'reference'],
        ['company_name' => 'Vatan İnşaat Grubu', 'logo_url' => 'assets/img/03.png', 'project_description' => 'Merkez ve 5 Şantiye Arasında Güvenli IPsec VPN Ağının Kurulması', 'type' => 'reference']
    ];

    $stmt = $pdo->prepare("INSERT OR REPLACE INTO references_partners (company_name, logo_url, project_description, type, is_active) VALUES (:company_name, :logo_url, :project_description, :type, 1)");
    foreach ($partners as $part) {
        $stmt->execute([
            ':company_name' => $part['company_name'],
            ':logo_url' => $part['logo_url'],
            ':project_description' => $part['project_description'],
            ':type' => $part['type']
        ]);
    }
    echo "Referanslar ve Ortaklar seed edildi.\n";

    // 8. Blog Yazıları Seeding
    $blogs = [
        [
            'title' => 'Fidye Yazılımlarından (Ransomware) Korunmanın 5 Kritik Adımı',
            'slug' => 'fidye-yazilimlarindan-korunmanin-5-kritik-adimi',
            'summary' => 'Fidye yazılımları, günümüzde işletmeleri tehdit eden en büyük siber tehlikelerden biridir. Verilerinizi güvence altına alacak 5 temel stratejiyi paylaşıyoruz.',
            'content' => '<p>Fidye yazılımları (Ransomware), sisteminize sızarak verilerinizi şifreleyen ve sizden bu şifreyi çözmek için fidye talep eden kötü amaçlı yazılımlardır. Şirketinizin veri güvenliğini korumak için şu 5 adımı mutlaka uygulamanız gerekir:</p><ol><li><strong>Çevrimdışı / Değiştirilemez (Immutable) Yedekler Alın:</strong> Veeam gibi sistemler kullanarak yedeklerinizin silinemez veya değiştirilemez olduğundan emin olun.</li><li><strong>Çalışanlarınızı Eğitin:</strong> Siber saldırıların çoğu oltalama (phishing) e-postaları ile başlar. Çalışanlara e-posta güvenliği eğitimleri verin.</li><li><strong>Sistemlerinizi Güncel Tutun:</strong> İşletim sistemleri ve uygulamalardaki açıkları kapatmak için güvenlik yamalarını geciktirmeden yükleyin.</li><li><strong>Çok Faktörlü Kimlik Doğrulama (MFA) Kullanın:</strong> Uzak masaüstü (RDP) veya VPN bağlantılarında MFA kullanımını zorunlu tutun.</li><li><strong>Güvenlik Duvarı Kurallarını Sıkılaştırın:</strong> Dışarıdan gelen kontrolsüz erişim portlarını kapatın ve ağ trafiğini analiz edin.</li></ol>',
            'image_url' => 'assets/img/01_7.jpg'
        ],
        [
            'title' => 'Neden Şirket İçi Sunucu Yerine Bulut E-Posta Tercih Etmelisiniz?',
            'slug' => 'neden-bulut-e-posta-tercih-etmelisiniz',
            'summary' => 'Kendi bünyenizde Exchange Server barındırmak yerine Microsoft 365 veya Google Workspace gibi bulut servislerine geçmenin avantajlarını ele alıyoruz.',
            'content' => '<p>Birçok KOBİ ve kurumsal firma, e-posta altyapılarını kendi bünyelerinde barındırmanın (On-Premises Exchange) daha güvenli veya ucuz olduğunu düşünebilir. Ancak bulut e-posta altyapısına geçiş yapmak hem maliyet hem de kesintisizlik açısından büyük faydalar sağlar:</p><ul><li><strong>Yüksek Erişilebilirlik (Uptime):</strong> Bulut sağlayıcıları %99.9 kesintisizlik garantisi sunar. Elektrik, internet veya donanım arızası e-postalarınıza erişimi engellemez.</li><li><strong>Sıfır Donanım ve Bakım Maliyeti:</strong> Sunucu donanımı satın alma, lisans güncelleme ve elektrik tüketim maliyetleri ortadan kalkar.</li><li><strong>Gelişmiş Spam ve Virüs Koruması:</strong> Bulut tabanlı güvenlik filtreleri, istenmeyen e-postaları kullanıcılara ulaşmadan engeller.</li></ul>',
            'image_url' => 'assets/img/02_5.jpg'
        ],
        [
            'title' => 'BT Altyapısında Yedekleme ve Kurtarma Planı Nasıl Hazırlanır?',
            'slug' => 'yedekleme-ve-kurtarma-plani-hazirlama',
            'summary' => 'Olası bir felaket veya veri kaybı anında işinizin durmaması için 3-2-1 yedekleme kuralını ve kurtarma planı (Disaster Recovery) adımlarını uygulayın.',
            'content' => '<p>İşletmenizin en değerli varlığı verileridir. Bir yangın, sel, hırsızlık veya donanım arızasında verilerinizi kaybetmemek için mutlaka bir "Felaket Kurtarma Planı" (Disaster Recovery Plan) oluşturulmalıdır. Bu noktada en yaygın kabul gören kural <strong>3-2-1 yedekleme kuralıdır</strong>:</p><p>- Verilerinizin en az <strong>3</strong> kopyasını bulundurun.<br>- Bu yedekleri en az <strong>2</strong> farklı medya tipinde saklayın (Örn: Yerel NAS cihazı ve harici disk).<br>- Yedek kopyalarından en az <strong>1</strong> tanesini şirket dışında veya bulutta (Offsite) depolayın.</p><p>Ayrıca sadece yedekleme yapmak yetmez; yedeklerinizin geri dönebilirliğini (restore test) belirli periyotlarla test etmeniz hayati önem taşır.</p>',
            'image_url' => 'assets/img/03_3.jpg'
        ]
    ];

    $stmt = $pdo->prepare("INSERT OR REPLACE INTO blog_posts (title, slug, summary, content, image_url, view_count, is_active) VALUES (:title, :slug, :summary, :content, :image_url, 0, 1)");
    foreach ($blogs as $b) {
        $stmt->execute([
            ':title' => $b['title'],
            ':slug' => $b['slug'],
            ':summary' => $b['summary'],
            ':content' => $b['content'],
            ':image_url' => $b['image_url']
        ]);
    }
    echo "Blog tablosu seed edildi.\n";

    // 9. Yönetici Kullanıcı (Admin User) Seeding
    // Varsayılan Kullanıcı: admin / Şifre: admin123
    $username = 'admin';
    $password = 'admin123';
    $email = 'admin@mikropbilgisayar.com.tr';
    $hash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("INSERT OR REPLACE INTO admin_users (username, password_hash, email) VALUES (:username, :password_hash, :email)");
    $stmt->execute([
        ':username' => $username,
        ':password_hash' => $hash,
        ':email' => $email
    ]);

    echo "Yönetici kullanıcısı oluşturuldu.\n";
    echo "Kullanıcı Adı: $username\n";
    echo "Şifre: $password (Lütfen ilk girişte değiştirin!)\n";
    echo "\nVeri tabanı başlatma ve seed işlemleri başarıyla tamamlandı!\n";

} catch (PDOException $e) {
    die("HATA: " . $e->getMessage() . "\n");
}
