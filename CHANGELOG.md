# Değişiklik Günlüğü

Bu projedeki tüm önemli değişiklikler bu dosyada belgelenir.

Biçim [Keep a Changelog](https://keepachangelog.com/tr-TR/1.1.0/) esas alınır ve proje
[Semantik Sürümleme](https://semver.org/lang/tr/) kullanır.

## [Yayınlanmamış]

## [0.1.0] - 2026-12-09

### Eklendi
- Çekirdek altyapı: tek giriş noktası (`public/index.php`), küçük yönlendirici (router), istek/yanıt nesneleri, PHP şablonları, hata günlüğü (`storage/logs`, sağlık verisi yazılmaz).
- Veritabanı: PDO (hazırlanmış ifadeler, `utf8mb4`, UTC) ve sıralı SQL geçiş sistemi (`database/migrations/0001_init.sql`: `users`, `devices`, `settings`).
- **Kurulum sihirbazı (F37)**: ortam kontrolü, veritabanı bağlantısı + geçişler, uygulama adresi/dil/saat dilimi, kullanıcı (şifre + PIN), e-posta (mail()/SMTP + test e-postası), VAPID anahtarları, cron satırı + web-cron adresi, `config/config.php` yazımı ve `config/install.lock` ile kilitleme.
- **Şifre + PIN girişi (F30)**: yeni cihazda e-posta + şifre, hatırlanan cihazda 4 haneli PIN (tuş takımı), "PIN'i unuttum · şifreyle gir", kademeli bekleme (5. hatadan itibaren), 10 hatalı PIN'de şifre zorunlu, 15 dk hareketsizlikte otomatik kilit, "Kilitle" ve "Çıkış yap".
- Hatırlanan cihaz: 365 günlük rastgele token, veritabanında yalnızca SHA-256 özeti.
- Güvenlik: CSRF koruması, CSP (yalnızca kendi kaynakları, satır içi kod yok), HSTS, `X-Frame-Options`, `Referrer-Policy: no-referrer`, `Cache-Control: no-store`, güvenli oturum çerezleri, ayrı oturum klasörü, Argon2id.
- `.htaccess`: HTTPS yönlendirmesi, `public/` dışındaki klasörlere erişim engeli, alan adı kökü `public/` yapılamayan hostingler için kök yönlendirme.
- Cron girişi (`cron/run.php`) ve token'lı web-cron adresi (`/cron/run`); zamanlanmış işler v0.6.0'da eklenecek.
- Poppins yazı tipi yerel olarak (OFL), arayüz stilleri (`app.css`), satır içi SVG ikonlar.
- TR/EN/DE dil dosyalarında giriş, sihirbaz ve hata metinleri.
- PHPMailer 7.5 bağımlılığı.
- PHPUnit testleri: bekleme kuralları, router, geçişler, dil dosyası tutarlılığı, CSRF, şifre/PIN, güvenlik başlıkları, VAPID ve gerçek veritabanında giriş/PIN/kilit akışı. CI'a MySQL servisi ve `composer audit` eklendi.

### Notlar
- Bugün ekranı henüz yok; giriş sonrası geçici bir karşılama sayfası görünür (v0.2.0).
- Hatırlanan cihazların listelenip iptal edildiği ekran, Ayarlar ekranıyla birlikte gelecek.

## [0.0.0] - 2026-12-09

### Eklendi
- Depo iskeleti ve klasör yapısı (SPEC §6.3).
- `.gitignore`, `.gitattributes` (LF satır sonları, release zip hariç tutmaları).
- `composer.json` (PHP ≥ 8.2, PSR-4 `App\` otomatik yükleme, PHPUnit), `phpunit.xml.dist`.
- `config/config.example.php` — yalnızca yer tutucular.
- Tasarım değişkenleri: `public/assets/css/tokens.css` (açık/koyu tema, otomatik + elle seçim).
- Dil dosyası iskeleti: `lang/tr.json`, `lang/en.json`, `lang/de.json`.
- PWA manifest (`public/manifest.webmanifest`) ve hazır uygulama simgeleri (`public/assets/icons/`).
- BKroboTech marka logosu (`public/assets/brand/`).
- CI iskeleti (`.github/workflows/ci.yml`): composer doğrulama, PHP sözdizimi, JSON doğrulama, testler, gitleaks gizli bilgi taraması.
- `README.md` taslağı, `CLAUDE.md`, `docs/SPEC.md` (proje planı), `VERSION`.

[Yayınlanmamış]: https://github.com/BKroboTech/BKtiroid/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.0.0...v0.1.0
[0.0.0]: https://github.com/BKroboTech/BKtiroid/releases/tag/v0.0.0
