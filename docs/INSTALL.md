# BKtiroid · Kurulum rehberi

**Türkçe** · [English](INSTALL.en.md) · [Deutsch](INSTALL.de.md)

Bu rehber BKtiroid'i kendi paylaşımlı hostinginize (DirectAdmin, cPanel, Plesk) kurmayı anlatır.
SSH, Composer veya Node.js **gerekmez**: sürüm paketi gereken her şeyi (`vendor/` dahil) içerir.

---

## 1. Gereksinimler

| | En az |
|---|---|
| PHP | **8.2** veya üstü |
| PHP eklentileri | `pdo_mysql`, `openssl`, `mbstring`, `json`, `session` (zorunlu) · `curl`, `gmp`, `zip`, `gd` veya `imagick` (önerilen) |
| Veritabanı | MySQL 5.7+ veya MariaDB 10.4+ (`utf8mb4`) |
| HTTPS | Zorunlu: bildirimler ve "ana ekrana ekle" yalnızca HTTPS'te çalışır |
| Cron | 15 dakikada bir çalışabilen zamanlanmış görev |
| Disk | ~60 MB + yüklediğiniz tahlil belgeleri |

Önerilen eklentiler eksikse kurulum yine tamamlanır, ama ilgili özellik çalışmaz:
`curl`/`gmp` → bildirimler, `zip` → yedekleme, `gd`/`imagick` → fotoğraf belgeleri ve PDF grafikleri.
Sihirbazın ilk adımı hepsini yeşil/turuncu/kırmızı olarak gösterir.

