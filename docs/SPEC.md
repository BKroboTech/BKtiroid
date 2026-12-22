# BKtiroid — Proje Planı ve Teknik Şartname

> **BKtiroid · Tiroid Takip Defteri** — *by BKroboTech*
> Geliştirici: Bahadır KONDUR
> Belge sürümü: 1.0 · Hazırlanma tarihi: 9 Aralık 2026
> Başlangıç kod sürümü: **v0.0.0**
> Hedef ilk kararlı sürüm: **v1.0.0**

Bu belge, sohbet ortamında alınan tüm kararları içerir ve **Claude Code** ile projenin sıfırdan geliştirilmesi için tek kaynak olarak hazırlanmıştır. Bir konu burada yazmıyorsa varsayım yapma; geliştiriciye (Bahadır) sor.

---

## İçindekiler

1. Proje özeti
2. Kapsam ve yol haritası
3. Özellik listesi (v1.0)
4. Ekranlar
5. Tasarım sistemi
6. Teknik mimari
7. Veri modeli
8. İş kuralları
9. Bildirimler, cron ve iPhone Kestirmeler
10. Güvenlik ve gizlilik
11. Çoklu dil (TR / EN / DE)
12. Kurulum sihirbazı ve yapılandırma
13. Git, sürümleme ve otomatik yayın (CI/CD)
14. Belgeler
15. Geliştirme sırası (kilometre taşları)
16. Claude Code çalışma kuralları
17. Açık konular ve doğrulanacaklar
18. Ek A — Tahlil kataloğu ve birim dönüşümleri
19. Ek B — İlaç kataloğu (başlangıç verisi)

---

## 1. Proje özeti

### 1.1 Amaç
Total tiroidektomi sonrası her sabah levotiroksin (ör. Euthyrox) kullanan bir kişinin:
- ilacı **içip içmediğini anında görebilmesi**,
- **unuttuğunda uyarılması**,
- aldığı dozları, tahlil sonuçlarını, kutu stoğunu ve doz değişikliklerini **kayıt altında tutması**,
- bu bilgileri **doktoruyla kolayca paylaşabilmesi**

için geliştirilen kişisel bir web uygulaması.

### 1.2 Temel kararlar
| Konu | Karar |
|---|---|
| Uygulama adı | **BKtiroid** (B ve K büyük, "tiroid" küçük harf). Açılış alt başlığı: "Tiroid Takip Defteri" / "Thyroid Tracker" / "Schilddrüsen-Tagebuch" |
| İmza | "by BKroboTech" (Hakkında sayfası, açılış ekranı, PDF altbilgisi) |
| Kapsam | **Sadece tiroid ilacı (levotiroksin vb.)**. Vitamin, antibiyotik vb. bu uygulamanın kapsamı dışında; ileride ayrı uygulamalar olacak. |
| Platform | Web uygulaması (PWA). iPhone'da "Ana Ekrana Ekle" ile uygulama gibi çalışır. Android'de de çalışmalı. |
| Geliştiricinin kendi kurulumu | Geliştiricinin kendi alan adında (paylaşımlı hosting, DirectAdmin) — **adres depoya ve koda yazılmaz, ayar dosyasından okunur.** |
| Dağıtım modeli | Açık kaynak, **herkes kendi sunucusuna kurar** (self-hosted). Merkezi bir hizmet YOK. |
| Diller | Türkçe (varsayılan), İngilizce, Almanca |
| Kod deposu | GitHub, **gizli (private)** depo. v1.0 sonrası herkese açılabilir; bu yüzden ilk günden "herkese açıkmış gibi" çalışılır. |
| Başlangıç sürümü | v0.0.0, Semantik Sürümleme |

### 1.3 Kullanım senaryosu (kısa)
Kullanıcı sabah uyanır, uygulamayı açar. Üstteki büyük kart "Bugün alınmadı" der. 150 ve 50 mcg tablet butonlarına dokunur → kart "Alındı · 08:12 · 200 mcg" olur, kahvaltı geri sayımı başlar. Unutursa 07:30'da bildirim, 09:30'da hâlâ kayıt yoksa iPhone Kestirmeler üzerinden sesli uyarı gelir. Kutu azalınca "eczaneye uğra" uyarısı alır. Doktora gitmeden önce Doktor sayfasından PDF rapor alır veya süreli paylaşım linki gönderir.

---

## 2. Kapsam ve yol haritası

### 2.1 v1.0 kapsamında
Bölüm 3'teki tüm özellikler (F01–F37).

### 2.2 v1.0 kapsamı DIŞINDA (bilinçli olarak)
- Belirti (semptom) takibi — **istenmedi, eklenmeyecek.**
- PDF'ten tahlil değerlerini otomatik okuma (v1.x adayı; önce e-Nabız PDF formatı).
- Docker kurulumu (v1.x adayı).
- Vitamin / diğer ilaçlar (ayrı uygulama).
- Topluluk, forum, eğitim içerikleri, diyet/tarif, uzman bulma, puan-rozet sistemi.
- Çoklu kullanıcı (uygulama tek kişiliktir; ancak veritabanında `user_id` alanları tutulur ki ileride gerekirse genişletilebilsin).
- İlaç etkileşim kontrolü.

### 2.3 v1.x adayları
- v1.1: PDF'ten tahlil okuma (e-Nabız), Docker kurulumu
- Sonrası: kullanıcı geri bildirimine göre

---

## 3. Özellik listesi (v1.0)

Her özellik bir kimlik numarası taşır (F01…). Commit mesajlarında ve CHANGELOG'da bu numaralara atıf yapılabilir.

