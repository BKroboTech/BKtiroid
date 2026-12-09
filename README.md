<p align="center">
  <img src="public/assets/icons/icon-1024.png" alt="BKtiroid" width="160">
</p>

<h1 align="center">BKtiroid</h1>
<p align="center"><strong>Tiroid Takip Defteri</strong> · Thyroid Tracker · Schilddrüsen-Tagebuch</p>
<p align="center"><em>by BKroboTech</em></p>

> **Geliştirme aşamasında (v0.4.0).** Henüz kullanıma hazır değildir.

## Ne işe yarar?

BKtiroid, total tiroidektomi sonrası her sabah levotiroksin (ör. Euthyrox) kullanan kişiler için
kişisel bir web uygulamasıdır (PWA). Telefonda ana ekrana eklenip uygulama gibi kullanılır.

- İlacı bugün içip içmediğini tek bakışta gösterir, tek dokunuşla kaydeder.
- Unutunca bildirimle hatırlatır; iPhone Kestirmeler ile sesli son uyarı verir.
- Doz geçmişi, takvim, seri ve düzenlilik özetleri.
- Tahlil sonuçları (TSH, sT4 …), grafik, birim dönüşümü ve sonuç belgeleri.
- Kutu stoğu, tedarik ve ilaç raporu takibi.
- Doktor sayfası, PDF rapor ve süreli paylaşım linki.
- Türkçe, İngilizce, Almanca. Açık / koyu tema.

Ayrıntılı özellik listesi ve teknik şartname: [docs/SPEC.md](docs/SPEC.md).

## Kendi sunucuna kur (self-hosted)

BKtiroid merkezi bir hizmet değildir; herkes kendi sunucusuna kurar.

**Gereksinimler:** PHP ≥ 8.2 (pdo_mysql, openssl, curl, mbstring, gmp, zip, gd/imagick),
MySQL ≥ 5.7 / MariaDB ≥ 10.4, HTTPS, 15 dakikada bir çalışabilen cron.
SSH, Composer veya Node.js gerekmez — sürüm paketleri `vendor/` ile birlikte gelir.

Kurulum rehberi (`docs/INSTALL`) v1.0 ile birlikte yayınlanacaktır.

## Gizlilik

- Veriler yalnızca senin sunucunda tutulur.
- Harici CDN, analitik veya izleme kodu kullanılmaz; fontlar ve kütüphaneler yereldir.

## Sorumluluk notu

**BKtiroid tıbbi tavsiye vermez. Doz ve tedavi kararları doktorunuza aittir.**

## Geliştirici

Bahadır KONDUR

<p>
  <img src="public/assets/brand/bkrobotech-logo.png" alt="BKroboTech" width="64">
  <br><em>by BKroboTech</em>
</p>

## Lisans

Henüz belirlenmedi (depo herkese açılırken karar verilecek).