> **CloudLinux "PHP Selector" kullanan hostinglerde** (DirectAdmin/cPanel'de "PHP sürümü seç" sayfası) `pdo_mysql` yerine
> **`nd_pdo_mysql`** işaretleyin; ikisi birlikte seçilemez ("conflicting" uyarısı). Aynısı `mysqli` → `nd_mysqli` için de geçerlidir.

## 2. Paketi indirin

GitHub'daki **Releases** sayfasından son sürümün `bktiroid-vX.Y.Z.zip` dosyasını indirin.
İsterseniz yanındaki `.sha256` dosyasıyla bütünlüğünü kontrol edin.

> Depodaki "Code › Download ZIP" dosyasını **kullanmayın**: içinde `vendor/` klasörü yoktur.

## 3. Alt alan adı ve klasör

1. Hosting panelinde bir alan adı veya alt alan adı açın (ör. `tiroid.example.com`).
2. Mümkünse alan adının **belge kökünü (document root)** paketteki `public/` klasörüne yönlendirin.
   - **DirectAdmin:** Alan Adı Ayarları › alt alan adı › "Özel belge kökü" (veya alan adı için *Domain Setup › Private HTML / Document root*).
   - **cPanel:** Domains › alt alan adı › *Document Root* alanı, ör. `tiroid/public`.
   - **Plesk:** Websites & Domains › *Hosting Settings* › *Document root*, ör. `httpdocs/public`.
3. Belge kökünü değiştiremiyorsanız sorun değil: paketin kökündeki `.htaccess` bütün istekleri `public/`
   klasörüne yönlendirir ve `app/`, `config/`, `storage/` gibi klasörlere doğrudan erişimi engeller.

## 4. Dosyaları yükleyin

1. Zip'i bilgisayarınızda açın; içinden `bktiroid-vX.Y.Z/` klasörü çıkar.
2. Bu klasörün **içindekileri** (`app/`, `public/`, `config/`, `storage/` …) FTP veya panelin
   dosya yöneticisiyle alan adının klasörüne yükleyin.
   Dosya yöneticisi zip açabiliyorsa zip'i yükleyip sunucuda açmak çok daha hızlıdır.
3. `storage/` ve `config/` klasörlerinin PHP tarafından **yazılabilir** olduğundan emin olun
   (genelde varsayılan izinler yeterlidir; gerekirse klasörler için 755).

## 5. Veritabanı

Panelde boş bir MySQL/MariaDB veritabanı ve ona tam yetkili bir kullanıcı oluşturun.
Veritabanı adını, kullanıcı adını ve şifreyi not edin. Tabloları sihirbaz oluşturur.

## 6. SSL (HTTPS)

Panelde alan adı için ücretsiz Let's Encrypt sertifikası açın
(DirectAdmin: *SSL Certificates*, cPanel: *SSL/TLS Status* veya *AutoSSL*, Plesk: *SSL/TLS Certificates*).
BKtiroid HTTP isteklerini kendiliğinden HTTPS'e yönlendirir.

## 7. Kurulum sihirbazı

Tarayıcıda alan adınızı açın; ilk açılışta `/install` sihirbazı gelir. Sağ üstten dil seçilebilir.

1. **Ortam kontrolü** — kırmızı satır varsa önce onu çözün (çoğunlukla panelden PHP sürümü veya eklenti seçimi).
2. **Veritabanı** — 5. adımda not ettiğiniz bilgiler. Bağlantı test edilir ve tablolar oluşturulur.
3. **Uygulama** — site adresi (ör. `https://tiroid.example.com`, sonda `/` olmadan), dil, saat dilimi.
4. **Kullanıcı** — ad (isteğe bağlı), e-posta, şifre (en az 10 karakter) ve 4 haneli PIN.
   Yeni cihazlarda şifre, sonraki açılışlarda PIN sorulur.
5. **E-posta** — PHP `mail()` veya SMTP. Test e-postası gönderebilirsiniz. Atlanabilir; aylık yedek için gerekir.
6. **Bildirim anahtarları** — VAPID anahtarları otomatik üretilir.
7. **Cron** — size özel cron satırı ve web-cron adresi gösterilir; sonraki bölüme bakın.
8. **Bitiş** — ayarlar `config/config.php` dosyasına yazılır ve sihirbaz kilitlenir (`config/install.lock`).

> `config/config.php` uygulamanın anahtarını, veritabanı şifresini ve bildirim anahtarlarını içerir.
> Kimseyle paylaşmayın ve **asla silmeyin**: anahtar kaybolursa kayıtlı yedek şifresi ve cihaz girişleri çalışmaz.

## 8. Cron (zamanlanmış görev)

Hatırlatmalar, kahvaltı sayacı bildirimi, tahlil/randevu hatırlatıcıları ve aylık yedek cron ile çalışır.
Sihirbazın 7. adımındaki satırı **15 dakikada bir** çalışacak şekilde ekleyin:

```
*/15 * * * * php /home/KULLANICI/domains/tiroid.example.com/cron/run.php >/dev/null 2>&1
```

Klasör yolu hostinge göre değişir; sihirbazın gösterdiği satırı kullanın. Bazı hostinglerde `php` yerine tam yol gerekir
(ör. `/usr/local/bin/php`); panelin cron sayfası genelde bunu belirtir.

- **DirectAdmin:** *Advanced Features › Cron Jobs* › dakika `*/15`, diğerleri `*`, komut alanına satırın komut kısmı.
- **cPanel:** *Advanced › Cron Jobs* › "Common Settings: Once Per Fifteen Minutes" › komut.
- **Plesk:** *Websites & Domains › Scheduled Tasks* › *Run a PHP script* › betik yolu `cron/run.php`, sıklık "Cron style" `*/15 * * * *`.

Hosting yalnızca bir adres çağırabiliyorsa (veya harici bir cron hizmeti kullanıyorsanız) sihirbazdaki
**web-cron adresini** (`https://…/cron/run?token=…`) 15 dakikada bir çağırın. Bu adres gizlidir.

Çalıştığını kontrol etmek için hatırlatma saatinden sonra bildirimin gelip gelmediğine bakın. Cron satırını
elle çalıştırırsanız (ör. panelin "Run now" düğmesi) çıktı `ok sent=…` ile başlar.
"Test bildirimi gönder" düğmesi (Ayarlar › Hatırlatma ve bildirimler) cron'dan bağımsız olarak cihazın bildirim alıp almadığını gösterir.

**İpucu — ilk günlerde cron'u doğrulayın.** Çıktıyı `/dev/null` yerine bir dosyaya yazdırın:

```
*/15 * * * * /usr/local/bin/php /home/KULLANICI/domains/tiroid.example.com/cron/run.php >> /home/KULLANICI/domains/tiroid.example.com/storage/logs/cron.log 2>&1
```

15–20 dakika sonra `storage/logs/cron.log` içinde `ok sent=0 delivered=0 links_purged=0 backups=0` gibi satırlar görmelisiniz.
Birkaç gün sorunsuz çalışınca sonu yeniden `>/dev/null 2>&1` yapın ve `cron.log` dosyasını silin.

## 9. İlk kullanım

Kurulumdan sonra telefonda adresi açın, giriş yapın ve Bugün ekranındaki "İlk adımlar"ı izleyin:
ilacı seçin, elinizdeki tabletleri işaretleyin, günlük dozu girin. Ana ekrana ekleme ve bildirimler için
[Kullanım rehberi](USER_GUIDE.md)'ne bakın.

## 10. Güncelleme

1. Ayarlar › Yedekleme › **Tam yedeği indir** ile yedek alın.
2. Yeni sürümün zip'ini indirip açın.
3. Dosyaları sunucudakilerin üzerine yükleyin. **Şunlara dokunmayın:**
   `config/config.php`, `config/install.lock`, `storage/` klasörünün içeriği.
4. Siteyi açın. Veritabanı değişiklikleri ilk istekte kendiliğinden uygulanır; uygulamadan önce
   `storage/backups/` içine otomatik bir güvenlik yedeği alınır.

GitHub'dan kendiniz yayın yapıyorsanız `.github/workflows/deploy.yml` aynı kurallarla FTP üzerinden
otomatik yükleme yapar (depo sırları: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_SERVER_DIR`).

## 11. Sorun giderme

| Belirti | Olası neden ve çözüm |
|---|---|
| Beyaz sayfa / 500 hatası | PHP sürümü 8.2'den eski. Panelden PHP sürümünü yükseltin. Ayrıntı: `storage/logs/` |
| "404" veya CSS yüklenmiyor | `mod_rewrite` kapalı ya da `.htaccess` yüklenmedi (gizli dosya). FTP programında gizli dosyaları gösterin. |
| `/install` veya bir sayfa "403 Forbidden" veriyor | Hosting güvenlik duvarı (ModSecurity/Imunify) bazı adresleri engelliyor olabilir. Sihirbaz bu yüzden `/setup/1` … adreslerini kullanır. Başka bir sayfada 403 görürseniz hostinginizden o alan adı için engellenen kuralı sorun. |
| Ortam kontrolünde `pdo_mysql` kırmızı | CloudLinux PHP Selector'da `pdo_mysql` yerine `nd_pdo_mysql` işaretleyin (bkz. 1. bölüm). |
| `cron.log` oluşmuyor / cron çalışmıyor | Cron komutunda `php` yerine tam yolu yazın (ör. `/usr/local/bin/php`); klasör yolunu sihirbazın 7. adımından kopyalayın. |
| Sihirbaz tekrar açılıyor | `config/` yazılabilir değil; `config.php` ve `install.lock` yazılamadı. |
| Bildirim gelmiyor | Cron çalışmıyor, `curl`/`gmp` eksik, ya da iPhone'da uygulama ana ekrana eklenmedi (iOS 16.4+ gerekir). |
| Bildirimler gecikiyor | Cron 15 dakikada bir çalışır; birkaç dakikalık gecikme normaldir. |
| Aylık yedek gelmiyor | E-posta ayarı yok, yedek şifresi belirlenmedi ya da sunucu şifreli ZIP (AES) desteklemiyor. Ayarlar › Yedekleme'deki uyarıya bakın. |
| PIN'i unuttum | PIN ekranındaki "PIN'i unuttum · şifreyle gir" bağlantısıyla şifreyle girin, Ayarlar › Güvenlik'ten yeni PIN belirleyin. |
| Şifreyi unuttum | v1.0'da şifre sıfırlama yoktur. Şifreyi bir şifre yöneticisinde saklayın. Hatırlanan bir cihazda PIN ile girebiliyorsanız şifreyi değiştirmek için yine mevcut şifre gerekir; yardım için depoda bir konu (issue) açın. |

Hata kayıtları `storage/logs/app-YYYY-MM-DD.log` dosyalarındadır; e-posta adresleri ve veritabanı değerleri
kayıtlara yazılmadan önce maskelenir. Hata bildirirken yine de kişisel veri paylaşmadığınızdan emin olun.

## 12. Destek ve iletişim

- **Hata bildirimi ve öneriler:** GitHub'da [Issues](https://github.com/BKroboTech/BKtiroid/issues) sayfası.
- **Güvenlik açığı:** herkese açık issue açmayın; [SECURITY.md](../SECURITY.md) dosyasındaki adrese yazın.
- **Diğer sorular:** [info@bahadirkondur.com](mailto:info@bahadirkondur.com)

Lütfen hiçbir mesajda sağlık verisi, şifre, `config/config.php` içeriği veya cron/durum adresi paylaşmayın.