### A. Her sabah
**F01 — Tek dokunuşla doz kaydı**
- Ana ekranda, kullanıcının seçtiği tablet dozları buton olarak görünür (ör. 50, 100, 150).
- Bir butona dokunmak = o tabletten 1 adet alındı kaydı. Birden fazla butona dokunulabilir; günün toplamı otomatik hesaplanır ("Bugün 200 mcg").
- **Tarih ve saat otomatik kaydedilir.** Kullanıcı "Saati düzenle" ile alım saatini değiştirebilir (ör. 07:00'de içip 08:00'de girdiyse).
- *(v0.2.0'da uygulanan ayrıntılar)* Bugün ekranı A2 taslağına göre: günlük doz, hangi tabletten kaç adet alındığı olarak girilir (ör. 150 × 1 + 50 × 1 = 200 mcg); her tablet kontrol listesinde bir satırdır. "Aldım" henüz işaretlenmemiş tüm planlı tabletleri kaydeder. Plan dışı tablet "Başka tablet ekle" çiplerinden kaydedilir. "Saati düzenle" yalnızca bugünün kayıtlarını değiştirir, gelecekteki saat girilemez (`source = 'edit'`). Seri ve gün hesabı için takip başlangıcı, ilk ilaç seçildiği gündür (`tracking_started_on` ayarı).

**F02 — Bugünün durum kartı (görsel)**
- Ekranın en dikkat çekici öğesi. Dolan bir halka (günün hedef dozuna göre yüzde), büyük toplam doz yazısı, durum etiketi.
- Durumlar: *Alınmadı* (turuncu vurgulu uyarı), *Kısmi* (hedefin altında), *Tamam* (hedef doz alındı, onay animasyonu), *Hedefin üstünde* (uyarı rengi).
- Seri sayacı ("12 gündür aksatmadan") kartta görünür.
- Görsel olarak çekici olmalı; onay animasyonu kısa ve hafif (`prefers-reduced-motion` desteklenmeli).

**F03 — Çift doz koruması**
- Aynı gün, aynı tablet dozu ikinci kez eklenmek istenirse onay penceresi: "Bugün bu tableti zaten kaydettin (08:12). Yine de eklensin mi?"
- Günün toplamı hedef dozu aşacaksa ayrıca uyarı.
- *(v0.2.0)* Planda aynı tabletten birden fazla varsa (ör. 2 × 100) plan içindeki tekrar sorulmaz; onay, plandaki adet aşıldığında istenir.

**F04 — Geri alma**
- Son eklenen kayıt "Geri al" ile silinebilir. Bugünün kayıtları tek tek silinebilir. Silme işlemi kutu stoğunu da geri artırır.

**F05 — Kahvaltı bekleme sayacı**
- Günün ilk doz kaydıyla birlikte geri sayım başlar ("Kahvaltıya 24 dk").
- Süre dolunca bildirim: "Kahvaltı yapabilirsin."
- Süre ayarlardan değiştirilebilir (varsayılan 30 dk; kullanıcı doktorunun önerisine göre ayarlar). Kapatılabilir.
- *(v0.6.0)* Sayaç günün ilk doz kaydının alım saatinden başlar; Bugün ekranında koyu şerit olarak görünür ("Kahvaltıya 24 dk" → "Kahvaltı yapabilirsin") ve bitişten 1 saat sonra kaybolur. Süre 5–180 dk. Bildirim cron ile gider; kayıt, bekleme bittikten sonra girildiyse ya da cron bitişten 1 saatten fazla geç kaldıysa bildirim gönderilmez. İstemci tarafı zamanlama v0.9.0'a (PWA cilası) bırakıldı.

### B. Hatırlatma
**F06 — Hatırlatma bildirimi**
- Belirlenen saate kadar (varsayılan 07:30) günün kaydı yoksa web push bildirimi gönderilir.
- *(v0.6.0)* Hatırlatma, hatırlatma saatinden sonraki 3 saat içinde, günün hiç kaydı yoksa ve günün hedef dozu varsa günde bir kez gönderilir. Bildirimler `minishlink/web-push` (+ Guzzle) ile gönderilir; cihaz Ayarlar › Hatırlatma ve bildirimler'den "Bu cihazda bildirimleri aç" ile eklenir. Süresi dolan abonelikler (404/410) silinir. Service worker (`/sw.js`) şimdilik yalnızca bildirim gösterir; önbellek yoktur.

**F07 — Erteleme**
- "10 dakika sonra hatırlat" seçeneği (süre ayarlanabilir, varsayılan 10 dk). Bildirimden uygulama açılır, ekranda "Ertele" butonu bulunur. (iOS web push'ta bildirim üzerindeki aksiyon butonları desteklenmeyebilir — bkz. Bölüm 17.)
- *(v0.6.0)* "Ertele" yalnızca Bugün kartında, doz hiç kaydedilmemişken görünür; süre 5–60 dk. Erteleme günün hatırlatmasının yerine geçer, bir kez gönderilir; yeni erteleme bekleyen eskisinin yerine geçer; doz kaydedilince bekleyen erteleme iptal olur. Bildirim bir sonraki cron çalışmasında (en fazla ~15 dk gecikmeyle) gider. Bildirim üzerinde eylem düğmesi yoktur.

**F08 — Sesli son uyarı (iPhone Kestirmeler)**
- Son uyarı saatinde (varsayılan 09:30) hâlâ kayıt yoksa, iPhone Kestirmeler otomasyonu sunucudaki durum adresini sorgular ve sesli uyarı verir. Ayrıntı: Bölüm 9.3.
- *(v0.6.0)* Son uyarı saati hatırlatma saatinden sonra olmalıdır; yalnızca Kestirmeler kurulumunda kullanılır (sunucu bu saatte push göndermez).

**F09 — Tahlil ve randevu hatırlatıcısı**
- "Bir sonraki tahlil" ve "Doktor randevusu" tarihleri (ve isteğe bağlı saat/not) girilir.
- Varsayılan: 3 gün önce ve aynı gün sabah bildirim. Doktor sayfasında görünür.
- *(v0.6.0)* Kayıtlar `/appointments` sayfasından (Ayarlar ve Tahliller'deki "Yaklaşan tahlil ve randevu" kartından) eklenir ve silinir; tarih bugünden önce olamaz, saat ve not isteğe bağlıdır. Bildirimler 3 gün önce ve aynı gün, hatırlatma saatinden itibaren günde bir kez gider. Doktor sayfasındaki görünüm v0.7.0'da. Hatırlatma durumu `notifications_log` ile tutulur.

### C. Geçmiş
**F10 — Takvim**
- Hafta / Ay / Yıl görünümleri. Her gün renkli:
  - Mavi: hedef doz alındı
  - Turuncu: farklı doz alındı (hedeften farklı)
  - Kırmızı: atlandı (hiç kayıt yok)
  - Gri: gelecek / takip başlangıcından önce
- Bugün ayrıca çerçeveyle vurgulanır. Güne dokununca o günün ayrıntısı (saat, tabletler, toplam) ve "Düzenle".
- *(v0.3.0)* Henüz alınmamış bugün "Henüz alınmadı" (turuncu çerçeve) olarak gösterilir ve özetlere katılmaz. Haftalar Pazartesi'den başlar. Yıl görünümünde aya dokununca o ay açılır. Ay görünümünün altında son 5 haftalık ısı haritası (R4 taslağı) yer alır.

**F11 — Özetler (seçili dönem için)**
- Alınan gün / toplam gün (ör. 8/9)
- **Atlanan gün sayısı**
- **Şu anki kesinti** (bugün dahil arka arkaya kaç gündür alınmadı)
- **En uzun kesinti** (dönem içindeki en uzun ardışık atlanan gün sayısı)
- Ortalama günlük doz
- Düzenlilik yüzdesi
- *(v0.3.0)* Düzenlilik = alınan gün / takip edilen gün (bugün henüz alınmadıysa sayılmaz). Ortalama doz yalnızca ilaç alınan günler üzerinden hesaplanır. "Şu anki kesinti" dünden geriye sayılır; bugün, son uyarı saati (`final_alert_time`) geçtiyse ve hâlâ kayıt yoksa eklenir.

**F12 — Seri sayacı**
- Arka arkaya hedef dozun alındığı gün sayısı. "Farklı doz" günü seriyi bozmaz ama "atlanan gün" bozar.

**F13 — Geçmiş düzenleme**
- Son 7 gün (ayarlanabilir sabit; varsayılan 7) düzenlenebilir: kayıt eklenebilir, saat değiştirilebilir, silinebilir. Daha eski günler salt okunur.
- Geriye dönük eklenen kayıtlar `source = 'backfill'` olarak işaretlenir.
- *(v0.3.0)* Düzenleme penceresi `edit_window_days` ayarıdır (bugün dahil son 7 gün). Gün sayfasında: "Plana göre alındı olarak işaretle" (saatle), tek tablet ekleme, saat düzenleme ve silme. Saat verilmezse hatırlatma saati kullanılır; bugün için gelecekteki saat girilemez. Çift doz onayı (§8) geçmiş günlerde de aynı kuralla istenir. Takip başlangıcından önceki bir güne kayıt eklenirse takip başlangıcı o güne çekilir.

### D. Tahliller
**F14 — Elle tahlil girişi**
- Alanlar: tahlil türü (listeden), değer, birim, referans alt/üst, **tahlil tarihi ve saati (kullanıcı girer)**, laboratuvar/hastane (isteğe bağlı), not (isteğe bağlı).
- Bir tahlil oturumu (aynı tarih/saat, aynı belge) içinde birden fazla değer girilebilmeli.
- *(v0.5.0)* Bir kayıtta en fazla 8 değer girilir; oturum sayfasından sonradan değer, belge eklenebilir, tarih/laboratuvar/not düzenlenebilir, değer veya oturumun tamamı (belgeleriyle) silinebilir. Değersiz ama belgeli oturum kaydedilebilir. Değer "4,8", "4.8" veya "<0,2" / ">1000" biçiminde girilir (karşılaştırma işareti ayrı saklanır). Tarih ve saat gelecekte olamaz.
- *(v0.5.0)* Uygulama **varsayılan referans aralığı vermez** (aralıklar laboratuvara göre değişir). Bir tahlil için en son girilen aralık, tercih edilen birime çevrilerek hatırlanır ve sonraki girişte öneri olarak doldurulur. "Aralık dışı" yalnızca o sonuçla birlikte girilen aralığa göre işaretlenir; yorum yapılmaz.

**F15 — Sonuç belgesi ekleme**
- PDF veya fotoğraf (JPG/PNG/HEIC→JPG) yüklenir ve ilgili tahlil oturumuna bağlanır. Daha sonra görüntülenebilir/indirilebilir.
- v1.0'da değerler belgeden **otomatik okunmaz**; elle girilir. "PDF'ten oku" seçeneği arayüzde "yakında" olarak görünebilir.
- *(v0.5.0)* HEIC yalnızca sunucuda Imagick HEIC okuyabiliyorsa JPG'ye çevrilerek kabul edilir; aksi halde kullanıcıdan JPG istenir. Belgeler yalnızca sahibine, `Cache-Control: no-store` ve kısıtlı CSP ile tarayıcıda açılarak servis edilir.

**F16 — Tahlil kataloğu**
- Hazır liste (Ek A): TSH, Serbest T4, Serbest T3, Tiroglobulin, Anti-Tiroglobulin, Kalsiyum, Parathormon, D Vitamini.
- Kullanıcı özel tahlil ekleyebilir (ad, birim, varsayılan referans aralığı).
- Kullanıcı hangi tahlillerin listede/grafikte görüneceğini seçebilir.

**F17 — Grafik**
- Her tahlil için zaman serisi grafiği; referans aralığı açık renkli bant olarak; aralık dışı değerler vurgulu.
- Grafiğin altında aynı zaman ekseninde **doz şeridi** (hangi dönemde kaç mcg kullanıldığı).
- Grafik sunucuda **SVG** olarak çizilir (kütüphane ve JavaScript gerekmez; aynı grafik PDF raporda ve paylaşım görünümünde de kullanılır). *(Karar, 10 Aralık 2026: Chart.js yerine sunucu tarafı SVG.)*

**F18 — Birim eşitleme**
- Farklı laboratuvarların farklı birimleri (ör. sT4 ng/dL ↔ pmol/L) otomatik dönüştürülür. Grafik her tahlil için tek bir "tercih edilen birim"de çizilir.
- **Orijinal değer ve birim her zaman saklanır**, normalize edilmiş değer ayrı sütunda tutulur. Dönüşüm katsayıları: Ek A.

**F19 — Kilo takibi**
- Tarih, kilo (kg), isteğe bağlı not. Tahliller sayfasında "Kilo" sekmesi olarak, doz şeridi ile birlikte grafik.
- *(v0.5.0)* Kilo 20–400 kg aralığında, bir ondalıkla saklanır; saat de girilir. Kayıt silinebilir.
- *(v0.5.0)* Tahliller ekranındaki yaklaşan randevu kartı (F09) bildirimlerle birlikte v0.6.0'da gelir.

### E. İlaç ve doz
**F20 — İlaç seçimi (katalog + elle ekleme)**
- Ayarlar/İlacım'da ilaç **listeden seçilir** (Ek B: Euthyrox, Levotiron, …). Seçilince o ilacın **piyasadaki tablet dozları (µg/mcg) otomatik gelir.**
- Listede olmayan ilaç **elle eklenebilir** (ad + dozlar).
- İlaç kataloğu kodda değil, ayrı bir veri dosyasında tutulur (`data/medications.json`); her kaydın kaynağı ve son doğrulama tarihi vardır.

**F21 — Tablet dozları seçimi**
- Gelen dozlardan kullanıcı elindekileri işaretler; **ana ekranda sadece işaretlenenler görünür.** Listede olmayan doz elle eklenebilir.
- *(v0.2.0)* Günlük dozda kullanılan tablet işareti kaldırılamaz (önce günlük doz değiştirilir). İlaç değiştirilince eski ilaç `ended_on` ile kapanır, aynı dozdaki tablet işaretleri yeni ilaca taşınır ve günlük doz yeniden girilir. v0.2.0 yalnızca "her gün aynı" planı yazar; haftalık / gün aşırı plan F22 ile (v0.3.0) gelir.

**F22 — Doz planı (güne göre farklı doz)**
- Varsayılan: her gün aynı hedef doz (ör. 200 mcg).
- Haftanın günlerine göre farklı hedef (ör. Pzt–Cum 200, Cmt–Paz 150) veya "gün aşırı" (A/B dönüşümlü) planı tanımlanabilir.
- Plan bir başlangıç tarihiyle kaydedilir. Takvim ve düzenlilik hesapları **o günün plandaki hedefine göre** yapılır; planlı düşük doz "farklı doz" sayılmaz.
- *(v0.3.0)* Her plan, tablet bileşimi olarak saklanır: her gün aynı (`all`), haftanın günleri (ISO 1 = Pzt … 7 = Paz) veya A/B. A günü, planın başlangıç günüdür; aradaki gün farkı çiftse A, tekse B. Her gün (ve A/B'nin her biri) için en az bir tablet gerekir. Başlangıç tarihi geçmiş olabilir (en fazla 1 yıl ileri); aynı tarihli plan yeniden kaydedilirse üzerine yazılır. Gelecekte başlayacak bir planda kullanılan tablet işareti de kaldırılamaz.

**F23 — Doz ve ilaç değişikliği bilgisi**
- Her doz planının ve ilacın **başlangıç tarihi** tutulur. Ekranda: "200 mcg/gün — 14 Kasım 2026'dan beri · 25 gün".
- Değişiklikler zaman çizelgesi olarak listelenir (eski → yeni, tarih, not; ör. "TSH yüksek, doktor artırdı").
- İlaç markası değişirse (ör. Euthyrox → Levotiron) bu da aynı çizelgede kayıt altına alınır.
- Hiç değişiklik yoksa **"Değişim yok"** yazar; ilk başlangıç tarihi yine görünür.
- *(v0.3.0)* Değişiklikler `change_events` tablosunda tutulur (`plan` / `medication`, eski ve yeni değer JSON). Plan kaydedildiğinde, bir önceki günün planıyla hedefler farklıysa olay yazılır; aynıysa yazılmaz. Aynı gün aynı türden ikinci olay öncekinin yerine geçer. v0.2.0'da kaydedilmiş planlar için çizelgede başlangıç satırı ilk plandan üretilir.

### F. Kutu ve tedarik
**F24 — Stok ve uyarı limiti**
- Her tablet dozu için kutuda kalan adet tutulur. Doz kaydı stoktan düşer, geri alma stoğa ekler.
- Her doz için **uyarı limiti** (adet; varsayılan 10). Kalan adet limite ulaşınca uyarı başlar (ana ekranda şerit + günlük bir bildirim).
- Ayrıca "≈ kaç gün yeter" tahmini (doz planına göre) gösterilir.
- *(v0.4.0)* Stok, etkin ilacın tablet dozu başına tutulur (`inventory`). Kullanıcı "Stoğu düzelt" ile kutudaki adedi sayıp girer; bundan sonra her doz kaydı (geriye dönük olanlar dahil) stoktan düşer, kayıt silme ve "Geri al" geri ekler. Stok, kullanıcı hiç saymadan ve tedarik girmeden ya da sıfırın altına düştüğünde "Stok bilgisi eksik" olarak gösterilir ve uyarı üretmez. ≈ gün = stok / o tabletin plandaki ortalama günlük adedi (haftalık planda 7 günün, A/B'de iki günün ortalaması), aşağı yuvarlanır. Bugün ekranındaki şerit yalnızca planda kullanılan tabletler için çıkar. İlaç markası değişince yeni ilacın tabletleri stoksuz başlar. Günlük stok bildirimi F05–F08 ile (v0.6.0) gelir.

**F25 — Tedarik girişi**
- "Tedarik ekle": tablet dozu, adet, **tarih ve saat otomatik** (düzenlenebilir), **eczane adı**, **fiyat** (+ para birimi, varsayılan TRY), not.
- Eczane adı daha önce girilenlerden önerilir (otomatik tamamlama).
- Tedarik geçmişi listelenir.
- *(v0.4.0)* Tedarik tarihi ve saati gelecekte olamaz. Fiyat "84,90", "84.90" veya "1.234,50" biçiminde girilebilir; para birimi TRY, EUR, USD, GBP (varsayılan son kullanılan, ilk seferde TRY). Yanlış girilen tedarik silinebilir; adedi stoktan geri düşülür. Eczane önerileri son kullanılandan başlayarak listelenir.

**F26 — İlaç raporu**
- Raporun **başlangıç ve bitiş tarihi** (isteğe bağlı rapor no / not).
- Bitişe 30 gün kala (ayarlanabilir) "raporu yenilet" uyarısı. Kutu ve tedarik ekranında kalan gün sayısı görünür.
- *(v0.4.0)* Ekranda bitişi en geç olan rapor gösterilir; "Yeni rapor" ile yenisi eklenir, eskisi kayıtta kalır. Uyarı günü (`prescription_warn_days`, 0–365) rapor formundan değiştirilir. Uyarı, bitişe N gün kala başlar; bitiş günü "Bugün son gün", sonrasında "Süresi doldu" yazar.

### G. Doktor
**F27 — Doktor sayfası**
- Tek ekranda: güncel ilaç ve doz + başlangıç tarihi, doz değişikliği geçmişi, seçili dönem (varsayılan son 90 gün) düzenlilik / atlanan gün / en uzun kesinti, son tahliller ve belgeleri, kilo eğilimi, yaklaşan tahlil/randevu.
- Muayenede telefondan göstermek için tasarlanmıştır (büyük, okunaklı).
- *(v0.7.0)* Alt menüdeki "Doktor" sekmesi `/doctor`. Dönem seçimi 30 / 90 / 180 / 365 gün (varsayılan 90). Tahlil bölümünde sonucu olan her görünür test için son değer, referans, ölçüm sayısı ve (2+ ölçümde) Tahliller ekranındaki grafik + doz şeridi gösterilir. Belgeler son 10 dosyadır. PDF ve paylaşım işlemleri sayfanın üstündeki "Doktora göster" kartında katlanır bölümlerdir. Uygulama değerleri yorumlamaz.

**F28 — PDF rapor**
- Seçilen tarih aralığı için PDF: kimlik bölümü (kullanıcının girdiği ad — isteğe bağlı), ilaç/doz ve değişiklikler, günlük doz tablosu, düzenlilik özeti, tahlil tabloları ve grafikleri, kilo, altbilgide "BKtiroid · by BKroboTech" ve sorumluluk notu.
- Seçilen dilde üretilir. İndirilebilir ve paylaşılabilir (iOS paylaşım menüsü ile WhatsApp vb.).
- *(v0.7.0)* dompdf ile sunucuda üretilir; yazı tipi pakete gömülü DejaVu Sans (Türkçe/Almanca karakterler), uzak kaynak kapalı. Renkler `tokens.css`'in açık tema değerlerinden okunur. Aralık en fazla 366 gün, bitiş en geç bugün; varsayılan son 90 gün. Ad olarak hesaptaki ad kullanılır (boşsa yazılmaz). Tahlil ve kilo tablolarında yalnızca aralıktaki ölçümler, grafikte tüm geçmiş yer alır. Günlük tablo yeniden eskiye sıralıdır.

**F29 — Süreli paylaşım linki**
- "Doktorla paylaş" → rastgele, tahmin edilemez bir link üretir (ör. `/s/AbC…`), geçerlilik süresi seçilir (1 / 7 / 30 gün; varsayılan 7).
- Link **salt okunur** Doktor sayfası görünümünü açar; PIN gerekmez; uygulamanın geri kalanına erişim yoktur.
- Süre dolunca otomatik kapanır; kullanıcı istediği an **iptal edebilir**. Aktif linkler Doktor sayfasında listelenir.
- Ayrıntılı güvenlik kuralları: Bölüm 10.4.
- *(v0.7.0)* Link oluşturulduğunda **yalnızca bir kez** gösterilir (yalnızca hash saklandığı için sonradan görüntülenemez); kopyala ve destekleyen cihazlarda paylaş düğmesi. Paylaşım görünümü hastanın dilinde açılır, dönem seçimi yapılabilir; formlar ve uygulama bağlantıları yoktur.

### H. Güvenlik, yedek ve düzen
**F30 — Giriş: şifre + PIN**
- İlk girişte / yeni cihazda hesap şifresi; cihaz hatırlanır. Sonraki açılışlarda 4 haneli PIN.
- "PIN'i unuttum → şifreyle gir".

**F31 — Aylık e-posta yedeği**
- Her ayın 1'inde, önceki ayın rapor PDF'i + tam veri yedeği **şifreli ZIP** olarak kullanıcının e-postasına gönderilir (yedek şifresi ayarlardan belirlenir). Açılıp kapatılabilir.
- *(v0.8.0)* ZIP AES-256 ile şifrelenir. Sunucu AES'i desteklemiyorsa veya yedek şifresi yoksa **hiçbir şey gönderilmez** (sağlık verisi şifresiz e-postayla çıkmaz); Ayarlar › Yedekleme'de nedeni görünür. Yedek şifresi (en az 8 karakter) cron'un kullanabilmesi için hash'lenmez; veritabanında yalnızca `APP_KEY` ile şifrelenmiş hali (AES-256-GCM) durur ve tam yedeğe girmez. Cron, gönderilmemiş önceki ay için ayın 1'inden itibaren dener; başarısız denemeden sonra 24 saat bekler. ZIP 20 MB'ı geçerse ekler (belge dosyaları) çıkarılır ve e-postada belirtilir. "Şimdi gönder" ile elle tetiklenebilir. Windows'un yerleşik ZIP aracı AES açamaz; 7-Zip vb. gerekir (ekranda not).

**F32 — Dışa / içe aktarma (tam yedek)**
- Tüm veriler + ekler tek bir dosya (ZIP içinde JSON + ekler) olarak indirilebilir.
- Aynı dosyadan geri yükleme (içe aktarma) yapılabilir; işlem öncesi uyarı ve otomatik bir güvenlik yedeği alınır. Şema sürümü kontrol edilir.
- *(v0.8.0)* Dosya: `manifest.json` (uygulama, biçim, sürüm, şema = son geçiş adı, tarih) + `data.json` (kullanıcının tabloları) + `attachments/`. Yedeğe ilaç, doz planları ve kayıtları, değişiklikler, stok, tedarik, eczaneler, raporlar, tahliller, belgeler, kilo, randevular, ayarlar ve profil (ad, dil, tema, saat dilimi) girer. Giriş bilgileri, hatırlanan cihazlar, bildirim abonelikleri, Kestirmeler ve paylaşım linkleri, bildirim geçmişi **girmez** ve geri yüklemede **olduğu gibi kalır**. Geri yükleme kullanıcının mevcut verisini tek işlemde (transaction) siler ve yedekteki kayıtları aynı kimliklerle yazar; belgeler yeniden doğrulanıp yeni adla saklanır. Yedek şeması uygulamanınkinden yeniyse reddedilir; eskiyse yalnızca ortak sütunlar yazılır. Şifreli ZIP (aylık yedek) şifre girilerek de geri yüklenebilir. Geri yükleme öncesi ve sürüm güncellemesiyle geçiş uygulanmadan önce `storage/backups/` altına güvenlik yedeği alınır; son 5 güvenlik yedeği tutulur ve Ayarlar'dan indirilebilir. Ekleri kötüye kullanıma karşı: yalnızca beklenen dosya adları, en çok 2000 dosya ve 500 MB açılmış boyut.

**F33 — Excel (CSV) dışa aktarma**
- Doz kayıtları, tahliller, kilo, tedarikler ayrı CSV dosyaları (ZIP içinde). UTF-8 BOM ile (Excel Türkçe karakterleri doğru açsın), ayraç dile göre (`;` TR/DE, `,` EN).
- *(v0.8.0)* Başlıklar ve tarih/ondalık biçimi arayüz dilinde; saatler yerel saat. Değer `=`, `+`, `-`, `@` ile başlayan metin hücrelerinin başına `'` eklenir (formül enjeksiyonuna karşı). Tahlil CSV'si aralık dışı işareti içermez (yorum yok).

**F34 — Tema**
- Otomatik (sistem ayarı) / Açık / Koyu. Elle seçim kalıcıdır.
- *(v0.8.0)* Ayarlar ana ekranında "Görünüm" kartı; seçim hesapta (`users.theme`) saklanır, tüm cihazlarda geçerlidir. Giriş/PIN ekranları koyu (v1.2.0'da değişti), paylaşım görünümü sistem ayarını izler.
- *(v1.1.0)* Tema ayrıca ana sekmelerin üst çubuğundaki üç düğmeli grupla seçilir: Sistem (🖥) · Açık (☀) · Koyu (🌙). Seçili düğme dolgulu görünür; dokununca sayfa yenilenmeden uygulanır ve `users.theme`'e kaydedilir. JavaScript yoksa form gönderilir ve aynı sayfaya dönülür. Ayarlar'daki "Görünüm" kartı yerinde kalır.
- *(v1.2.0)* Aynı üç düğme giriş (e-posta + şifre) ve PIN ekranlarında da bulunur. Bu ekranlar artık sabit koyu değildir: hatırlanan cihazda hesabın teması, tanınmayan cihazda çerezdeki son seçim (`bkt_theme`), o da yoksa sistem ayarı kullanılır. Giriş yapılmadan hesaba yazılmaz; seçim oturumda bekler, doğru şifre veya PIN'den sonra `users.theme`'e kaydedilir.

**F35 — Dil**
- TR / EN / DE. Tarih, saat, ondalık ayracı ve sayı biçimleri dile göre.
- *(v0.9.0)* Ayarlar ana ekranında "Dil ve bölge" kartı: dil (hesapta `users.locale`) ve saat dilimi (`users.timezone`, IANA listesi). Giriş ve PIN ekranlarında TR/EN/DE seçici (çerez). Uygulama manifesti de kullanıcının dilinde üretilir.
- *(v1.1.0)* Ana sekmelerin üst çubuğunda TR/EN/DE dil seçici: seçilince yalnızca `users.locale` değişir (saat dilimi korunur) ve aynı sayfa yeni dilde yeniden açılır. Ayarlar'daki "Dil ve bölge" kartı yerinde kalır.
- *(v1.2.0)* Giriş ve PIN ekranlarında TR/EN/DE bağlantılarının yerini üst çubuktaki dil seçici alır. Hatırlanan cihazda hesabın diliyle açılır; seçim doğru şifre veya PIN'den sonra `users.locale`'e kaydedilir.

**F36 — PWA**
- Manifest, simgeler, tam ekran açılış, servis çalışanı (service worker) ile temel önbellek. Çevrimdışıyken uygulama açılır ve "çevrimdışısın" der; çevrimdışı kayıt **v1.0'da yok** (bkz. Bölüm 17).
- *(v0.9.0)* Servis çalışanı yalnızca statik dosyaları (CSS, JS, font, simge) ve kişisel veri içermeyen `/offline` sayfasını önbelleğe alır; sayfalar her zaman ağdan gelir, ağ yoksa `/offline` gösterilir. Önbellek adı sürüme bağlıdır, yeni sürümde eskisi silinir. Servis çalışanı giriş yapılmış sayfalarda ve giriş ekranlarında kaydedilir (paylaşım görünümünde değil). Açık sayfada bağlantı koparsa üstte "Çevrimdışısın" şeridi çıkar. Manifest `/manifest.webmanifest` sunucuda üretilir (dil, Bugün / Takvim / Tahliller / Doktor kısayolları). Kahvaltı sayacı sayfa açıkken bitince bildirim izni varsa cihazda bildirim gösterilir; cron bildirimiyle aynı etiketi taşır, ikisi üst üste binmez.

**F37 — Kurulum sihirbazı**
- Bölüm 12.

---

## 4. Ekranlar

Görsel taslaklar (geliştirici referansı): https://claude.ai/artifact/6sABbADgWcG3MXHPXp3D5U
- **Onaylanan akış (9 Aralık 2026):** "Uygulamayı açınca · tıklanabilir akış" satırı — `A1-Giris` (PIN) ve `A2-Bugun` (birleşik Bugün ekranı). **Bugün ekranı bu iki taslağa göre yapılır.**
- **Takvim:** "v3" satırındaki `R4` (uyum halkası + ısı haritası). **Bildirimler:** `R5`.
- **Diğer ekranlar** (Tahliller, Tahlil ekle, İlacım, Kutu, Doktor, Ayarlar): "v2" satırındaki taslaklar; yalnızca yeni alt menüyü kullanırlar.
- Taslaklarda henüz olmayan F09, F19, F22, F33 bu belgedeki tariflere göre eklenecek. Taslaklardaki tüm değerler örnek veridir.

**Alt menü:** beyaz, yuvarlatılmış ve gölgeli şerit: Bugün · Takvim · **ortada büyük turuncu "+" (hızlı ekle: doz, tedarik, tahlil, kilo)** · Tahliller · Doktor. İlacım ve Ayarlar'a üst sağdaki dişli simgesinden ve "+" menüsünden ulaşılır.

**Üst çubuk (v1.1.0, 22 Aralık 2026):** Bugün, Takvim, Tahliller ve Doktor sekmelerinde aynı üst çubuk bulunur.
- 1. satır: solda uygulama simgesi ve başlık (Bugün'de selamlama, diğer sekmelerde sekmenin adı); sağda dil seçici (TR/EN/DE, F35) ve üç düğmeli tema grubu (F34).
- 2. satır: solda alt bilgi (Bugün'de tarih ve seri, diğer sekmelerde sekmenin kendi alt bilgisi); sağda yazılı **⚙ Ayarlar** düğmesi. Önceki tek dişli simgesi tema düğmesiyle karıştığı için kaldırıldı.
- Üst boşluk (v1.1.2): tüm uygulama sayfalarının içeriği, iPhone durum çubuğunun altındaki puslu geçişe girmemek için güvenli alanın 28 px altından başlar (önceden 20 px).
- Sekmeye özgü düğmeler (Takvim hafta/ay/yıl, Tahliller "Tahlil ekle") üst çubuğun altında kalır. Veritabanı değişmez; tema ve dil hesaptaki mevcut alanlara yazılır.
- Giriş ve PIN ekranları (v1.2.0): sağ üstte dil seçici ve tema grubu bulunur, Ayarlar düğmesi bulunmaz (giriş yapılmadan açılamaz).

| # | Ekran | İçerik |
|---|---|---|
| 1 | **Bugün** (iki halli) | Üstte simge + "Günaydın" + tarih + seri + ayarlar düğmesi. **Doz alınmadan önce:** turuncu "SIRADAKİ DOZ" kartı — saat (07:30), kalan süre veya "1 / 2 tablet", ilaç ve hedef doz, büyük **"Aldım"** (tüm tabletleri işaretler) ve **"10 dk ertele"**. **Hedef doz tamamlanınca:** kart maviye döner, büyük yazıyla "İçtin mi? **Evet.**", alım saati ve doz, "Saati düzenle" ve "Geri al". Kartın altında **tablet kontrol listesi** (her tablet bir satır: işaret kutusu, ad, "Alındı 07:34" / "Bekliyor"; satıra dokunmak tek tableti işaretler). Ardından **kahvaltı sayacı** (koyu şerit) ve stok/rapor uyarı şeridi. |
| 2 | **Takvim** | Başlık + "Rapor paylaş"; haftalık daire şeridi (alınan günler mavi halka, bugün turuncu, gelecek kesikli); **uyum halkası** (%) + alınan / atlanan gün, en uzun ara, seri; **ısı haritası** (son 5 hafta, gün başına renkli kare); Hafta/Ay/Yıl görünümü ve gün ayrıntısı + "Düzenle" de korunur. |
| 3 | **Tahliller** | "Tahlil ekle"; tahlil seçici (çipler) + **"Kilo"** çipi; grafik + referans bandı + doz şeridi; son değerler listesi; sonuç belgeleri; **yaklaşan tahlil/randevu** kartı ve hatırlatıcı ekleme. |
| 4 | **Tahlil ekle** | "Elle giriş" / "PDF'ten oku (yakında)" sekmesi; tahlil türü, değer, birim, referans alt/üst, tarih, saat, laboratuvar, belge ekleme, Kaydet. Aynı oturuma birden fazla değer ekleme. |
| 5 | **İlacım · Doz** | Güncel ilaç ve hedef doz kartı ("…'dan beri · N gün"); **haftalık doz planı**; doz/ilaç değişikliği zaman çizelgesi (veya "Değişim yok"); elimdeki tabletler (ana ekranda görünecekler); ilaç değiştir (katalog + elle). |
| 6 | **İlacım · Kutu ve tedarik** | Doz başına kalan adet + uyarı limiti + ≈gün; "Tedarik ekle"; ilaç raporu (başlangıç → bitiş, kalan gün); son tedarikler (tarih, saat, eczane, fiyat). |
| 7 | **Doktor** | Özet kartı; tahliller + belgeler; yaklaşan tahlil/randevu; "PDF rapor al"; "Doktorla paylaş"; aktif paylaşım linkleri + "İptal et". Paylaşım linkinin açtığı salt okunur görünüm bu ekranın sadeleştirilmiş halidir. |
| 8 | **Ayarlar** | Hatırlatma (bildirim saati, son uyarı saati, erteleme süresi, kahvaltı bekleme süresi); Kestirmeler kurulum bilgisi (kişisel durum adresi + kopyala + yeniden oluştur); güvenlik (PIN, şifre, hatırlanan cihazlar); görünüm (Otomatik/Açık/Koyu); dil; yedekleme (aylık e-posta yedeği, yedek şifresi, dışa aktar, içe aktar, **Excel'e aktar**); Hakkında (sürüm, "by BKroboTech", lisans, sorumluluk notu). |
| 9 | **Giriş (PIN)** | Sağ üstte dil seçici ve tema düğmeleri (v1.2.0); simge; "BKtiroid · Tiroid Takip Defteri · by BKroboTech"; 4 nokta; tuş takımı; "PIN'i unuttum · şifreyle gir". |

Ek ekranlar: ilk kurulum sihirbazı, şifre ile giriş, ilk kullanım karşılama (ilaç seçimi + tablet seçimi + saatler + bildirim izni + ana ekrana ekleme rehberi).

---

## 5. Tasarım sistemi

Renkler BKroboTech logosundan alınmıştır. Tüm renkler, boşluklar ve yarıçaplar **tek bir CSS değişkenleri dosyasında** (`assets/css/tokens.css`) tutulur; tema değişikliği yalnızca bu dosyadan yapılabilmelidir.

### 5.1 Renkler
| Değişken | Açık tema | Koyu tema | Kullanım |
|---|---|---|---|
| `--bg` | `#EEF5FB` | `#0A1628` | Sayfa zemini |
| `--surface` | `#FFFFFF` | `#12233D` | Kartlar |
| `--ink` | `#14233F` | `#EAF2FB` | Ana metin |
| `--muted` | `#4A5B78` | `#9FB3CC` | İkincil metin |
| `--primary` | `#0B72B9` | `#1E8FE0` | Ana mavi (durum kartı, tam doz) |
| `--primary-ink` | `#0B5E99` | `#7CC0F5` | Mavi metin/bağlantı |
| `--accent` | `#F7821B` | `#F7821B` | Turuncu (seçili tablet, aktif sekme, birincil buton) |
| `--on-accent` | `#14233F` | `#0A1628` | Turuncu üstündeki yazı (**beyaz kullanılmaz**, kontrast yetersiz) |
| `--warn-bg` | `#FFF1E4` | `#3A2410` | Uyarı şeridi zemini |
| `--warn-ink` | `#8A3D06` | `#FFC48A` | Uyarı metni |
| `--miss` | `#C2362F` | `#E5534B` | Atlanan gün |
| `--line` | `#E3EDF6` | `#1C3354` | Ayırıcılar |
| `--nav` | `#14233F` | `#12233D` | Alt menü zemini |

Erişilebilirlik: metin kontrastı en az 4.5:1 (büyük metinde 3:1). Durumlar yalnızca renkle değil, ikon/etiketle de ayrılır.

### 5.2 Tipografi
- Yazı tipi: **Poppins** (400, 500, 600, 700, 800) — **yerel olarak barındırılır** (Google Fonts'tan yüklenmez; sağlık uygulamasında üçüncü taraf isteği istenmez).
- Ölçek: 11 / 12 / 13 / 14 / 15 / 18 / 22 / 26 / 36 / 64 px. Ana sayılar 800 ağırlık.

### 5.3 Biçim
- Kart yarıçapı 20–30 px; buton yarıçapı 14–20 px; çipler tam yuvarlak.
- Dokunma hedefleri en az 44×44 px.
- Alt menü: yuvarlatılmış koyu şerit, aktif sekme turuncu zeminli.
- İkonlar: satır içi SVG, çizgi stili (emoji kullanılmaz).
- **Uygulama simgesi (KİLİTLİ — seçenek A, 9 Aralık 2026):** mavi (`#0B72B9`) zemin üzerinde büyük bir takvim yaprağı (turuncu başlık, lacivert halkalar), takvimin üzerinde mavi tiroid bezi (gırtlak + soluk borusu + iki lob + köprü), sağ alt köşede turuncu çerçeveli saat; altında "**BK**tiroid" yazısı (BK turuncu, tiroid beyaz, Poppins 800, vektöre çevrilmiş). Küçük boyutlarda (favicon) yazı okunmadığı için **yazısız sade sürüm** kullanılır. **Hazır dosyalar `assets/icons/` altında** — iskelet kurulurken `public/assets/icons/` içine taşınmalı; simge değiştirilmez, yeniden çizilmez:
  - `icon.svg` — ana vektör kaynak (yazılı)
  - `favicon.ico` (16/32/48), `favicon.svg` — tarayıcı sekmesi (yazısız sade sürüm)
  - `apple-touch-icon.png` (180×180, köşesiz; iOS köşeleri kendisi yuvarlar) — iPhone "Ana Ekrana Ekle"
  - `icon-192.png`, `icon-512.png` — manifest, `purpose: "any"`; `icon-512.png` README başlığında da kullanılır (BKroboTech README şablonu, v1.1.1)
  - `icon-maskable-192.png`, `icon-maskable-512.png`, `icon-maskable.svg` — manifest, `purpose: "maskable"` (içerik güvenli alanda, %80)
  - `icon-1024.png` — tanıtım görselleri
  - Manifest: `theme_color` `#0B72B9`, `background_color` `#EEF5FB`, `display: "standalone"`, `name` "BKtiroid", `short_name` "BKtiroid". iOS için `apple-mobile-web-app-title` = "BKtiroid".
- Marka logosu: `public/assets/brand/bkrobotech-logo.png` (v0.0.0'da `assets/brand/`'dan taşındı) — yalnızca Hakkında sayfası, açılış ekranı imzası ve README'de "by BKroboTech" için; uygulama simgesi olarak kullanılmaz.

---

## 6. Teknik mimari

### 6.1 Sunucu ortamı (geliştiricinin kurulumu — referans)
- Güzel Hosting, **DirectAdmin**, paylaşımlı paket
- **PHP 8.3** (gmp, openssl, curl, mbstring aktif)
- MySQL / MariaDB
- Let's Encrypt SSL
- **Cron: en sık 15 dakikada bir**
- Dışarıya HTTPS (443) açık; Apple push sunucusuna erişim test edildi
- **SSH yok, sunucuda Composer yok** → bağımlılıklar CI'da kurulup `vendor/` ile birlikte yüklenir
- Node.js yok

Uygulama genel olarak **PHP ≥ 8.2 + MySQL ≥ 5.7 / MariaDB ≥ 10.4** olan herhangi bir paylaşımlı hostingde çalışmalıdır.

### 6.2 Teknoloji seçimleri
| Katman | Seçim | Not |
|---|---|---|
| Sunucu | **Sade PHP 8.2+**, framework yok | Basit, açık klasör yapısı; küçük bir yönlendirici (router) yazılabilir. |
| Veritabanı | MySQL/MariaDB, **PDO + hazırlanmış ifadeler** | `utf8mb4` |
| Arayüz | Sunucuda üretilen HTML + **sade JavaScript** (ES modülleri) | Build adımı gerekmez. |
| Grafik | **Sunucu tarafı SVG** (kendi kodumuz) | Kütüphane yok; PDF ve paylaşım görünümünde de çalışır. |
| PDF | **dompdf** (Composer) | Türkçe/Almanca karakterler için gömülü font (Poppins veya DejaVu). |
| Web push | **minishlink/web-push** (Composer, gmp gerektirir) | VAPID anahtarları kurulumda üretilir. |
| E-posta | PHP `mail()` veya SMTP (ayardan) — **PHPMailer** (Composer) | |
| Zip | PHP `ZipArchive` (AES şifreleme destekliyse şifreli yedek) | |

Harici CDN, analitik, izleme kodu **kullanılmaz.**

### 6.3 Önerilen klasör yapısı
```
/
├─ public/                 # Web kök dizini (domain buraya bakar)
│  ├─ index.php            # Tek giriş noktası (front controller)
│  ├─ manifest.webmanifest
│  ├─ sw.js                # Service worker
│  ├─ assets/ (css, js, fonts, icons, vendor)
│  └─ .htaccess            # Yönlendirme + güvenlik başlıkları
├─ app/
│  ├─ Controllers/  Services/  Repositories/  Views/
│  ├─ Support/ (Router, Auth, Csrf, I18n, Units, Dates)
│  └─ bootstrap.php
├─ lang/ tr.json en.json de.json
├─ data/ medications.json lab_tests.json
├─ database/migrations/    # 0001_init.sql, 0002_… (sıralı)
├─ cron/ run.php           # Tek cron girişi (tüm zamanlanmış işler)
├─ install/                # Kurulum sihirbazı (kurulumdan sonra kilitlenir)
├─ storage/ (uploads, backups, logs, cache)   # Web'den erişilemez
├─ config/config.example.php
├─ docs/ (INSTALL, USER_GUIDE — tr/en/de)
├─ .github/workflows/ (ci.yml, deploy.yml)
├─ composer.json  CHANGELOG.md  README.md  LICENSE (sonra)  .gitignore
```
Paylaşımlı hostingde domain kök dizini `public/` olarak ayarlanamıyorsa, `storage/` ve `config/` için `.htaccess` ile erişim engellenir ve kurulum rehberinde iki seçenek anlatılır.

### 6.4 Saat dilimi
Kullanıcının saat dilimi ayarlardan seçilir (varsayılan `Europe/Istanbul`). "Gün" hesapları her zaman bu dilimdeki yerel tarihe göre yapılır. Veritabanında zaman damgaları UTC saklanır.

---

## 7. Veri modeli

Tüm tablolarda `id`, `created_at`, `updated_at` (UTC). Kullanıcıya bağlı tablolarda `user_id` (v1.0'da tek kullanıcı). Tablo/kolon adları İngilizce.

| Tablo | Amaç / önemli alanlar |
|---|---|
| `schema_migrations` | Uygulanan geçişler |
| `users` | ad (isteğe bağlı), e-posta, `password_hash`, `pin_hash`, dil, tema, saat dilimi |
| `devices` | hatırlanan cihazlar (token hash, ad, son görülme) |
| `settings` | anahtar-değer (hatırlatma saatleri, erteleme, kahvaltı süresi, düzenleme penceresi, rapor uyarı günü, e-posta yedeği açık/kapalı, CSV ayracı …) |
| `medications` | kullanıcının ilacı: katalog kimliği veya elle ad, etken madde, `started_on`, `ended_on` |
| `medication_strengths` | ilaç başına doz (µg), `enabled` (ana ekranda), `is_custom`, sıralama |
| `dose_plans` | `effective_from`, plan türü (`daily` / `weekly` / `alternate`), plan JSON (ör. gün → hedef µg), not |
| `dose_logs` | `local_date`, `taken_at`, `strength_id`, `quantity` (varsayılan 1), `source` (`tap`/`backfill`/`edit`), not |
| `change_events` | doz planı / ilaç / marka değişikliği zaman çizelgesi: tür, eski, yeni, tarih, not |
| `inventory` | strength başına `count`, `warn_limit` |
| `supplies` | strength, adet, `supplied_at`, eczane, fiyat, para birimi, not |
| `pharmacies` | otomatik tamamlama için eczane adları |
| `prescriptions` | ilaç raporu: başlangıç, bitiş, no, not |
| `lab_tests` | katalog + özel tahliller: kod, ad (çok dilli anahtar), tercih edilen birim, varsayılan ref., görünür mü |
| `lab_sessions` | tahlil oturumu: `taken_at`, laboratuvar, not |
| `lab_results` | oturum, test, `value`, `unit`, `value_normalized`, `ref_low`, `ref_high`, `comparator` (`<`, `>`, `=`) |
| `attachments` | dosya yolu (storage içinde), tür, boyut, sha256, bağlı oturum |
| `weights` | `measured_at`, kg, not |
| `appointments` | tür (`lab`/`doctor`), tarih-saat, not, hatırlatma durumu |
| `share_links` | `token_hash`, `expires_at`, `revoked_at`, kapsam (gün sayısı), son açılma, açılma sayısı |
| `push_subscriptions` | endpoint, anahtarlar, cihaz |
| `notifications_log` | tür, hedef gün, gönderim zamanı (aynı bildirimin tekrar gitmemesi için) |
| `snoozes` | erteleme bitiş zamanı |
| `shortcut_tokens` | Kestirmeler durum adresi için token hash |
| `backup_log` | yedek türü, zaman, sonuç |

Not: Tahlil "<0,2" gibi değerler `comparator` alanıyla saklanır.

---

## 8. İş kuralları

1. **Günün hedef dozu**: o tarihte geçerli `dose_plans` kaydına göre belirlenir.
2. **Gün durumu**:
   - Kayıt yok → *atlandı* (yalnızca takip başlangıç tarihinden sonraki ve bugünden önceki günler için; bugün henüz "atlandı" sayılmaz, "alınmadı"dır).
   - Toplam = hedef → *tam doz*.
   - Toplam ≠ hedef (0'dan büyük) → *farklı doz*.
3. **Seri**: bugünden geriye, ardışık *tam doz* veya *farklı doz* günleri (*atlandı* seriyi bitirir). Bugün henüz alınmadıysa seri dünden itibaren sayılır.
4. **Şu anki kesinti**: dünden geriye ardışık *atlandı* gün sayısı (+ bugün de alınmadıysa ve son uyarı saati geçtiyse bugün de sayılır).
5. **En uzun kesinti**: seçili dönemdeki en uzun ardışık *atlandı* dizisi.
6. **Düzenlilik %**: (tam doz + farklı doz günleri) / takip edilen gün sayısı.
7. **Çift doz**: aynı `local_date` + aynı `strength_id` için ikinci kayıtta onay iste; toplam hedefi aşacaksa ayrıca uyar. (Plan aynı tabletten birden fazla içeriyorsa onay, plandaki adet aşılınca istenir.)
8. **Stok**: doz kaydı → ilgili `inventory.count` −quantity; kayıt silme → +quantity; tedarik → +adet. Stok negatif olabilir (kullanıcı stok girmemiş olabilir) ama arayüzde "stok bilgisi eksik" gösterilir.
9. **Uyarı limiti**: `count ≤ warn_limit` → ana ekranda şerit + günde en fazla 1 bildirim.
10. **≈ gün tahmini**: stok / (plandaki o dozun ortalama günlük kullanımı).
11. **Rapor uyarısı**: bitişe `N` gün (varsayılan 30) kala ve bitiş günü.
12. **Düzenleme penceresi**: bugün dahil son 7 gün.
13. **Bildirim tekrarı**: aynı tür bildirim aynı gün için bir kez gönderilir (`notifications_log`), erteleme hariç.
14. Uygulama **hiçbir koşulda doz önermez** veya tıbbi yorum yapmaz; "aralık dışı" etiketi yalnızca kullanıcının girdiği referans aralığına göre gösterilir.

---

## 9. Bildirimler, cron ve iPhone Kestirmeler

### 9.1 Web push
- iOS 16.4+ sürümlerinde, **ana ekrana eklenmiş** web uygulaması bildirim alabilir. İzin, ilk kullanım akışında kullanıcı eylemiyle istenir.
- VAPID anahtarları kurulum sihirbazında üretilir ve `config.php`'ye yazılır.

### 9.2 Cron
- Tek giriş: `cron/run.php` — **her 15 dakikada bir** çalışacak şekilde tasarlanır (hosting sınırı). Her çalışmada:
  - Hatırlatma bildirimi zamanı geldiyse ve gün kaydı yoksa → gönder
  - Erteleme süresi dolanlar → gönder
  - Kahvaltı sayacı bitenler → gönder (bkz. not)
  - Stok / rapor / tahlil-randevu uyarıları → günde bir kez
  - Süresi dolan paylaşım linklerini kapat
  - Ayın 1'i → aylık e-posta yedeği
- *(v0.6.0)* Stok, rapor ve randevu bildirimleri hatırlatma saatinden itibaren günde bir kez gider. Cron, çalışmadan önce bekleyen veritabanı geçişlerini uygular. Cihazı olmayan kullanıcı için hiçbir şey kaydedilmez. Push hata kayıtlarında abonelik adresi yazılmaz.
- **Not:** 15 dakikalık cron nedeniyle sunucu bildirimleri en fazla ~15 dk gecikebilir. Kahvaltı sayacı ekranda saniye hassasiyetinde çalışır; sayaç bitiş bildirimi için ek olarak service worker/istemci tarafı zamanlama denenir, yoksa cron'a düşer. Bu gecikme kullanıcı arayüzünde ve belgelerde dürüstçe belirtilir.
- Cron, web üzerinden de tetiklenebilir olmalıdır (gizli token'lı URL) — cron'u yalnızca URL ile çağırabilen hostingler için.

### 9.2.1 Bildirim metinleri (taslak R5)
| Tür | Başlık | Metin |
|---|---|---|
| Hatırlatma | Sabah dozu zamanı | Euthyrox 200 mcg (150 + 50) · aç karnına |
| Kahvaltı | Kahvaltı yapabilirsin | İlacını içeli 30 dakika oldu. |
| Stok | 150'lik kutu azalıyor | 8 tablet kaldı · ≈8 gün yeter. Eczaneye uğra. |
| Kestirmeler (sesli) | Tiroid ilacın hâlâ işaretlenmedi | Aç ve BKtiroid'de "İçtim" de. |
Metinler dil dosyalarından gelir; ilaç adı, doz ve sayılar değişkendir.

### 9.3 iPhone Kestirmeler ile sesli son uyarı
- Ayarlar'da kullanıcıya özel bir **durum adresi** üretilir: `https://<alan>/api/shortcut/status?t=<token>`.
- Yanıt (JSON, salt okunur, kişisel veri içermez): `{"date":"2026-12-09","taken":false,"total_ug":0,"target_ug":200}`.
- Token yalnızca bu uç noktaya erişir; yeniden oluşturulabilir (eskisi geçersiz olur).
- *(v0.6.0)* Token yalnızca SHA-256 özeti olarak saklandığı için tam adres **yalnızca oluşturulduğu anda** gösterilir (kopyala düğmesiyle); sonra Ayarlar'da yalnızca "etkin · oluşturulma ve son sorgu tarihi", "Yeniden oluştur" ve "Kapat" görünür. `taken`, günün herhangi bir doz kaydı varsa `true` olur; `target_ug` plan yoksa `null`dır. Geçersiz token 403 döner.
- Kullanım kılavuzunda adım adım kurulum (görselli): Kestirmeler → Otomasyon → Saat (ör. 09:30, her gün, "Hemen çalıştır") → "URL'nin İçeriğini Al" → "Sözlük Değerini Al: taken" → "Eğer taken = false ise" → ses çal / uyarı göster / zamanlayıcı kur.
- İsteğe bağlı: indirilebilir hazır `.shortcut` dosyası (v1.x).

---

## 10. Güvenlik ve gizlilik

### 10.1 Genel
- Tüm trafik HTTPS; HTTP → HTTPS yönlendirmesi; HSTS.
- Güvenlik başlıkları: CSP (yalnızca kendi kaynakları), X-Content-Type-Options, Referrer-Policy `no-referrer`, frame engelleme.
- Tüm SQL'ler hazırlanmış ifadelerle; tüm çıktılar HTML-escape; tüm form/API değişiklikleri **CSRF** korumalı.
- Oturum çerezleri: `Secure`, `HttpOnly`, `SameSite=Lax`.
- Hata ayrıntıları kullanıcıya gösterilmez, `storage/logs`'a yazılır (kişisel sağlık verisi log'lanmaz).

### 10.2 Kimlik doğrulama
- Şifre: `password_hash` (Argon2id, yoksa bcrypt).
- PIN: 4 hane, hash'li saklanır; **5 hatalı denemede** kademeli bekleme, 10'da şifre zorunlu.
- Hatırlanan cihaz: uzun ömürlü rastgele token (hash'i saklanır), kullanıcı ayarlardan iptal edebilir.
- *(v0.1.0'da uygulanan ayrıntılar)* Şifre en az 10 karakter. Bekleme süresi 5. hatalı denemede 30 sn'den başlar, her denemede ikiye katlanır, en fazla 15 dk; şifre girişinde de aynı bekleme uygulanır (şifre hiçbir zaman kilitlenmez). Başarılı şifre girişi PIN sayacını sıfırlar. Hatırlanan cihaz çerezi 365 gün geçerlidir. Açık oturum **15 dk hareketsizlikten sonra kilitlenir** (`lock_after_minutes` ayarı) ve PIN sorulur. "Kilitle" oturumu kapatır, cihaz hatırlanmaya devam eder; "Çıkış yap" cihazı da unutur.

- *(v0.9.0)* Ayarlar › Güvenlik: şifre değiştirme (mevcut şifre + yeni şifre, en az 10 karakter; başarılıysa bu cihaz dışındaki hatırlanan cihazlar unutulur), PIN değiştirme (mevcut şifre ile), hatırlanan cihazlar listesi (ad, ekleniş, son görülme; bu cihaz işaretli, diğerleri tek tek unutulabilir). Mevcut şifre denemeleri giriş ekranıyla aynı bekleme kurallarına tabidir.

### 10.3 Dosya yükleme
- İzinli türler: PDF, JPG, PNG (HEIC sunucuda desteklenirse JPG'ye çevrilir). MIME + uzantı + içerik kontrolü. Boyut sınırı (varsayılan 10 MB).
- Dosyalar `storage/uploads` altında, rastgele adla; doğrudan web erişimi yok, yalnızca oturum veya geçerli paylaşım linki ile PHP üzerinden servis edilir.

### 10.4 Paylaşım linkleri
- Token: kriptografik rastgele, en az 128 bit; veritabanında **yalnızca hash'i** saklanır.
- Salt okunur; yalnızca Doktor görünümü ve o görünümdeki belgeler.
- `noindex, nofollow`, önbelleğe alınmaz.
- Süre dolunca / iptal edilince 410 yanıtı ve açıklama sayfası.
- Açılma sayısı ve son açılma zamanı kullanıcıya gösterilir.
- *(v0.7.0)* Token 192 bit (base64url, 32 karakter), saklanan değer SHA-256 hash'idir. Belge istekleri açılma sayısına eklenmez. Yanıtlar `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer` taşır. Geçersiz token 404, süresi dolmuş/iptal edilmiş link 410 verir. Bitişinden 90 gün geçen link kayıtları cron'da silinir.

### 10.5 Gizli bilgiler ve depo hijyeni
- **Hiçbir şifre, anahtar, alan adı veya kişisel veri koda / depoya yazılmaz.** `config/config.php`, `storage/`, `.env` `.gitignore`'dadır.
- Depoda yalnızca `config.example.php` (yer tutucularla) bulunur.
- Ekran görüntüleri, test verileri ve örnekler **her zaman sahte/örnek veriyle** hazırlanır.
- FTP bilgileri yalnızca GitHub **Actions Secrets**'ta tutulur.
- Depo ileride herkese açılacağı için geçmişe yanlışlıkla gizli bilgi girmesi engellenmeli (ör. pre-commit kontrolü / CI'da gizli bilgi taraması).
- *(v0.9.0)* CI'da çalışan bir PHPUnit testi depodaki dosyaları tarar: özel anahtar blokları, `config/config.php` / `.env` varlığı, örnek olmayan e-posta adresleri ve yer tutucu dışı şifre/anahtar değerleri. Log'a yazılan hata mesajlarından e-posta adresleri ve SQL "Duplicate entry" değerleri silinir.

### 10.6 Sorumluluk notu
Uygulamada (Hakkında, ilk kullanım, PDF altbilgisi, README): "BKtiroid tıbbi tavsiye vermez. Doz ve tedavi kararları doktorunuza aittir."

---

## 11. Çoklu dil (TR / EN / DE)

- Arayüzdeki **hiçbir metin koda gömülmez**; `lang/tr.json`, `lang/en.json`, `lang/de.json` anahtar-değer dosyalarından okunur. Eksik anahtar varsa Türkçeye düşer ve log'a yazılır.
- Tarih, saat, sayı, ondalık ayracı (4,8 / 4.8), hafta başlangıcı (Pazartesi) dile göre.
- PDF rapor, e-postalar, paylaşım görünümü ve hata sayfaları da çevrilir.
- Tahlil adları ve birimleri de çeviri anahtarlarıyla.
- **DE (ve EN) tıbbi terimler yayından önce anadili konuşan biri tarafından gözden geçirilmeli** (Bölüm 17).

---

## 12. Kurulum sihirbazı ve yapılandırma

### 12.1 Sihirbaz adımları (`/install`)
*Not (10 Aralık 2026):* Giriş adresi `/install`; adımlar `/setup/1` … `/setup/8` adreslerindedir. Bazı hosting güvenlik duvarları `/install/` ile başlayan her adresi engellediği için (geliştiricinin kendi kurulumunda görüldü) adımlar oraya taşındı.

1. **Ortam kontrolü**: PHP sürümü, eklentiler (pdo_mysql, openssl, curl, mbstring, gmp, zip, gd/imagick), `storage/` yazma izni, HTTPS. Her biri yeşil/kırmızı. *(v0.1.0)* Kırmızı = engelleyici (PHP ≥ 8.2, pdo_mysql, openssl, mbstring, json, session, `storage/` ve `config/` yazılabilir). Turuncu = uyarı, kurulum devam eder ama ilgili özellik çalışmaz (curl, gmp, zip, gd/imagick, Argon2id, HTTPS).
2. **Veritabanı**: sunucu, ad, kullanıcı, şifre → bağlantı testi → geçişleri çalıştır.
3. **Uygulama**: site adresi (ör. `https://tiroid.example.com`), dil, saat dilimi.
4. **Kullanıcı**: ad (isteğe bağlı), e-posta, şifre, PIN.
5. **E-posta**: `mail()` veya SMTP bilgileri + test e-postası (atlanabilir).
6. **Bildirim anahtarları**: VAPID otomatik üretilir.
7. **Cron**: hosting paneline eklenecek hazır satır + web-cron URL'si.
8. **Bitiş**: `config/config.php` yazılır, sihirbaz **kilitlenir** (`config/install.lock`), kullanıcı girişe yönlendirilir.

### 12.2 `config.example.php` (yer tutucular)
Veritabanı bilgileri, `APP_URL`, `APP_KEY` (rastgele), varsayılan dil/saat dilimi, SMTP, VAPID public/private, cron token, dosya boyutu sınırı.

### 12.3 Güncelleme
Yeni sürüm yüklendiğinde, ilk girişte bekleyen geçişler algılanır → otomatik yedek → geçişler uygulanır → sürüm notu gösterilir.
*(v0.2.0)* Bekleyen geçişler ilk istekte otomatik uygulanır (`storage/cache/schema.version` işaret dosyası, dosya kilidi). *(v0.8.0)* Daha önce geçiş uygulanmış bir kurulumda yeni geçişlerden önce her kullanıcı için güvenlik yedeği alınır (F32); yedek alınamazsa loglanır ve güncelleme sürer. Sürüm notu ekranı sonraki sürümlerde eklenecek.

---

## 13. Git, sürümleme ve otomatik yayın (CI/CD)

### 13.1 Depo
- GitHub, **private**. Depo: `https://github.com/BKroboTech/BKtiroid` (geliştirici tarafından belirlendi, 9 Aralık 2026).
- Dallar: `main` (her zaman çalışır durumda, yayında olan), `develop` (geliştirme), özellikler için `feature/F01-dose-logging` gibi dallar.
- Commit mesajları: **Conventional Commits** (`feat:`, `fix:`, `docs:`, `refactor:`, `chore:` …), mümkünse özellik numarasıyla (`feat(F03): çift doz uyarısı`).

### 13.2 Sürümleme
- **Semantik Sürümleme** `MAJOR.MINOR.PATCH`, **v0.0.0 ile başlar.**
- `0.x` geliştirme dönemi; her kilometre taşı bir MINOR artışı (Bölüm 15). Hata düzeltmeleri PATCH.
- `1.0.0` = ilk kararlı, yayınlanabilir sürüm.
- Sürüm numarası tek yerde tutulur (ör. `app/version.php` veya `VERSION` dosyası) ve Ayarlar › Hakkında'da gösterilir.
- Her sürüm için **git tag** (`v0.3.0`) ve **GitHub Release** (indirilebilir zip, `vendor/` dahil).
- `CHANGELOG.md`: "Keep a Changelog" biçiminde, Türkçe (ileride EN).

### 13.3 GitHub Actions
- **ci.yml** (her push/PR): PHP sözdizimi kontrolü, testler, `composer install`, gizli bilgi taraması.
- **deploy.yml** (`main` dalına push veya `v*` tag): `composer install --no-dev --optimize-autoloader` → FTP ile sunucuya yükleme (ör. `SamKirkland/FTP-Deploy-Action`).
  - Secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_SERVER_DIR`.
  - **Asla yüklenmeyecek/üzerine yazılmayacaklar:** `config/config.php`, `storage/`, `install.lock`.
- **release.yml** (`v*` tag): yayın zip'ini üret ve GitHub Release'e ekle.

---

## 14. Belgeler

v1.0 ile birlikte hazırlanır (TR öncelikli, EN ve DE):
1. **README.md** — vitrin: ne işe yarar, ekran görüntüleri (örnek veriyle), özellikler, gereksinimler, hızlı kurulum, sorumluluk notu, "by BKroboTech", geliştirici bilgisi.
2. **docs/INSTALL** — gereksinimler; zip'i yükleme; veritabanı açma; sihirbaz; cron ekleme (DirectAdmin, cPanel, Plesk notları); SSL; güncelleme; sorun giderme.
3. **docs/USER_GUIDE** — iPhone ve Android'de ana ekrana ekleme; bildirim izni; Kestirmeler sesli uyarı kurulumu (adım adım, görselli); ilaç/doz seçimi ve doz planı; kutu ve tedarik; tahlil ekleme ve belge yükleme; doktor sayfası, PDF ve paylaşım linki; yedekleme, geri yükleme ve Excel'e aktarma.
4. **CHANGELOG.md**
5. **LICENSE** — proje herkese açılırken karar verilecek (Bölüm 17).

Geliştiricinin kendi kurulumu INSTALL rehberi izlenerek yapılır; rehber böylece gerçek kurulumda test edilmiş olur.

---

## 15. Geliştirme sırası (kilometre taşları)

Her adım sonunda: çalışır durumda `develop`, CHANGELOG güncel, tag. Her taşın sonunda geliştiriciden onay alınır.

| Sürüm | İçerik |
|---|---|
| **v0.0.0** | Depo iskeleti: klasör yapısı, `.gitignore`, `composer.json`, `config.example.php`, README taslağı, CHANGELOG, CI iskeleti, `tokens.css`, dil dosyası iskeleti, PWA manifest ve simgeler. |
| v0.1.0 | Router, veritabanı bağlantısı, geçiş sistemi, **kurulum sihirbazı (F37)**, şifre + PIN girişi (F30), hatırlanan cihaz, CSRF, güvenlik başlıkları. |
| v0.2.0 | İlaç kataloğu + ilaç seçimi + tablet dozları (F20, F21), **Bugün ekranı**: doz kaydı, durum kartı, çift doz, geri alma (F01–F04), seri (F12). |
| v0.3.0 | Doz planı (F22), değişiklik zaman çizelgesi (F23), **Takvim** ve özetler (F10, F11), geçmiş düzenleme (F13). |
| v0.4.0 | Kutu, uyarı limiti, tedarik, eczane, fiyat, ilaç raporu (F24–F26). |
| v0.5.0 | Tahliller: katalog, elle giriş, belge ekleme, grafik + doz şeridi, birim eşitleme, kilo (F14–F19). |
| v0.6.0 | Web push, cron, hatırlatma, erteleme, kahvaltı sayacı, tahlil/randevu hatırlatıcı, Kestirmeler durum adresi (F05–F09). |
| v0.7.0 | Doktor sayfası, PDF rapor, süreli paylaşım linki (F27–F29). |
| v0.8.0 | Yedekleme: aylık e-posta, tam dışa/içe aktarma, CSV (F31–F33). Tema (F34). |
| v0.9.0 | Dil desteği EN + DE tamamlama (F35), PWA cilası (F36), erişilebilirlik ve performans geçişi, güvenlik gözden geçirmesi. |
| v0.9.x | Geliştiricinin kendi telefonunda gerçek kullanım testi, hata düzeltmeleri. |
| **v1.0.0** | Belgeler (README, INSTALL, USER_GUIDE — TR/EN/DE), örnek veriyle ekran görüntüleri, release zip, GitHub Release. |
| v1.1.0 | Ana sekmelerde ortak üst çubuk: dil seçici, tema düğmeleri, yazılı Ayarlar düğmesi (F34, F35, Bölüm 4). |
| v1.2.0 | Giriş ve PIN ekranlarında dil seçici ve tema düğmeleri (F34, F35). |

*v1.0.0 notu (10 Aralık 2026):* Belgeler, `LICENSE`, `release.yml` ve `deploy.yml` v0.9.x ile birlikte `develop`'a girer. Geliştirici INSTALL'u izleyerek kendi sunucusuna kurar ve telefonda dener; bulunan hatalar v0.9.x olarak düzeltilir. **v1.0.0 etiketi ve GitHub Release bu testten ve ilaç kataloğu doğrulamasından sonra** atılır; ardından `develop` → `main` birleştirilir.

---

## 16. Claude Code çalışma kuralları

1. **Başlarken**: Bu belgeyi oku; proje kökünde bu belgenin kısa bir özetini ve kurallarını içeren bir `CLAUDE.md` oluştur (ayrıntılar için bu belgeye bağlantı ver). Bu belge `docs/SPEC.md` olarak depoya eklensin.
2. **Belirsizlikte sor.** Bu belgede olmayan, geri alınması zor veya kapsamı değiştiren bir karar gerekiyorsa önce geliştiriciye sor.
3. **Kapsamı genişletme.** Bölüm 2.2'deki özellikleri ekleme; yeni fikirleri "öneri" olarak not et.
4. **Küçük ve anlamlı commit'ler**, Conventional Commits; her kilometre taşında CHANGELOG ve sürüm numarası.
5. **Gizli bilgi yok**: config, şifre, FTP bilgisi, gerçek sağlık verisi depoya girmez. Test ve ekran görüntülerinde yalnızca örnek veri.
6. **Arayüz metinleri** yalnızca dil dosyalarından; kodda düz Türkçe/İngilizce metin bırakma.
7. **Renkler/ölçüler** yalnızca `tokens.css` değişkenleriyle.
8. **Harici CDN/izleme yok**; fontlar ve kütüphaneler yerel.
9. **Kod dili**: tanımlayıcılar ve yorumlar İngilizce; kullanıcıya dönük her şey dil dosyalarında.
10. **Test**: iş kuralları (Bölüm 8) için birim testleri (PHPUnit) — özellikle gün durumu, seri, kesinti, düzenlilik, birim dönüşümü, stok.
11. **Paylaşımlı hosting uyumu**: SSH/Composer/Node gerektiren hiçbir çalışma zamanı adımı olmamalı; her şey `vendor/` ile birlikte yüklenebilir olmalı.
12. **Tıbbi içerik**: uygulama asla doz önermez, tanı/yorum yapmaz.
13. Her kilometre taşı sonunda geliştiriciye kısa bir özet ve test adımları sun.

---

## 17. Açık konular ve doğrulanacaklar

| Konu | Durum |
|---|---|
| İlaç kataloğu dozları | **10 Aralık 2026'da** üretici ve TİTCK prospektüslerinden kontrol edildi (Ek B); Levotiron'a 125/150/175/200 eklendi. Geliştirici kutudan/eczaneden son bir kez teyit edecek. Yeni marka eklenirse aynı şekilde kaynak ve tarih tutulur. |
| DE / EN tıbbi çeviriler | Yayından önce anadili konuşan biri kontrol etmeli. |
| Birim dönüşüm katsayıları | Ek A'daki katsayılar standart değerlerdir; geliştirme sırasında güvenilir bir kaynakla tekrar doğrulanmalı. |
| iOS web push aksiyon butonları | Bildirim üzerinde "Ertele" butonu iOS'ta desteklenmeyebilir; desteklenmiyorsa erteleme uygulama içinden yapılır. Geliştirme sırasında test edilmeli. |
| Kahvaltı sayacı bildirimi | 15 dk'lık cron sınırı; istemci tarafı zamanlamanın iOS'ta güvenilirliği test edilmeli. |
| Çevrimdışı kayıt | v1.0'da yok. İhtiyaç olursa v1.x'te (kuyruğa alıp senkronize etme). |
| Lisans | **Karar verildi (10 Aralık 2026):** MIT. `LICENSE` dosyası, telif: Bahadır KONDUR / BKroboTech. |
| Docker kurulumu | v1.x. |
| PDF'ten tahlil okuma | v1.x (önce e-Nabız). |
| Depo adı | **Karar verildi:** `BKroboTech/BKtiroid`. |

---

## 18. Ek A — Tahlil kataloğu ve birim dönüşümleri

Varsayılan referans aralıkları **laboratuvara göre değişir**; uygulama varsayılanı yalnızca öneri olarak doldurur, kullanıcı her girişte değiştirebilir.

| Kod | Ad (TR) | Tercih edilen birim | Diğer birimler ve dönüşüm |
|---|---|---|---|
| `TSH` | TSH | mIU/L | µIU/mL = mIU/L (1:1) |
| `FT4` | Serbest T4 | ng/dL | pmol/L = ng/dL × 12,87 |
| `FT3` | Serbest T3 | pg/mL | pmol/L = pg/mL × 1,536 |
| `TG` | Tiroglobulin | ng/mL | µg/L = ng/mL (1:1) |
| `TGAB` | Anti-Tiroglobulin | IU/mL | kIU/L = IU/mL (1:1) |
| `CA` | Kalsiyum | mg/dL | mmol/L = mg/dL × 0,2495 |
| `PTH` | Parathormon | pg/mL | ng/L = pg/mL (1:1); pmol/L = pg/mL × 0,106 |
| `VITD` | D Vitamini (25-OH) | ng/mL | nmol/L = ng/mL × 2,496 |
| `WEIGHT` | Kilo | kg | (ayrı tablo: `weights`) |

---

## 19. Ek B — İlaç kataloğu (başlangıç verisi)

`data/medications.json` için başlangıç. **Doğrulanmadan yayına alınmaz.**

| İlaç | Etken madde | Bilinen tablet dozları (µg) | Doğrulama |
|---|---|---|---|
| Euthyrox | Levotiroksin sodyum | 25, 50, 75, 100, 125, 150, 175, 200 | 10 Aralık 2026: TİTCK KT/KÜB (25–175, 125 hariç) + ürün listeleri (125, 200) |
| Levotiron | Levotiroksin sodyum | 25, 50, 75, 100, 125, 150, 175, 200 | 10 Aralık 2026: Abdi İbrahim KÜB (25, 50, 100, 175, 200) + ürün sayfası (75, 125, 150) |
| (Diğer levotiroksin markaları) | — | — | TİTCK listesinden eklenecek |

Örnek JSON yapısı:
```json
{
  "version": 1,
  "medications": [
    {
      "id": "euthyrox",
      "name": "Euthyrox",
      "ingredient": "levothyroxine_sodium",
      "country": "TR",
      "strengths_ug": [25, 50, 75, 100, 125, 150, 175, 200],
      "source": "TİTCK (doğrulanacak)",
      "verified_on": null
    }
  ]
}
```

---

*Bu belge sohbette alınan kararların özetidir. Değişiklikler önce bu belgeye işlenmeli, sonra koda yansıtılmalıdır.*
