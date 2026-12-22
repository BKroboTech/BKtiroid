<p align="center">
  <img src="public/assets/icons/icon-512.png" alt="BKtiroid" width="160">
</p>

<h1 align="center">BKtiroid</h1>
<p align="center"><strong>Tiroid Takip Defteri</strong> · Thyroid Tracker · Schilddrüsen-Tagebuch</p>
<p align="center"><em>by BKroboTech</em></p>

<p align="center">
  <strong>Her sabah tek tablet. Tek dokunuş. "İçtim mi?" sorusu biter.</strong><br>
  <sub>One pill every morning. One tap. No more "did I take it?"</sub>
</p>

<p align="center">
  <a href="https://github.com/BKroboTech/BKtiroid/releases/latest"><img alt="Release" src="https://img.shields.io/github/v/release/BKroboTech/BKtiroid?label=s%C3%BCr%C3%BCm"></a>
  <a href="LICENSE"><img alt="MIT" src="https://img.shields.io/badge/lisans-MIT-blue"></a>
  <img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777bb4">
  <img alt="TR EN DE" src="https://img.shields.io/badge/dil-TR%20%C2%B7%20EN%20%C2%B7%20DE-orange">
</p>

<p align="center">
  <a href="#türkçe">Türkçe</a> · <a href="#english">English</a> · <a href="#deutsch">Deutsch</a>
</p>

<p align="center">
  <img src="docs/screenshots/today-light.png" alt="Bugün ekranı, açık tema" width="200">
  <img src="docs/screenshots/calendar-light.png" alt="Takvim, açık tema" width="200">
  <img src="docs/screenshots/labs-dark.png" alt="Tahliller ve grafik, koyu tema" width="200">
  <img src="docs/screenshots/doctor-dark.png" alt="Doktor sayfası, koyu tema" width="200">
</p>
<p align="center"><sub>Ekran görüntüleri tamamen uydurma örnek veriyle alınmıştır.</sub></p>

---

## Türkçe

Tiroidiniz alındıysa, hayatınızın geri kalanında her sabah aç karnına bir tablet içeceksiniz.
Kulağa basit geliyor; ta ki yarı uykulu bir sabah "Bugün içtim mi, yoksa dün müydü?" diye düşünene,
ikinci tableti yanlışlıkla içene, kutunun bittiğini eczanede fark edene ya da doktor "son üç ayda kaç gün atladınız?"
diye sorduğunda cevap veremeyene kadar.

**BKtiroid bu küçük ama her gün tekrarlanan sorunları çözer.** Telefonunuzun ana ekranında duran, uygulama gibi çalışan
kişisel bir ilaç ve tahlil defteridir. Reklam yok, abonelik yok, üyelik yok: **kendi sunucunuza kurarsınız, veriniz yalnızca sizde kalır.**

### Kimler için?
- **Total tiroidektomi sonrası** her sabah levotiroksin (Euthyrox, Levotiron …) kullananlar; tiroid kanseri sonrası takipte olanlar dahil.
- Hipotiroidi, Hashimoto gibi nedenlerle **her gün levotiroksin** kullanan herkes.
- Bir yakınının ilacını takip etmesine yardım edenler (her kişi için ayrı bir kurulum).
- Sağlık verisinin bir şirketin bulutunda değil, **kendi elinde** kalmasını isteyenler.

### Size ne kazandırır?
- 🟢 **"İçtim mi?" kaygısı biter.** Bugün ekranı tek bakışta söyler; tek dokunuşla kaydedersiniz. Aynı gün ikinci kayıtta **çift doz uyarısı** çıkar.
- 🔔 **Unutmaya karşı üç katman.** Hatırlatma bildirimi, erteleme ve iPhone'da **sesli konuşan** Kestirmeler uyarısı (medya sesiyle çaldığı için genelde sessiz modda da duyulur).
- ⏱️ **Kahvaltı sayacı.** İlacı içtikten sonra belirlediğiniz bekleme süresi dolunca haber verir.
- 🩺 **Doktora hazırlıklı gidersiniz.** Tek sayfalık özet: düzenlilik oranı, son tahliller, TSH grafiği doz değişiklikleriyle yan yana.
  Yazdırın, PDF gönderin ya da **süreli, salt okunur bir link** paylaşın.
