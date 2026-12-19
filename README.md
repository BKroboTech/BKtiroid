<p align="center">
  <img src="public/assets/icons/icon-1024.png" alt="BKtiroid" width="160">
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
  <img src="docs/screenshots/today.png" alt="Bugün ekranı" width="200">
  <img src="docs/screenshots/calendar.png" alt="Takvim" width="200">
  <img src="docs/screenshots/labs.png" alt="Tahliller ve grafik" width="200">
  <img src="docs/screenshots/doctor.png" alt="Doktor sayfası" width="200">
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
- 💸 **Ücretsiz ve açık kaynak** (MIT). Paylaşımlı bir hosting paketi yeterli; SSH veya teknik bilgi gerekmez.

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

1. [Releases](https://github.com/BKroboTech/BKtiroid/releases/latest) sayfasından `bktiroid-vX.Y.Z.zip` dosyasını indirin
   ("Code › Download ZIP" değil; onda `vendor/` yoktur).
2. Hostinginize yükleyin, boş bir veritabanı açın, alan adını tarayıcıda açın.
3. Kurulum sihirbazını izleyin ve cron satırını ekleyin.
4. Telefonda adresi açıp ana ekrana ekleyin, bildirim izni verin.

Adım adım anlatım: **[Kurulum rehberi](docs/INSTALL.md)** · **[Kullanım rehberi](docs/USER_GUIDE.md)** · [Değişiklikler](CHANGELOG.md) · [Git ve sürüm düzeni](docs/GIT_WORKFLOW.md)

### Gizlilik
- Veriler yalnızca sizin sunucunuzda tutulur. Harici CDN, analitik veya izleme kodu yoktur; fontlar ve kütüphaneler yereldir.
- Şifreler Argon2id ile (sunucuda yoksa bcrypt), paylaşım linkleri ve cihaz anahtarları yalnızca hash olarak saklanır.
- Geliştirici dahil hiç kimse sizin kurulumunuza veya verinize erişemez.

### Sorumluluk notu
**BKtiroid tıbbi tavsiye vermez, doz önermez ve tahlil sonuçlarını yorumlamaz. Doz ve tedavi kararları doktorunuza aittir.**

---

## English

If your thyroid has been removed, you will take one tablet on an empty stomach every morning for the rest of your life.
Simple, until the sleepy morning you wonder *"did I take it today, or was that yesterday?"*, take a second one by mistake,
find the box empty at the pharmacy, or cannot tell your doctor how many days you missed.

**BKtiroid solves these small daily problems.** It is a personal medication and lab diary that lives on your home screen and works like an app.
No ads, no subscription, no account: **you install it on your own server, and your data stays with you.**

**Who is it for?**
- People taking levothyroxine every morning **after a total thyroidectomy**, including thyroid cancer follow-up.
- Anyone taking **levothyroxine daily** for hypothyroidism, Hashimoto's or similar.
- People helping a family member keep track (one installation per person).
- Anyone who wants their health data **in their own hands**, not in a company's cloud.

**What you get**
- 🟢 **No more "did I take it?"** One glance, one tap; a **double-dose warning** if you log twice.
- 🔔 **Three layers against forgetting:** reminders, snooze, and an iPhone Shortcuts alert that **speaks out loud** (it uses media volume, so it is usually heard in silent mode too).
- ⏱️ **Breakfast timer** that tells you when your chosen waiting time is over.
- 🩺 **Doctor-ready:** one-page summary with adherence, latest labs and a TSH chart next to your dose changes; print, PDF or a **time-limited read-only link**.
- 🧪 **All lab results in one place** with unit conversion and documents.
- 📦 **Never run out:** stock and prescription expiry warnings.
- 🔒 **Privacy first:** no CDN, analytics or tracking; encrypted monthly backup by e-mail.
- 💸 **Free and open source** (MIT). A shared hosting plan is enough.

**Requirements:** PHP ≥ 8.2, MySQL ≥ 5.7 / MariaDB ≥ 10.4, HTTPS, a cron job every 15 minutes. No SSH, Composer or Node.js needed.
Download `bktiroid-vX.Y.Z.zip` from [Releases](https://github.com/BKroboTech/BKtiroid/releases/latest) (not "Download ZIP").

**[Installation guide](docs/INSTALL.en.md)** · **[User guide](docs/USER_GUIDE.en.md)** · [Git workflow](docs/GIT_WORKFLOW.en.md)

**Disclaimer:** BKtiroid gives no medical advice, never suggests a dose and does not interpret lab results. Dose and treatment decisions belong to your doctor.

---

## Deutsch

Wurde deine Schilddrüse entfernt, nimmst du für den Rest deines Lebens jeden Morgen nüchtern eine Tablette.
Ganz einfach, bis zu dem verschlafenen Morgen, an dem du dich fragst *„Habe ich sie heute genommen oder war das gestern?"*,
aus Versehen eine zweite nimmst, die Packung erst in der Apotheke leer ist oder du deiner Ärztin nicht sagen kannst, wie oft du sie vergessen hast.

**BKtiroid löst diese kleinen, täglichen Probleme.** Ein persönliches Medikamenten- und Laborwerte-Tagebuch auf dem Home-Bildschirm, das wie eine App funktioniert.
Keine Werbung, kein Abo, kein Konto: **Du installierst es auf deinem eigenen Server, deine Daten bleiben bei dir.**

**Für wen?**
- Menschen, die **nach einer totalen Thyreoidektomie** jeden Morgen Levothyroxin nehmen, auch in der Nachsorge nach Schilddrüsenkrebs.
- Alle, die wegen Hypothyreose, Hashimoto o. Ä. **täglich Levothyroxin** nehmen.
- Angehörige, die bei der Einnahme helfen (eine Installation pro Person).
- Alle, die ihre Gesundheitsdaten **selbst in der Hand** behalten wollen.

**Was du davon hast**
- 🟢 **Schluss mit „Habe ich sie genommen?"** Ein Blick, ein Tippen; **Warnung bei doppelter Dosis**.
- 🔔 **Drei Ebenen gegen das Vergessen:** Erinnerungen, Schlummern und eine iPhone-Kurzbefehle-Warnung, die **laut spricht** (über die Medienlautstärke, daher meist auch im Stummmodus hörbar).
- ⏱️ **Frühstückstimer**, der meldet, wenn deine Wartezeit vorbei ist.
- 🩺 **Gut vorbereitet zum Arzt:** einseitige Übersicht mit Regelmäßigkeit, letzten Werten und TSH-Verlauf neben den Dosisänderungen; Druck, PDF oder **befristeter Nur-Lese-Link**.
- 🧪 **Alle Laborwerte an einem Ort** mit Einheitenumrechnung und Befunden.
- 📦 **Nie ohne Tabletten:** Bestand und Ablauf der Verordnung im Blick.
- 🔒 **Datenschutz zuerst:** kein CDN, keine Analyse, kein Tracking; verschlüsselte monatliche Sicherung per E-Mail.
- 💸 **Kostenlos und Open Source** (MIT). Ein normales Webhosting-Paket reicht.

**Voraussetzungen:** PHP ≥ 8.2, MySQL ≥ 5.7 / MariaDB ≥ 10.4, HTTPS, ein Cron-Job alle 15 Minuten. Kein SSH, Composer oder Node.js nötig.
`bktiroid-vX.Y.Z.zip` von [Releases](https://github.com/BKroboTech/BKtiroid/releases/latest) laden (nicht „Download ZIP").

**[Installationsanleitung](docs/INSTALL.de.md)** · **[Bedienungsanleitung](docs/USER_GUIDE.de.md)** · [Git-Ablauf](docs/GIT_WORKFLOW.de.md)

**Hinweis:** BKtiroid gibt keinen medizinischen Rat, schlägt nie eine Dosis vor und bewertet keine Laborwerte. Entscheidungen über Dosis und Behandlung trifft deine Ärztin oder dein Arzt.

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

[MIT](LICENSE) © 2026 Bahadır KONDUR / BKroboTech
