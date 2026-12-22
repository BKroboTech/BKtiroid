# CLAUDE.md — BKtiroid

**BKtiroid · Tiroid Takip Defteri — by BKroboTech.** Geliştirici: Bahadır KONDUR.
Tek doğruluk kaynağı: **[docs/SPEC.md](docs/SPEC.md)**. Bir konu orada yoksa varsayım yapma, geliştiriciye sor.
Değişiklikler önce SPEC'e işlenir, sonra koda yansıtılır.

## Proje özeti
- Total tiroidektomi sonrası levotiroksin kullanan **tek kişi** için kişisel PWA: doz kaydı, hatırlatma,
  takvim, tahliller, kutu/tedarik, doktor sayfası, PDF ve süreli paylaşım linki (F01–F37, SPEC §3).
- **Sadece tiroid ilacı.** Belirti takibi, vitaminler, Docker, PDF'ten tahlil okuma, çoklu kullanıcı v1.0 kapsamı **dışında** (SPEC §2.2).
- Self-hosted, açık kaynak hedefli; merkezi hizmet yok. Depo private ama "herkese açıkmış gibi" çalışılır.
- Diller: TR (varsayılan), EN, DE.

## Teknoloji
- Sade **PHP 8.2+**, framework yok; tek giriş `public/index.php`. **MySQL/MariaDB**, PDO + hazırlanmış ifadeler, `utf8mb4`.
- Sunucuda üretilen HTML + sade JS (ES modülleri), build adımı yok. Grafikler sunucu tarafı SVG; dompdf, minishlink/web-push, PHPMailer.
- Hedef: paylaşımlı hosting (DirectAdmin) — **SSH/Composer/Node yok**, `vendor/` CI'da kurulup yüklenir. Cron en sık 15 dk.
- Zaman damgaları UTC; "gün" hesapları kullanıcının saat dilimindeki yerel tarihe göre (varsayılan `Europe/Istanbul`).

## Klasörler (SPEC §6.3)
`public/` web kökü (assets: css, js, fonts, icons, brand, vendor) · `app/` (Controllers, Services, Repositories, Views, Support)
· `lang/` · `data/` · `database/migrations/` · `cron/run.php` · `install/` · `storage/` (web'den erişilemez, git-ignored)
· `config/config.example.php` · `docs/` · `.github/workflows/` · `tests/`.

## Çalışma kuralları (SPEC §16)
1. Belirsizlikte, geri alınması zor veya kapsamı değiştiren kararlarda **önce sor**.
2. **Kapsamı genişletme**; yeni fikirleri "öneri" olarak not et.
3. **Küçük, anlamlı commit'ler**, Conventional Commits, mümkünse özellik no. ile: `feat(F03): çift doz uyarısı`. Ayrıntılar: [docs/GIT_WORKFLOW.md](docs/GIT_WORKFLOW.md).
4. **Gizli bilgi yok** (tek istisna: README ve `SECURITY.md`'deki resmî iletişim adresi): `config/config.php`, `.env`, şifre, FTP bilgisi, alan adı, gerçek sağlık verisi depoya girmez. Testler ve ekran görüntüleri yalnızca örnek veriyle.
5. **Arayüz metinleri yalnızca `lang/*.json`**; kodda düz kullanıcı metni bırakma. Eksik anahtar → TR'ye düş + log.
6. **Renk/ölçü yalnızca `public/assets/css/tokens.css` değişkenleriyle.** Turuncu üstünde beyaz yazı yok (`--on-accent`).
7. **Harici CDN / analitik / izleme yok**; fontlar (Poppins) ve kütüphaneler yerel.
8. Kod dili: tanımlayıcılar ve yorumlar **İngilizce**; tablo/kolon adları İngilizce.
9. Test: Bölüm 8 iş kuralları için **PHPUnit** (gün durumu, seri, kesinti, düzenlilik, birim dönüşümü, stok).
10. Güvenlik: CSRF, HTML-escape, CSP, `Secure/HttpOnly/SameSite=Lax` çerezler, Argon2id; token'ların yalnızca hash'i saklanır (SPEC §10).
11. **Tıbbi içerik**: uygulama asla doz önermez, tanı/yorum yapmaz.
12. Uygulama simgesi **kilitli**: `public/assets/icons/` dosyaları değiştirilmez, yeniden çizilmez. BKroboTech logosu yalnızca imza için.
13. Her kilometre taşı sonunda: CHANGELOG + `VERSION` güncel, tag, geliştiriciye özet ve test adımları; **onay alınmadan sonraki taşa geçilmez** (SPEC §15).

## Yerel geliştirme
- Bağımlılıklar: `composer install` (Laragon'da zip eklentisi kapalıysa `php -d extension=zip composer.phar install`).
- Testler: `vendor/bin/phpunit` (Laragon'da yedekleme testleri için `php -d extension=zip vendor/bin/phpunit`). Entegrasyon testleri için boş bir test veritabanı: `BKT_TEST_DB_NAME=bktiroid_test` (+ `_HOST`, `_PORT`, `_USER`, `_PASS`). **Bu veritabanındaki tablolar silinir.**
- Sunucu: `php -S 127.0.0.1:8088 -t public` + statik dosyaları geçiren bir router; ilk açılışta `/install` sihirbazı çıkar.
- Görünümler `app/Views/` (kurulum: `install/views/`), metinler `t('anahtar')`, çıktı her zaman `e()` ile.

## Git ve sürüm
- Uzak depo: `https://github.com/BKroboTech/BKtiroid.git`. Dallar: `main` (yayındaki), `develop`, `feature/vX.Y.Z-ad`, `fix/…`, `hotfix/…`; birleşen dallar silinir (bkz. docs/GIT_WORKFLOW.md).
- SemVer, `v0.0.0`'dan başlar; sürüm tek yerde: `VERSION`. Her taşta git tag (`v0.x.0`).
- CHANGELOG: Keep a Changelog, Türkçe.

## Yol haritası (SPEC §15)
v0.0.0 iskelet ✔ · v0.1.0 router, DB, geçişler, kurulum sihirbazı, şifre+PIN, CSRF ✔ · v0.2.0 ilaç kataloğu + Bugün ekranı ✔
· v0.3.0 doz planı, takvim ✔ · v0.4.0 kutu/tedarik ✔ · v0.5.0 tahliller ✔ · v0.6.0 push/cron ✔ · v0.7.0 doktor/PDF/paylaşım ✔
· v0.8.0 yedekleme, tema ✔ · v0.9.0 dil, PWA cilası, güvenlik ✔ · v1.0.0 belgeler ve release ✔ · v1.1.0 ortak üst çubuk ✔ · v1.2.0 giriş/PIN ekranlarında dil ve tema ✔.