- 🧪 **Tahliller tek yerde.** TSH, sT4, sT3, Tg, Anti-Tg, kalsiyum, PTH, D vitamini, kilo; farklı laboratuvar birimleri dönüştürülür, sonuç belgeleri saklanır.
- 📦 **İlaç bitmeden haberiniz olur.** Kutu stoğu, uyarı limiti, ilaç raporu bitiş tarihi.
- 📅 **Geçmişiniz net.** Takvimde hangi gün tam, eksik ya da atlanmış görürsünüz; seri ve düzenlilik özetleri motivasyon sağlar.
- 🔒 **Gizlilik ilk sırada.** Veri sizin sunucunuzda; harici CDN, analitik ve izleme yok. Şifreli aylık yedek e-postanıza gelir.
- 💸 **Ücretsiz ve açık kaynak** (MIT). Paylaşımlı bir hosting paketi yeterli; SSH veya Composer gerekmez.

> BKtiroid gerçek, günlük bir ihtiyaçtan doğdu ve her gün gerçek kullanımda.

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

### Kurulum (yaklaşık 20 dakika)
**Gereksinimler:** PHP ≥ 8.2, MySQL ≥ 5.7 / MariaDB ≥ 10.4, HTTPS, 15 dakikada bir çalışabilen cron.
Çoğu paylaşımlı hosting paketi (DirectAdmin, cPanel, Plesk) bunları karşılar. SSH, Composer veya Node.js gerekmez.

