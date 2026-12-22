# Değişiklik Günlüğü

Bu projedeki tüm önemli değişiklikler bu dosyada belgelenir.

Biçim [Keep a Changelog](https://keepachangelog.com/tr-TR/1.1.0/) esas alınır ve proje
[Semantik Sürümleme](https://semver.org/lang/tr/) kullanır.

## [Yayınlanmamış]

## [1.2.0] - 2026-12-22

Giriş ve PIN ekranlarında dil ve tema seçimi. Veritabanı değişikliği yok.

### Eklendi
- Giriş (e-posta + şifre) ve PIN ekranlarının sağ üstünde dil seçici (TR/EN/DE) ve üç düğmeli tema grubu (Sistem / Açık / Koyu). Seçim hemen uygulanır, doğru şifre veya PIN'den sonra hesaba kaydedilir.

### Değişti
- PIN ekranı artık her zaman koyu değil; hesabın temasıyla ve diliyle açılır.

## [1.1.2] - 2026-12-22

Veritabanı değişikliği yok.

### Düzeltildi
- iPhone'da sayfa başlığı durum çubuğunun altındaki puslu alana giriyordu; tüm uygulama sayfalarının içeriği 8 px aşağıdan başlıyor.

## [1.1.1] - 2026-12-22

Depo BKroboTech GitHub şablonuna göre düzenlendi. Uygulama kodu ve veritabanı değişmedi.

### Değişti
- README: üç dilde aynı sekiz bölüm (EN ve DE'ye Özellikler, Gizlilik, Sorumluluk notu ve Sık sorulanlar eklendi; TR'ye Sık sorulanlar),
  başlıkta `icon-512.png`, lisans satırında Poppins OFL.
- Ekran görüntüleri yeni üst çubukla yeniden alındı: 2 açık tema (Bugün, Takvim), 2 koyu tema (Tahliller, Doktor); tamamen uydurma veri.
- Kurulum paketinin adı şablona uyduruldu: `bktiroid-x.y.z.zip` (içindeki klasör `bktiroid-x.y.z/`).
- `docs/GIT_WORKFLOW*.md` (TR/EN/DE): "Yalnızca son release", "README şablonu", "README alt bölümleri", "Uygulama ikonu" bölümleri.

### Eklendi
- `.gitleaks.toml` (varsayılan kurallar + örnek yapılandırma dosyası istisnası).

## [1.1.0] - 2026-12-22

Ana sekmelerde ortak üst çubuk. Veritabanı değişikliği yok.

### Eklendi
- Ortak üst çubuk (Bugün, Takvim, Tahliller, Doktor): dil seçici (TR/EN/DE), üç düğmeli tema grubu (Sistem / Açık / Koyu) ve yazılı **Ayarlar** düğmesi. Tema sayfa yenilenmeden uygulanır ve hesaba kaydedilir; dil seçilince aynı sayfa yeni dilde açılır, saat dilimi korunur.
- `POST /settings/language` (yalnızca dil) ve tema isteğinde aynı sayfaya dönüş; dönüş adresi yalnızca site içi yollarla sınırlı.

### Değişti
- Ayarlar simgesi gerçek bir çark simgesiyle değiştirildi; eski simge güneşe benzediği için tema düğmesiyle karışıyordu.
- Sekme başlıkları üst çubuğa taşındı; Takvim'in hafta/ay/yıl seçimi ve Tahliller'in "Tahlil ekle" düğmesi üst çubuğun altında.

## [1.0.2] - 2026-12-20

### Eklendi
- `docs/GIT_WORKFLOW.md` (+ `.en.md`, `.de.md`): BKroboTech projeleri için ortak dal adı, commit, sürüm ve release notu düzeni.

### Güvenlik
- `guzzlehttp/guzzle` 7.19.1 ve `guzzlehttp/psr7` 2.13.8'e güncellendi (guzzle güvenlik duyurusu GHSA-jxpx-53gf-mvvw).

### Değişti
- CLAUDE.md: dal adlandırma ortak standarda getirildi; tek resmî iletişim adresi gizlilik kuralının bilinçli istisnası olarak yazıldı.

## [1.0.1] - 2026-12-12

Depo herkese açıldı; belgeler gerçek kurulum deneyimiyle tamamlandı.

### Eklendi
- `SECURITY.md` (TR / EN / DE): güvenlik açığı bildirimi için iletişim ve kurallar.
- README: "Kimler için?" ve "Ne kazandırır?" bölümleri (üç dilde), iletişim tablosu (info@bahadirkondur.com, GitHub Issues), rozetler.
- Kurulum rehberi: CloudLinux PHP Selector için `nd_pdo_mysql` notu, cron'u ilk günlerde log dosyasıyla doğrulama ipucu, "Destek ve iletişim" bölümü, iki yeni sorun giderme satırı.
- `composer.json`: `support` bilgileri.

### Değişti
- Kullanım rehberi ve uygulamadaki Kestirmeler adımları gerçek iPhone kurulumuna göre yeniden yazıldı: değeri **Boole** türüne çevirme, "eşittir Hayır" koşulu, ses düzeyini ayarlama, Seslendir'deki değişkeni silme.

## [1.0.0] - 2026-12-10

İlk kararlı sürüm. Geliştiricinin kendi paylaşımlı hostinginde (DirectAdmin) kurulum rehberi izlenerek kuruldu ve denendi.

### Eklendi
- Belgeler (TR / EN / DE): `docs/INSTALL*.md` kurulum rehberi (DirectAdmin, cPanel, Plesk, cron, SSL, güncelleme, sorun giderme) ve `docs/USER_GUIDE*.md` kullanım rehberi.
- README: üç dilde tanıtım ve örnek veriyle ekran görüntüleri (`docs/screenshots/`).
- `LICENSE`: MIT.
- `release.yml`: `v*` etiketinde `vendor/` dahil kurulum zip'i, SHA-256 dosyası ve CHANGELOG'dan sürüm notlarıyla GitHub Release.
- `deploy.yml`: `main` veya `v*` etiketinde, FTP sırları tanımlıysa FTPS ile yükleme; `config.php`, `install.lock` ve `storage/` asla yüklenmez.

### Değişti
- İlaç kataloğu üretici ve TİTCK prospektüslerinden kontrol edildi (10 Aralık 2026); Levotiron'a 125, 150, 175 ve 200 mcg eklendi.
- SPEC'ten geliştiricinin alan adı çıkarıldı.

### Düzeltildi
- Kurulum sihirbazı, `/install/` adreslerini engelleyen hosting güvenlik duvarlarında 403 veriyordu; adımlar `/setup/{n}` adreslerine taşındı. Kök `.htaccess` `/install` adresini de engelliyordu.
- CI, kaldırılan `public/manifest.webmanifest` dosyasını doğrulamaya çalışıyordu.
- CI gizli bilgi taraması, testteki Web Push örnek anahtarını (RFC 8291) sır sanıyordu; `.gitleaksignore` ile istisna eklendi.
- Takvim'deki "Seri" kutusunun yazısı açık temada okunmuyordu (doktor sayfası stilleri genel `.stat` sınıfını eziyordu).

## [0.9.0] - 2026-12-10

### Eklendi
- **Dil ve bölge (F35)**: Ayarlar'da TR / EN / DE ve saat dilimi seçimi (hesapta saklanır). Giriş ve PIN ekranlarında dil seçici.
- **Güvenlik ayarları**: Ayarlar › Güvenlik'te şifre değiştirme (diğer hatırlanan cihazlar unutulur), PIN değiştirme (mevcut şifreyle), hatırlanan cihazlar listesi ve tek tek unutma. Mevcut şifre denemeleri giriş ekranıyla aynı bekleme kurallarına tabi.
- **PWA cilası (F36)**:
  - Servis çalışanı statik dosyaları sürüme bağlı önbellekte tutar. Sayfalar hiçbir zaman önbelleğe alınmaz; ağ yoksa kişisel veri içermeyen "Çevrimdışısın" sayfası açılır.
  - Bağlantı koptuğunda sayfanın üstünde şerit çıkar.
  - Uygulama manifesti kullanıcının dilinde üretilir; Bugün / Takvim / Tahliller / Doktor kısayolları var.
  - Koyu temada tarayıcı çubuğu rengi.
  - Kahvaltı sayacı sayfa açıkken bitince cihazda bildirim gösterir.
- `prefers-reduced-motion` desteği.
- Depo hijyeni testi: izlenen dosyalarda özel anahtar, gerçek e-posta adresi, gizli değer ve `config.php` / `.env` taraması (CI'da çalışır).
- PHPUnit: şifre/PIN değiştirme, bekleme, cihaz unutma, log maskeleme, depo taraması.

### Değişti
- Log'a yazılan hata mesajlarından e-posta adresleri ve SQL "Duplicate entry" değerleri silinir.
- `public/manifest.webmanifest` dosyası kaldırıldı; manifest artık sunucuda üretiliyor.

## [0.8.0] - 2026-12-10

### Eklendi
- **Ayarlar › Yedekleme** ekranı.
- **Aylık e-posta yedeği (F31)**: her ayın 1'inde önceki ayın PDF raporu ve tam yedek, AES-256 şifreli ZIP olarak hesabın e-posta adresine gider. Yedek şifresi belirlenir/değiştirilir/silinir; "Şimdi gönder" düğmesi; son gönderim durumu. Sunucu şifreli ZIP desteklemiyorsa ya da şifre yoksa hiçbir şey gönderilmez.
- **Tam yedek (F32)**: tüm veriler ve belgeler tek ZIP olarak indirilir; aynı dosyadan (veya şifreli aylık yedekten, şifreyle) geri yüklenir. Geri yükleme onay ister, giriş bilgilerine, cihazlara ve paylaşım linklerine dokunmaz, tek işlemde yapılır ve hata olursa veri değişmez.
- **Güvenlik yedekleri**: geri yüklemeden ve sürüm güncellemesiyle veritabanı geçişlerinden önce otomatik alınır (`storage/backups/`), son 5 tanesi Ayarlar'dan indirilebilir.
- **Excel'e aktarma (F33)**: doz kayıtları, tahliller, kilo ve tedarikler ayrı CSV dosyaları olarak tek ZIP'te; UTF-8 BOM, dile göre ayraç, tarih ve ondalık biçimi; formül enjeksiyonuna karşı koruma.
- **Tema (F34)**: Ayarlar'da Otomatik / Açık / Koyu; seçim hesapta saklanır.
- Geçiş `0008_backup_log`; simgeler: indir, yükle, arşiv, ay.
- PHPUnit: şifreli ayar saklama, CSV hücreleri, ay aralığı; gerçek veritabanında dışa aktarma ve geri yükleme, kötü/yeni şemalı/şifreli dosyalar, güvenlik yedeklerinin budanması, CSV içeriği, aylık yedek kuralları (bir kez gönderim, 24 saat bekleme, şifresiz gönderim yok).

### Değişti
- E-posta gönderimi ek dosya destekliyor.
- Cron aylık yedeği de çalıştırır (`backups=N`).

## [0.7.0] - 2026-12-10

### Eklendi
- **Doktor sayfası (F27)**: alt menüdeki "Doktor" sekmesi. Güncel ilaç ve doz, bu dozun ve ilacın başlangıcı, doz/ilaç değişiklikleri, seçilen dönemde (30/90/180/365 gün) düzenlilik, alınan ve atlanan gün, en uzun kesinti, son tahliller (son değer, referans, grafik ve doz şeridi), kilo eğilimi, son belgeler ve yaklaşan tahlil/randevular.
- **PDF rapor (F28)**: tarih aralığı ve dil seçilerek indirilir. İlaç ve doz, değişiklikler, düzenlilik özeti, tahlil tabloları ve grafikleri, kilo, günlük doz tablosu; altbilgide "BKtiroid · by BKroboTech" ve sorumluluk notu. Renkler tasarım değişkenlerinden gelir, harici kaynak yok.
- **Süreli paylaşım linki (F29)**: 1 / 7 / 30 günlük salt okunur link (`/s/…`), PIN istemez, yalnızca Doktor görünümünü ve o görünümdeki belgeleri açar. Link bir kez gösterilir; kopyala / paylaş. Aktif linkler açılma sayısı ve son açılma zamanıyla listelenir, istendiğinde iptal edilir. Süresi dolan ya da iptal edilen link 410 sayfası gösterir.
- Geçiş `0007_share_links` (yalnızca token hash'i saklanır).
- Bağımlılık: `dompdf/dompdf`.
- PHPUnit: Doktor özeti, rapor aralığı kuralları, PDF üretimi, renklerin tasarım değişkenlerinden okunması, bağımsız SVG grafik; paylaşım linkinde hash saklama, açılma sayısı, süre dolumu, iptal.

### Değişti
- Kopyala düğmesi ortak `copy.js` dosyasına taşındı (Kestirmeler adresi ve paylaşım linki).
- Cron, bitişinden 90 gün geçen paylaşım linklerini siler.

## [0.6.0] - 2026-12-10

### Eklendi
- **Web push (F06)**: Ayarlar › Hatırlatma ve bildirimler'de "Bu cihazda bildirimleri aç / kapat", bildirim alan cihazlar listesi ve test bildirimi. Service worker (`/sw.js`) bildirimi gösterir, dokununca ilgili sayfayı açar. iPhone için "Ana Ekrana Ekle" ve iOS 16.4+ notu.
- **Hatırlatma (F06)**: günün kaydı yoksa hatırlatma saatinde "Sabah dozu zamanı · Euthyrox 200 mcg (150 + 50) · aç karnına".
- **Erteleme (F07)**: Bugün kartında "10 dk ertele"; ertelenen hatırlatmanın saati kartta görünür.
- **Kahvaltı bekleme sayacı (F05)**: ilk doz kaydıyla başlayan koyu şerit ("Kahvaltıya 24 dk") ve süre bitince "Kahvaltı yapabilirsin" bildirimi; süre ve açık/kapalı ayarı.
- **Kestirmeler durum adresi (F08)**: `/api/shortcut/status?t=…` (salt okunur JSON, kişisel veri yok); oluştur, kopyala, yeniden oluştur, kapat; adım adım kurulum.
- **Tahlil ve randevu hatırlatıcısı (F09)**: `/appointments` sayfası, Tahliller'de "Yaklaşan tahlil ve randevu" kartı; 3 gün önce ve aynı gün bildirim.
- **Cron**: hatırlatma, erteleme, kahvaltı, stok, rapor ve randevu bildirimleri; aynı bildirim aynı gün bir kez (`notifications_log`).
- Ayarlar'da "Hatırlatma ve bildirimler" ile "Tahlil ve randevular" bağlantıları; zil ve kahve simgeleri.
- Geçiş `0006_notifications`: `push_subscriptions`, `notifications_log`, `snoozes`, `appointments`, `shortcut_tokens`.
- Bağımlılıklar: `minishlink/web-push`, `guzzlehttp/guzzle`.
- PHPUnit: hatırlatma penceresi, erteleme, kahvaltı, günlük bildirimler, cihaz adı; gerçek veritabanında ayarlar, cihaz kaydı, tekrar etmeyen bildirimler, süresi dolan cihaz, randevu ve Kestirmeler token akışı.

### Değişti
- Cron (CLI) çalışmadan önce bekleyen veritabanı geçişlerini uygular.
- `[hidden]` öğeler her zaman gizlenir (düğme stilleri bunu ezmiyordu).

### Notlar
- Bildirimler 15 dakikalık cron ile gider; birkaç dakika gecikebilir. Kahvaltı sayacı ekranda dakika hassasiyetinde güncellenir.
- Durum adresi güvenlik için yalnızca oluşturulduğu anda gösterilir.

## [0.5.0] - 2026-12-10

### Eklendi
- **Tahliller ekranı (F17)**: tahlil seçici (çipler), son değer ve "aralık dışı" etiketi, sunucuda çizilen SVG grafik (referans aralığı bandı, aralık dışı noktalar vurgulu), altında aynı zaman ekseninde doz şeridi; tahlil geçmişi, son değerler, sonuç belgeleri ve tahlil oturumları listeleri.
- **Elle tahlil girişi (F14)**: bir kayıtta en fazla 8 değer, tarih ve saat, laboratuvar, not; "<0,2" gibi karşılaştırmalı değerler. Son girilen referans aralığı öneri olarak gelir. "PDF'ten oku" arayüzde "yakında".
- **Tahlil oturumu sayfası**: değer ve belge ekleme/silme, tarih–laboratuvar–not düzenleme, oturumu silme.
- **Sonuç belgesi (F15)**: PDF, JPG, PNG (Imagick varsa HEIC→JPG), en fazla 10 MB; içerik kontrolü, rastgele dosya adı, yalnızca sahibine servis.
- **Tahlil kataloğu (F16)**: TSH, sT4, sT3, Tg, Anti-Tg, Kalsiyum, PTH, D vitamini (`data/lab_tests.json`); özel tahlil ekleme ve tahlilleri gizleme/gösterme.
- **Birim eşitleme (F18)**: orijinal değer ve birim saklanır, grafik için tercih edilen birime çevrilmiş değer ayrı tutulur.
- **Kilo takibi (F19)**: "Kilo" çipi, grafik ve doz şeridi, kayıt ekleme ve silme.
- Alt menüde Tahliller etkin.
- Geçiş `0005_labs`: `lab_tests`, `lab_sessions`, `lab_results`, `attachments`, `weights`.
- PHPUnit: değer ayrıştırma, birim dönüşümü, aralık dışı kuralı, grafik geometrisi, doz şeridi, belge saklama; gerçek veritabanında oturum, sonuç, belge, özel tahlil ve kilo akışları.

### Değişti
- Grafikler Chart.js yerine sunucu tarafında SVG olarak çizilir (SPEC F17).
- Güvenlik başlıkları, yanıtın kendi CSP'si varsa onu korur (belge servisi için).

### Notlar
- Uygulama varsayılan referans aralığı vermez ve değerleri yorumlamaz.
- Tahliller ekranındaki randevu kartı (F09) v0.6.0'da.

## [0.4.0] - 2026-12-10

### Eklendi
- **Kutu ve tedarik (F24)**: İlacım'da "Doz / Kutu ve tedarik" sekmeleri. Tablet başına kalan adet, uyarı limiti (varsayılan 10) ve doz planına göre "≈ kaç gün yeter". "Stoğu düzelt" ile sayılan adet ve limit girilir. Doz kaydı stoktan düşer; "Geri al" ve kayıt silme stoğa geri ekler. Hiç sayılmamış veya sıfırın altına düşmüş stok "Stok bilgisi eksik" olarak gösterilir.
- **Tedarik girişi (F25)**: tablet, adet, tarih ve saat (otomatik, düzenlenebilir), eczane (daha önce girilenlerden öneri), fiyat ve para birimi, not. Adet stoğa eklenir. Son tedarikler listesi; yanlış girilen tedarik silinebilir.
- **İlaç raporu (F26)**: başlangıç, bitiş, rapor no ve not; kalan gün. Bitişe 30 gün kala (ayarlanabilir) uyarı.
- **Bugün ekranında uyarı şeridi**: limitte olan kutu ("8 tablet kaldı · ≈8 gün yeter") ve bitmek üzere ya da süresi dolmuş rapor.
- Ayarlar'da "Kutu ve tedarik" bağlantısı; kutu, belge ve kalem simgeleri.
- Geçiş `0004_supply`: `inventory`, `supplies`, `pharmacies`, `prescriptions`.
- PHPUnit: stok, ≈ gün, uyarı limiti, rapor uyarısı ve fiyat ayrıştırma kuralları; gerçek veritabanında doz–stok bağlantısı, tedarik, uyarılar ve doğrulama.

### Notlar
- Günlük stok ve rapor bildirimleri push/cron ile v0.6.0'da.

## [0.3.0] - 2026-12-10

### Eklendi
- **Doz planı (F22)**: her gün aynı, haftanın günlerine göre veya gün aşırı (A/B) plan; her satırda tablet adetleri ve canlı toplam. Plan bir geçerlilik başlangıç tarihi ve isteğe bağlı notla kaydedilir; takvim her günü o günün plandaki hedefine göre hesaplar.
- **Değişiklik zaman çizelgesi (F23)**: İlacım'da bugünkü hedef, "Bu doz: … tarihinden beri · N gün", ilaç başlangıcı; doz planı ve ilaç markası değişiklikleri (eski → yeni, tarih, not). Değişiklik yoksa "Değişim yok".
- **Takvim (F10)**: Hafta / Ay / Yıl görünümleri, renkli günler (tam doz, farklı doz, atlandı, henüz alınmadı, takip dışı), bugün vurgusu, önceki/sonraki dönem, son 5 haftalık ısı haritası.
- **Özetler (F11)**: düzenlilik halkası, alınan / atlanan gün, en uzun kesinti, ortalama doz; seri ve şu anki kesinti kutuları.
- **Geçmiş düzenleme (F13)**: gün sayfasından son 7 günde kayıt ekleme (plana göre ya da tek tablet, saatle), saat düzenleme ve silme; geriye dönük kayıtlar `backfill` olarak işaretlenir. Daha eski günler salt okunur.
- Geçiş `0003_change_events`.
- PHPUnit: haftalık ve A/B plan, dönem özeti, şu anki kesinti, takvim dönemleri ve ay ızgarası; gerçek veritabanında plan doğrulaması, zaman çizelgesi, geriye dönük kayıt ve takvim özeti.

### Değişti
- "Günlük doz" bölümü "Doz planı" oldu. Bugün ekranı ve çift doz kuralı günün plandaki hedefini kullanır.
- Alt menüde Takvim etkin.

### Notlar
- Doz önerisi yapılmaz; plan, doktorun belirlediği dozun girilmesi içindir.

## [0.2.0] - 2026-12-09

### Eklendi
- **İlaç kataloğu (F20)**: `data/medications.json` (Euthyrox, Levotiron; dozlar TİTCK ile henüz doğrulanmadı, `verified_on: null`). Listeden seçim veya elle ekleme (ad + dozlar), ilaca başlama tarihi. İlaç değiştirilince eski ilaç geçmişte kalır.
- **Tablet dozları (F21)**: "Elimdeki tabletler" ile ana ekranda görünecek dozların seçimi, listede olmayan dozun elle eklenmesi.
- **Günlük doz**: hangi tabletten kaç adet alındığı girilir, hedef doz otomatik toplanır (her gün aynı plan; haftalık plan v0.3.0'da). Uygulama doz önermez.
- **Bugün ekranı (F01–F04)**: "Sıradaki doz" kartı (hatırlatma saati, ilerleme halkası, "Aldım"), tamamlanınca "İçtin mi? Evet." kartı, hedefin üstünde uyarı kartı; tablet kontrol listesi (dokun, işaretle; alım saati), plan dışı tablet ekleme, "Saati düzenle", "Geri al" (son kayıt) ve kayıt silme.
- **Çift doz koruması (F03)**: aynı tablet ikinci kez veya hedefi aşacak şekilde eklenirken onay ekranı.
- **Seri (F12)**: arka arkaya ilaç alınan gün sayısı; farklı doz seriyi bozmaz, atlanan gün bozar.
- Alt menü (Bugün · Takvim · + · Tahliller · Doktor; henüz olmayan bölümler "Yakında"), Ayarlar sayfası (İlacım, Kilitle, Çıkış yap).
- Geçiş `0002_medication_doses`: `medications`, `medication_strengths`, `dose_plans`, `dose_logs`. Güncellemede bekleyen geçişler ilk istekte otomatik uygulanır.
- Kullanıcının saat dilimine göre "gün" hesabı (`LocalTime`), dile göre tarih biçimi (TR/EN/DE).
- PHPUnit: gün durumu, kart durumu, seri, hedef doz, çift doz kuralları, saat dilimi/gün sınırı, katalog; gerçek veritabanında ilaç kurulumu ve Bugün akışı.

### Değişti
- Geçici karşılama sayfası kaldırıldı; giriş sonrası Bugün ekranı açılır. Kilitle / Çıkış yap Ayarlar'a taşındı.

### Notlar
- Doz kaydının kutu stoğuna etkisi (F04, §8.8) kutu/tedarik ile birlikte v0.4.0'da eklenecek.
- "10 dk ertele" ve kahvaltı sayacı v0.6.0'da (F05, F07); stok uyarı şeridi v0.4.0'da.
- Geçmiş günlerin düzenlenmesi v0.3.0'da (F13); bu sürümde yalnızca bugünün kayıtları değiştirilebilir.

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

[Yayınlanmamış]: https://github.com/BKroboTech/BKtiroid/compare/v1.2.0...HEAD
[1.2.0]: https://github.com/BKroboTech/BKtiroid/compare/v1.1.2...v1.2.0
[1.1.2]: https://github.com/BKroboTech/BKtiroid/compare/v1.1.1...v1.1.2
[1.1.1]: https://github.com/BKroboTech/BKtiroid/compare/v1.1.0...v1.1.1
[1.1.0]: https://github.com/BKroboTech/BKtiroid/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/BKroboTech/BKtiroid/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.9.0...v1.0.0
[0.9.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.8.0...v0.9.0
[0.8.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/BKroboTech/BKtiroid/compare/v0.0.0...v0.1.0
[0.0.0]: https://github.com/BKroboTech/BKtiroid/releases/tag/v0.0.0
