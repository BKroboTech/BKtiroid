<p align="center">
  <img src="public/assets/icons/icon-1024.png" alt="BKtiroid" width="160">
</p>

<h1 align="center">BKtiroid</h1>
<p align="center"><strong>Tiroid Takip Defteri</strong> · Thyroid Tracker · Schilddrüsen-Tagebuch</p>
<p align="center"><em>by BKroboTech</em></p>

<p align="center">
  <a href="#türkçe">Türkçe</a> · <a href="#english">English</a> · <a href="#deutsch">Deutsch</a>
</p>

<p align="center">
  <img src="docs/screenshots/today.png" alt="Bugün ekranı" width="200">
  <img src="docs/screenshots/calendar.png" alt="Takvim" width="200">
  <img src="docs/screenshots/labs.png" alt="Tahliller ve grafik" width="200">
  <img src="docs/screenshots/doctor.png" alt="Doktor sayfası" width="200">
</p>
<p align="center"><sub>Ekran görüntüleri tamamen uydurma örnek veriyle alınmıştır.</sub></p>

---

## Türkçe

BKtiroid, total tiroidektomi sonrası her sabah levotiroksin (ör. Euthyrox, Levotiron) kullanan kişiler için
kişisel bir web uygulamasıdır (PWA). Telefonda ana ekrana eklenir ve uygulama gibi kullanılır.
Merkezi bir hizmet değildir: **herkes kendi sunucusuna kurar**, veriler yalnızca orada durur.

### Özellikler
- **Bugün ekranı:** ilacı içip içmediğini tek bakışta gösterir, tek dokunuşla kaydeder; çift doz uyarısı, geri alma, seri.
- **Hatırlatma:** web bildirimi, erteleme, kahvaltı sayacı; iPhone Kestirmeler ile sesli son uyarı.
- **Doz planı:** günlük veya gün aşırı doz, tablet kombinasyonları, doz değişikliği zaman çizelgesi.
- **Takvim:** hafta / ay / yıl görünümü, düzenlilik ve kesinti özetleri, geçmişi düzeltme.
- **Tahliller:** TSH, sT4, sT3, Tg, Anti-Tg, kalsiyum, PTH, D vitamini, kilo; birim dönüşümü, grafik ve doz şeridi, sonuç belgeleri.
- **Kutu ve tedarik:** stok, uyarı limiti, eczane ve fiyat, ilaç raporu bitiş uyarısı.
- **Doktor:** tek sayfalık özet, PDF rapor, süreli ve salt okunur paylaşım linki.
- **Yedekleme:** tam yedek ve geri yükleme, Excel'e (CSV) aktarma, şifreli aylık e-posta yedeği.
- Türkçe, English, Deutsch · açık / koyu tema · çevrimdışı sayfası.

### Kurulum
**Gereksinimler:** PHP ≥ 8.2, MySQL ≥ 5.7 / MariaDB ≥ 10.4, HTTPS, 15 dakikada bir çalışabilen cron.
SSH, Composer veya Node.js gerekmez: sürüm paketleri `vendor/` ile birlikte gelir.

1. [Releases](https://github.com/BKroboTech/BKtiroid/releases) sayfasından `bktiroid-vX.Y.Z.zip` dosyasını indirin.
2. Hostinginize yükleyin, boş bir veritabanı açın, alan adını tarayıcıda açın.
3. Kurulum sihirbazını izleyin ve cron satırını ekleyin.

Ayrıntılar: **[Kurulum rehberi](docs/INSTALL.md)** · **[Kullanım rehberi](docs/USER_GUIDE.md)** · [Değişiklikler](CHANGELOG.md)

### Gizlilik
- Veriler yalnızca sizin sunucunuzda tutulur. Harici CDN, analitik veya izleme kodu yoktur; fontlar ve kütüphaneler yereldir.
- Şifreler Argon2id ile (sunucuda yoksa bcrypt), paylaşım linkleri ve cihaz anahtarları yalnızca hash olarak saklanır.

### Sorumluluk notu
**BKtiroid tıbbi tavsiye vermez, doz önermez ve tahlil sonuçlarını yorumlamaz. Doz ve tedavi kararları doktorunuza aittir.**

---

## English

BKtiroid is a personal web app (PWA) for people who take levothyroxine every morning after a total thyroidectomy.
Add it to your phone's home screen and use it like an app. There is no central service: **everyone installs it on their own server**,
and the data stays there.

**Features:** one-tap dose logging with double-dose warning and streak · reminders, snooze, breakfast timer, spoken alert via iPhone Shortcuts ·
dose plan and change timeline · calendar with adherence summaries · lab results with unit conversion, charts and documents ·
stock and prescription tracking · doctor page, PDF report and time-limited share link · full backup, restore, CSV export and encrypted monthly e-mail backup ·
Turkish, English, German · light and dark theme.

**Requirements:** PHP ≥ 8.2, MySQL ≥ 5.7 / MariaDB ≥ 10.4, HTTPS, a cron job every 15 minutes. No SSH, Composer or Node.js needed.

**[Installation guide](docs/INSTALL.en.md)** · **[User guide](docs/USER_GUIDE.en.md)**

**Disclaimer:** BKtiroid gives no medical advice, never suggests a dose and does not interpret lab results. Dose and treatment decisions belong to your doctor.

---

## Deutsch

BKtiroid ist eine persönliche Web-App (PWA) für Menschen, die nach einer totalen Thyreoidektomie jeden Morgen Levothyroxin einnehmen.
Sie wird auf dem Home-Bildschirm abgelegt und wie eine App genutzt. Es gibt keinen zentralen Dienst: **Jede und jeder installiert sie auf dem eigenen Server**,
die Daten bleiben dort.

**Funktionen:** Einnahme mit einem Tippen erfassen, Warnung bei doppelter Dosis, Serie · Erinnerungen, Schlummern, Frühstückstimer, gesprochene Warnung über iPhone-Kurzbefehle ·
Dosisplan und Änderungsverlauf · Kalender mit Regelmäßigkeit · Laborwerte mit Einheitenumrechnung, Diagrammen und Befunden ·
Bestand und Verordnung · Arztseite, PDF-Bericht und befristeter Freigabelink · Sicherung, Wiederherstellung, CSV-Export und verschlüsseltes monatliches E-Mail-Backup ·
Türkisch, Englisch, Deutsch · helles und dunkles Design.

**Voraussetzungen:** PHP ≥ 8.2, MySQL ≥ 5.7 / MariaDB ≥ 10.4, HTTPS, ein Cron-Job alle 15 Minuten. Kein SSH, Composer oder Node.js nötig.

**[Installationsanleitung](docs/INSTALL.de.md)** · **[Bedienungsanleitung](docs/USER_GUIDE.de.md)**

**Hinweis:** BKtiroid gibt keinen medizinischen Rat, schlägt nie eine Dosis vor und bewertet keine Laborwerte. Entscheidungen über Dosis und Behandlung trifft deine Ärztin oder dein Arzt.

---

## Geliştirme / Development

```
composer install
vendor/bin/phpunit
```

Teknik şartname / specification: [docs/SPEC.md](docs/SPEC.md).
Entegrasyon testleri için boş bir test veritabanı gerekir (`BKT_TEST_DB_NAME` …); ayrıntılar `CLAUDE.md` içinde.

## Geliştirici / Developer

Bahadır KONDUR

<p>
  <img src="public/assets/brand/bkrobotech-logo.png" alt="BKroboTech" width="64">
  <br><em>by BKroboTech</em>
</p>

## Lisans / License

[MIT](LICENSE) © 2026 Bahadır KONDUR / BKroboTech