1. [Son sürümden](https://github.com/BKroboTech/BKtiroid/releases/latest) `bktiroid-x.y.z.zip` dosyasını indirin
   ("Code › Download ZIP" değil; onda `vendor/` yoktur).
2. Hostinginize yükleyin, boş bir veritabanı açın, alan adını tarayıcıda açın.
3. Kurulum sihirbazını izleyin ve cron satırını ekleyin.
4. Telefonda adresi açıp ana ekrana ekleyin, bildirim izni verin.

Ayrıntılar: **[Kurulum rehberi](docs/INSTALL.md)** · **[Kullanım kılavuzu](docs/USER_GUIDE.md)** · [Teknik şartname](docs/SPEC.md) · [Git düzeni](docs/GIT_WORKFLOW.md) · [Değişiklikler](CHANGELOG.md)

### Gizlilik
- Veriler yalnızca sizin sunucunuzda tutulur.
- Şifreler Argon2id ile (sunucuda yoksa bcrypt), paylaşım linkleri ve cihaz anahtarları yalnızca hash olarak saklanır.
- Geliştirici dahil hiç kimse sizin kurulumunuza veya verinize erişemez.
- **Harici CDN, analitik veya izleme yok**; yazı tipleri ve kütüphaneler yerel.
- Depoda kişisel veri, şifre veya gerçek sağlık verisi yoktur.

### Sorumluluk notu
**BKtiroid tıbbi tavsiye vermez, doz önermez ve tahlil sonuçlarını yorumlamaz. Doz ve tedavi kararları doktorunuza aittir.**
BKtiroid açık kaynaklıdır ve olduğu gibi sunulur (MIT). Kurulumun güvenliği, yedekleri ve verilerin korunması kurulumu yapan kişinin
sorumluluğundadır; geliştirici veri kayıplarından veya kullanımdan doğan sonuçlardan sorumlu tutulamaz.

### Sık sorulanlar
**Verilerim nerede duruyor?** Yalnızca kendi hostinginizdeki veritabanında. Geliştirici dahil kimse göremez.

**Uygulama mağazasından mı indiriliyor?** Hayır. BKtiroid bir PWA'dır: telefonda adresi açıp "Ana ekrana ekle" demeniz yeterli; iPhone ve Android'de çalışır.

**Güncelleme verilerimi siler mi?** Hayır. Yeni sürümü yüklerken `config/` ve `storage/` içeriğine dokunmayın; veritabanı değişiklikleri
otomatik bir güvenlik yedeği alındıktan sonra kendiliğinden uygulanır. Yine de önce Ayarlar › Yedekleme'den tam yedek alın.

**Doz önerir mi?** Hayır. Yalnızca doktorunuzun belirlediği planı kaydeder ve hatırlatır.

**Birden fazla kişi kullanabilir mi?** Her kurulum tek kişi içindir. İkinci kişi için ayrı bir alt alan adı ve veritabanıyla ikinci bir kurulum yapın.

**İnternet yokken çalışır mı?** Uygulama açılır ve "Çevrimdışısın" sayfasını gösterir; kayıtlar sunucuda tutulduğu için kayıt yapmak bağlantı ister.

---

## English

If your thyroid has been removed, you will take one tablet on an empty stomach every morning for the rest of your life.
Simple, until the sleepy morning you wonder *"did I take it today, or was that yesterday?"*, take a second one by mistake,
find the box empty at the pharmacy, or cannot tell your doctor how many days you missed in the last three months.

**BKtiroid solves these small daily problems.** It is a personal medication and lab diary that lives on your home screen and works like an app.
No ads, no subscription, no account: **you install it on your own server, and your data stays with you.**

### Who is it for?
- People taking levothyroxine every morning **after a total thyroidectomy**, including thyroid cancer follow-up.
- Anyone taking **levothyroxine daily** for hypothyroidism, Hashimoto's or similar.
- People helping a family member keep track (one installation per person).
- Anyone who wants their health data **in their own hands**, not in a company's cloud.

### What do you get?
- 🟢 **No more "did I take it?"** The Today screen tells you at a glance; one tap logs it. A **double-dose warning** appears if you log twice.
- 🔔 **Three layers against forgetting:** reminders, snooze, and an iPhone Shortcuts alert that **speaks out loud** (it uses media volume, so it is usually heard in silent mode too).
- ⏱️ **Breakfast timer** that tells you when your chosen waiting time is over.
- 🩺 **Doctor-ready:** a one-page summary with adherence, latest labs and a TSH chart next to your dose changes; print it, send a PDF or share a **time-limited, read-only link**.
- 🧪 **All lab results in one place:** TSH, FT4, FT3, Tg, anti-Tg, calcium, PTH, vitamin D, weight; lab units are converted and documents kept.
- 📦 **Never run out:** box stock, warning limit and prescription expiry.
- 📅 **A clear history:** the calendar shows full, partial and missed days; streak and adherence summaries keep you going.
- 🔒 **Privacy first.** Your data lives on your server; no CDN, analytics or tracking. An encrypted monthly backup arrives by e-mail.
- 💸 **Free and open source** (MIT). A shared hosting plan is enough; no SSH or Composer needed.

> BKtiroid was born from a real, daily need and is in real use every day.

### Features
- **Today:** shows at a glance whether you took your dose, logs it with one tap; double-dose warning, undo, streak.
- **Reminders:** web push, snooze, breakfast timer; spoken last-call alert with iPhone Shortcuts.
- **Dose plan:** daily or alternating doses, tablet combinations, timeline of dose changes.
- **Calendar:** week / month / year views, adherence and gap summaries, editing past days.
- **Lab tests:** TSH, FT4, FT3, Tg, anti-Tg, calcium, PTH, vitamin D, weight; unit conversion, chart with dose band, result documents.
- **Boxes and supply:** stock, warning limit, pharmacy and price, prescription expiry warning.
- **Doctor:** one-page summary, PDF report, time-limited read-only share link.
- **Backup:** full backup and restore, CSV export for Excel, encrypted monthly e-mail backup.
- Türkçe, English, Deutsch · light / dark theme · offline page.

### Installation (about 20 minutes)
**Requirements:** PHP ≥ 8.2, MySQL ≥ 5.7 / MariaDB ≥ 10.4, HTTPS, a cron job every 15 minutes.
Most shared hosting plans (DirectAdmin, cPanel, Plesk) meet these. No SSH, Composer or Node.js needed.

1. Download `bktiroid-x.y.z.zip` from the [latest release](https://github.com/BKroboTech/BKtiroid/releases/latest)
   (not "Code › Download ZIP", which has no `vendor/`).
2. Upload it to your hosting, create an empty database and open your domain in the browser.
3. Follow the setup wizard and add the cron line.
4. Open the address on your phone, add it to the home screen and allow notifications.

Details: **[Installation guide](docs/INSTALL.en.md)** · **[User guide](docs/USER_GUIDE.en.md)** · [Specification](docs/SPEC.md) · [Git workflow](docs/GIT_WORKFLOW.en.md) · [Changelog](CHANGELOG.md)

### Privacy
- Your data is stored only on your own server.
- Passwords are hashed with Argon2id (bcrypt if unavailable); share links and device keys are stored only as hashes.
- Nobody, the developer included, can access your installation or your data.
- **No external CDN, analytics or tracking**; fonts and libraries are served locally.
- The repository contains no personal data, passwords or real health data.

### Disclaimer
**BKtiroid gives no medical advice, never suggests a dose and does not interpret lab results. Dose and treatment decisions belong to your doctor.**
BKtiroid is open source and provided as is (MIT). Securing the installation, keeping backups and protecting the data are the responsibility
of whoever installs it; the developer cannot be held liable for data loss or any consequences of use.

### FAQ
**Where is my data?** Only in the database on your own hosting. Nobody, the developer included, can see it.

**Is it in an app store?** No. BKtiroid is a PWA: open the address on your phone and choose "Add to Home Screen"; it works on iPhone and Android.

**Will an update delete my data?** No. When uploading a new version, leave `config/` and `storage/` untouched; database changes are applied
automatically after a safety backup. Still, download a full backup first (Settings › Backup).

**Does it suggest doses?** No. It only records and reminds you of the plan your doctor set.

**Can several people use it?** Each installation is for one person. For a second person, set up a second installation with its own subdomain and database.

**Does it work offline?** The app opens and shows an "You are offline" page; since records live on the server, logging needs a connection.

---

## Deutsch

Wurde deine Schilddrüse entfernt, nimmst du für den Rest deines Lebens jeden Morgen nüchtern eine Tablette.
Ganz einfach, bis zu dem verschlafenen Morgen, an dem du dich fragst *„Habe ich sie heute genommen oder war das gestern?"*,
aus Versehen eine zweite nimmst, die Packung erst in der Apotheke leer ist oder du deiner Ärztin nicht sagen kannst, wie oft du sie in den letzten drei Monaten vergessen hast.

**BKtiroid löst diese kleinen, täglichen Probleme.** Ein persönliches Medikamenten- und Laborwerte-Tagebuch auf dem Home-Bildschirm, das wie eine App funktioniert.
Keine Werbung, kein Abo, kein Konto: **Du installierst es auf deinem eigenen Server, deine Daten bleiben bei dir.**

### Für wen?
- Menschen, die **nach einer totalen Thyreoidektomie** jeden Morgen Levothyroxin nehmen, auch in der Nachsorge nach Schilddrüsenkrebs.
- Alle, die wegen Hypothyreose, Hashimoto o. Ä. **täglich Levothyroxin** nehmen.
- Angehörige, die bei der Einnahme helfen (eine Installation pro Person).
- Alle, die ihre Gesundheitsdaten **selbst in der Hand** behalten wollen, nicht in der Cloud eines Unternehmens.

### Was bringt es Ihnen?
- 🟢 **Schluss mit „Habe ich sie genommen?"** Der Heute-Bildschirm zeigt es auf einen Blick; ein Tippen trägt es ein. Bei einem zweiten Eintrag erscheint eine **Warnung vor doppelter Dosis**.
- 🔔 **Drei Ebenen gegen das Vergessen:** Erinnerungen, Schlummern und eine iPhone-Kurzbefehle-Warnung, die **laut spricht** (über die Medienlautstärke, daher meist auch im Stummmodus hörbar).
- ⏱️ **Frühstückstimer**, der meldet, wenn deine Wartezeit vorbei ist.
- 🩺 **Gut vorbereitet zum Arzt:** einseitige Übersicht mit Regelmäßigkeit, letzten Werten und TSH-Verlauf neben den Dosisänderungen; drucken, als PDF senden oder einen **befristeten Nur-Lese-Link** teilen.
- 🧪 **Alle Laborwerte an einem Ort:** TSH, fT4, fT3, Tg, Anti-Tg, Kalzium, PTH, Vitamin D, Gewicht; Laboreinheiten werden umgerechnet, Befunde gespeichert.
- 📦 **Nie ohne Tabletten:** Packungsbestand, Warngrenze und Ablauf der Verordnung.
- 📅 **Klarer Verlauf:** Der Kalender zeigt volle, abweichende und vergessene Tage; Serie und Regelmäßigkeit motivieren.
- 🔒 **Datenschutz zuerst.** Die Daten liegen auf deinem Server; kein CDN, keine Analyse, kein Tracking. Eine verschlüsselte monatliche Sicherung kommt per E-Mail.
- 💸 **Kostenlos und Open Source** (MIT). Ein normales Webhosting-Paket reicht; kein SSH oder Composer nötig.

> BKtiroid entstand aus einem echten, täglichen Bedarf und ist jeden Tag im echten Einsatz.

### Funktionen
- **Heute:** zeigt auf einen Blick, ob du die Dosis genommen hast, Eintrag mit einem Tippen; Doppeldosis-Warnung, Rückgängig, Serie.
- **Erinnerungen:** Web-Push, Schlummern, Frühstückstimer; gesprochene letzte Warnung mit iPhone-Kurzbefehlen.
- **Dosisplan:** tägliche oder wechselnde Dosis, Tablettenkombinationen, Zeitleiste der Dosisänderungen.
- **Kalender:** Wochen-, Monats- und Jahresansicht, Regelmäßigkeit und Lücken, Nachtragen vergangener Tage.
- **Laborwerte:** TSH, fT4, fT3, Tg, Anti-Tg, Kalzium, PTH, Vitamin D, Gewicht; Einheitenumrechnung, Verlauf mit Dosisband, Befunde.
- **Packungen und Vorrat:** Bestand, Warngrenze, Apotheke und Preis, Warnung vor Ablauf der Verordnung.
- **Arzt:** einseitige Übersicht, PDF-Bericht, befristeter Nur-Lese-Link.
- **Sicherung:** vollständige Sicherung und Wiederherstellung, CSV-Export für Excel, verschlüsselte monatliche E-Mail-Sicherung.
- Türkçe, English, Deutsch · helles / dunkles Design · Offline-Seite.

### Installation (etwa 20 Minuten)
**Voraussetzungen:** PHP ≥ 8.2, MySQL ≥ 5.7 / MariaDB ≥ 10.4, HTTPS, ein Cron-Job alle 15 Minuten.
Die meisten Webhosting-Pakete (DirectAdmin, cPanel, Plesk) erfüllen das. Kein SSH, Composer oder Node.js nötig.

1. `bktiroid-x.y.z.zip` aus dem [neuesten Release](https://github.com/BKroboTech/BKtiroid/releases/latest) laden
   (nicht „Code › Download ZIP", dort fehlt `vendor/`).
2. Auf das Hosting hochladen, eine leere Datenbank anlegen und die Domain im Browser öffnen.
3. Dem Einrichtungsassistenten folgen und die Cron-Zeile anlegen.
4. Die Adresse auf dem Handy öffnen, zum Home-Bildschirm hinzufügen und Benachrichtigungen erlauben.

Details: **[Installationsanleitung](docs/INSTALL.de.md)** · **[Bedienungsanleitung](docs/USER_GUIDE.de.md)** · [Spezifikation](docs/SPEC.md) · [Git-Ablauf](docs/GIT_WORKFLOW.de.md) · [Änderungen](CHANGELOG.md)

### Datenschutz
- Die Daten werden nur auf deinem eigenen Server gespeichert.
- Passwörter werden mit Argon2id gehasht (sonst bcrypt); Freigabelinks und Geräteschlüssel nur als Hash gespeichert.
- Niemand, auch der Entwickler nicht, hat Zugriff auf deine Installation oder deine Daten.
- **Kein externes CDN, keine Analyse, kein Tracking**; Schriften und Bibliotheken liegen lokal.
- Das Repository enthält keine persönlichen Daten, Passwörter oder echten Gesundheitsdaten.

### Haftungshinweis
**BKtiroid gibt keinen medizinischen Rat, schlägt nie eine Dosis vor und bewertet keine Laborwerte. Entscheidungen über Dosis und Behandlung trifft deine Ärztin oder dein Arzt.**
BKtiroid ist Open Source und wird ohne Gewähr bereitgestellt (MIT). Für die Sicherheit der Installation, Sicherungen und den Schutz der Daten
ist verantwortlich, wer es installiert; der Entwickler haftet nicht für Datenverlust oder Folgen der Nutzung.

### Häufige Fragen
**Wo liegen meine Daten?** Nur in der Datenbank auf deinem eigenen Hosting. Niemand, auch der Entwickler nicht, kann sie sehen.

**Gibt es das im App Store?** Nein. BKtiroid ist eine PWA: Adresse auf dem Handy öffnen und „Zum Home-Bildschirm" wählen; läuft auf iPhone und Android.

**Löscht ein Update meine Daten?** Nein. Beim Hochladen einer neuen Version `config/` und `storage/` nicht anfassen; Datenbankänderungen werden
nach einer automatischen Sicherheitskopie selbst angewendet. Trotzdem vorher eine vollständige Sicherung laden (Einstellungen › Sicherung).

**Schlägt es Dosen vor?** Nein. Es speichert nur den Plan deiner Ärztin oder deines Arztes und erinnert daran.

**Können mehrere Personen es nutzen?** Jede Installation ist für eine Person. Für eine zweite Person eine zweite Installation mit eigener Subdomain und Datenbank anlegen.

**Funktioniert es offline?** Die App öffnet sich und zeigt die Seite „Du bist offline"; da die Einträge auf dem Server liegen, braucht ein Eintrag eine Verbindung.

---

## İletişim / Contact / Kontakt

| | |
|---|---|
| 🐞 Hata ve öneri · Bugs and ideas · Fehler und Ideen | [GitHub Issues](https://github.com/BKroboTech/BKtiroid/issues) |
| 🔐 Güvenlik açığı · Security · Sicherheit | [SECURITY.md](SECURITY.md) |
| ✉️ Diğer her şey · Everything else · Alles andere | [info@bahadirkondur.com](mailto:info@bahadirkondur.com) |

Lütfen hiçbir mesajda sağlık verisi, şifre veya kişisel adres paylaşmayın.
Please never share health data, passwords or your personal URLs. · Bitte keine Gesundheitsdaten, Passwörter oder persönlichen Adressen senden.

## Geliştirme / Development

```
composer install
vendor/bin/phpunit
```

Teknik şartname / specification: [docs/SPEC.md](docs/SPEC.md).
Entegrasyon testleri için boş bir test veritabanı gerekir (`BKT_TEST_DB_NAME` …); ayrıntılar `CLAUDE.md` içinde.
Katkılar memnuniyetle karşılanır: önce bir issue açıp fikri konuşalım. · Contributions welcome: please open an issue first.

## Geliştirici / Developer

Bahadır KONDUR · [info@bahadirkondur.com](mailto:info@bahadirkondur.com)

<p>
  <img src="public/assets/brand/bkrobotech-logo.png" alt="BKroboTech" width="64">
  <br><em>by BKroboTech</em>
</p>

## Lisans / License

[MIT](LICENSE) © 2026 Bahadır KONDUR / BKroboTech. Poppins: [OFL](public/assets/fonts/poppins/OFL.txt).
