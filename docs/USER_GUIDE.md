# BKtiroid · Kullanım rehberi

**Türkçe** · [English](USER_GUIDE.en.md) · [Deutsch](USER_GUIDE.de.md)

> BKtiroid tıbbi tavsiye vermez, doz önermez ve tahlil sonuçlarını yorumlamaz.
> Doz ve tedavi kararları doktorunuza aittir.

---

## 1. Telefona uygulama gibi ekleme

**iPhone / iPad (Safari):**
1. Adresi **Safari**'de açın ve giriş yapın.
2. Alttaki paylaş düğmesine (kare ve yukarı ok) dokunun.
3. **Ana Ekrana Ekle**'yi seçin, **Ekle**'ye dokunun.
4. Bundan sonra BKtiroid'i ana ekrandaki simgeden açın. Bildirimler yalnızca bu şekilde açılan uygulamada çalışır (iOS 16.4 veya üstü).

**Android (Chrome):**
1. Adresi Chrome'da açın ve giriş yapın.
2. Sağ üstteki ⋮ menüsünden **Uygulamayı yükle** veya **Ana ekrana ekle**'yi seçin.
3. Simgeye uzun basınca Bugün / Takvim / Tahliller / Doktor kısayolları çıkar.

İlk girişte şifre sorulur; cihaz hatırlanır ve sonraki açılışlarda 4 haneli PIN yeterlidir.
Hatırlanan cihazları Ayarlar › Güvenlik'te görebilir, tanımadığınız bir cihazı unutabilirsiniz.

## 2. İlaç, tabletler ve doz planı

Bugün ekranındaki **İlk adımlar** sizi sırayla götürür (sonradan: Ayarlar › İlacım):

1. **İlacı seçin** — listede Euthyrox ve Levotiron var; listede yoksa **Listede yok, elle ekle** ile adını ve tablet dozlarını yazın. Listede olmayan bir tablet dozu (ör. 88 mcg) da eklenebilir.
2. **Elinizdeki tabletleri işaretleyin** — ör. 100 ve 25 mcg. Ana ekranda yalnızca bunlar görünür.
3. **Günlük dozu girin** — doktorunuzun belirlediği dozu, hangi tabletten kaç adet aldığınızla birlikte
   (ör. 125 mcg = 1 × 100 + 1 × 25). Gün aşırı farklı doz da seçilebilir.

Doz değiştiğinde yeni planı **başlangıç tarihiyle** girin; eski günler eski dozla değerlendirilmeye devam eder
ve değişiklikler zaman çizelgesinde, takvimde ve doktor raporunda görünür.

## 3. Bugün ekranı ve doz kaydı

- **Aldım** düğmesi o sabahki bütün tabletleri tek dokunuşla kaydeder; tabletlere tek tek de dokunabilirsiniz.
- Saat varsayılan olarak "şimdi"dir; **Saati düzenle** ile değiştirebilirsiniz (gelecek saat girilemez).
- Aynı tableti ikinci kez kaydederken veya hedef dozu aşarken uygulama **onay ister**.
- Yanlış kaydı **Geri al** ile hemen, sonradan da takvimden silebilirsiniz.
- Üstteki **seri** kaç gündür hedef dozu aldığınızı gösterir.
- **Kahvaltı sayacı** açıksa, ilk kayıttan sonra kahvaltıya kadar kalan süre görünür ve süre bitince bildirim gelir.

## 4. Hatırlatmalar ve bildirimler

Ayarlar › **Hatırlatma ve bildirimler**:

1. **Bu cihazda bildirimleri aç**'a dokunun ve izni onaylayın. Her cihaz için ayrı yapılır.
2. Hatırlatma saati, son uyarı saati, erteleme süresi ve kahvaltı bekleme süresini seçin.
3. **Test bildirimi gönder** ile çalıştığını deneyin.

O gün doz kaydı yoksa hatırlatma saatinde, hâlâ yoksa son uyarı saatinde bildirim gelir.
Bildirimler sunucudaki zamanlanmış görevle gönderildiği için birkaç dakika (en fazla ~15 dk) gecikebilir.
Bildirim izni reddedildiyse telefonun veya tarayıcının ayarlarından açmanız gerekir.

## 5. iPhone Kestirmeler ile sesli son uyarı

Web bildirimleri sessiz kalabilir; iPhone'da son uyarı için **Kestirmeler** otomasyonu kurabilirsiniz.
Telefon her gün son uyarı saatinde BKtiroid'e "bugün kaydedildi mi?" diye sorar; kayıt yoksa sesli uyarı verir.
Uygulama bunun için yalnızca "bugün alındı mı" bilgisini veren kişisel bir durum adresi üretir; adres kişisel veri içermez.

Kurulum yaklaşık 5 dakika sürer. Eylem adları iOS sürümüne göre biraz farklı olabilir; aşağıdakiler Türkçe iOS 18 / 26 adlarıdır.

**Durum adresini alın**

1. BKtiroid › Ayarlar › Hatırlatma ve bildirimler › **Durum adresi oluştur** › **Kopyala**.
   Adres yalnızca bir kez gösterilir; kaybederseniz **Yeniden oluştur** ile yenisini alın.

**Otomasyonu oluşturun** (Kestirmeler uygulaması)

2. **Otomasyon** sekmesi › **+** › **Günün Saati**. Saat: son uyarı saatiniz · **Her Gün** · **Hemen Çalıştır** · **Bildir** kapalı.
   **İleri** › **Yeni Boş Otomasyon**.
3. Alttaki arama kutusundan **URL'nin İçeriğini Al** ekleyin. Mavi **URL** yazısına dokunup durum adresini yapıştırın.
4. **Sözlük Değerini Al** ekleyin. Mavi **Anahtar** yazısına dokunup `taken` yazın.
5. **Eğer** ekleyin. Koşuldaki turuncu **Sözlük Değeri** kutusuna dokunun › **Tür** › **Boole**.
   Koşul "eşittir Evet" olur; **Evet**'e dokunup **Hayır** yapın. (**+** veya "Koşul Ekle" gerekmez.)
6. **Ses Düzeyini Ayarla** (ör. %100) ve **Metni Seslendir** ekleyin. Yeni eylemler en alta eklenir:
   ikisini de basılı tutup **Eğer** ile **Aksi Hâlde** arasına sürükleyin (içeri girintili görünür).
7. Seslendir'e kendiliğinden gelen turuncu kutuya dokunun › **Değişkeni Sil**. Yerine düz metin yazın, örneğin:
   `İlacını henüz almadın! ... İlacını henüz almadın! ... İlacını henüz almadın!` (`...` kısa duraklama verir).

Bitmiş hali:

```
URL'nin İçeriğini Al   (https://…/api/shortcut/status?t=…)
Sözlük Değerini Al     taken
Eğer  Sözlük Değeri  eşittir  Hayır
      Ses Düzeyini Ayarla   %100
      Metni Seslendir       İlacını henüz almadın! …
Aksi Hâlde
Son Eğer
```

**Deneyin:** alttaki **▶** ile çalıştırın. O gün doz kaydı yoksa telefon konuşur, varsa sessiz kalır.
İlk çalışmada bağlantı izni sorulursa **Her Zaman İzin Ver** deyin.

**İpuçları**

- Turuncu değişken kutularında **Yeniden Adlandır**'ı kullanmayın; yalnızca adını değiştirir, değeri değil.
- Ses gelmiyor veya çok kısıksa: **Ses Düzeyini Ayarla** eylemini kontrol edin; telefon bir Bluetooth kulaklığa, saate veya
  araca bağlıysa ses oraya gider.
- **Metni Seslendir** medya sesiyle çalar; sessiz modda ve Odak/Rahatsız Etme açıkken de genellikle duyulur.
  Kendi telefonunuzda sessiz moddayken **▶** ile bir kez deneyin.
- Telefon kapalıysa veya internet yoksa uyarı çıkmaz.
- Adres ele geçerse **Yeniden oluştur** ile eskisini geçersiz kılın ve Kestirmeler'deki adresi güncelleyin.

## 6. Takvim ve geçmiş

**Takvim** her günü renkle gösterir: tam doz, farklı doz, atlandı, henüz alınmadı veya takip dışı (ilaç planı başlamadan önceki günler).
Bir güne dokunarak kayıtları görür, eksik kalan bir günü sonradan ekleyebilir veya düzeltebilirsiniz.
Ay özetinde düzenlilik yüzdesi ve kaçırılan günler yer alır.

## 7. Kutu ve tedarik

Ayarlar › **Kutu ve tedarik**:

- **Kutudaki tabletler** — her tablet dozu için kalan adedi bir kez sayıp girin ve bir uyarı limiti belirleyin.
  Bundan sonra her doz kaydı stoktan düşer; kalan adet limite inince Bugün ekranında uyarı çıkar.
- **Tedarik ekle** — eczaneden aldığınız kutuları (adet, tarih, isteğe bağlı eczane ve fiyat) girin; stoğa eklenir.
- **İlaç raporu** — raporun başlangıç ve bitiş tarihini girin; bitişe belirlediğiniz gün kala "raporu yenilet" uyarısı çıkar.

## 8. Tahliller ve belgeler

**Tahliller** sekmesinde:

1. **Tahlil ekle › Elle giriş**: tarih, laboratuvar ve bir veya daha fazla değer (TSH, sT4, sT3, Tg, Anti-Tg,
   kalsiyum, PTH, D vitamini …). Birim seçilir; referans alt/üst değerleri laboratuvar kağıdından girilir.
   `<0,2` gibi sonuçlar başına `<` veya `>` konarak yazılır.
2. **Sonuç belgesini ekle**: PDF ya da fotoğraf (en fazla 10 MB). Belgeler yalnızca sizin sunucunuzda saklanır.
3. Her tahlil için **grafik** görünür: açık renkli bant son girilen referans aralığıdır, altındaki şerit o dönemdeki dozu gösterir.
   Farklı birimlerle girilen değerler grafikte aynı birime çevrilir.

"Aralık dışı" işareti yalnızca **sizin girdiğiniz** referans aralığına göredir; uygulama yorum yapmaz.
Kilo da aynı ekrandan takip edilir. Tahlil ve doktor randevusu hatırlatıcıları Ayarlar › Tahlil ve randevular'dadır.

## 9. Doktor sayfası, PDF ve paylaşım linki

**Doktor** sekmesi kontrolde doktora göstermek için tek sayfalık bir özet sunar: güncel doz, doz değişiklikleri,
düzenlilik, son tahliller ve kilo eğilimi.

- **PDF rapor al** — tarih aralığı (en fazla 366 gün) ve rapor dilini seçip PDF'i indirin.
  iPhone'da açılan PDF'i paylaş menüsüyle WhatsApp veya e-postayla gönderebilirsiniz.
- **Doktorla paylaş** — süreli, salt okunur bir link üretir. Link PIN gerektirmez, yalnızca doktor görünümünü açar
  ve uygulamanın geri kalanına erişim vermez. Link yalnızca bir kez gösterilir; kaç kez açıldığını görür,
  istediğiniz an **İptal et** ile kapatırsınız. Süresi dolan link kendiliğinden çalışmaz.

## 10. Yedekleme, geri yükleme ve Excel

Ayarlar › **Yedekleme**:

- **Tam yedeği indir** — bütün veriler ve belgeler tek bir ZIP dosyası olarak iner. Bu dosya **şifresizdir**
  ve sağlık verisi içerir; güvenli bir yerde saklayın.
- **Excel'e aktar (CSV)** — doz kayıtları, tahliller, kilo ve tedarikler ayrı CSV dosyaları olarak iner.
  Yalnızca incelemek içindir, geri yüklemede kullanılamaz.
- **Aylık e-posta yedeği** — önce bir **yedek şifresi** belirleyin (giriş şifrenizden farklı; bir yere not edin).
  Her ayın 1'inde önceki ayın PDF raporu ve tam yedek, AES-256 ile şifrelenmiş bir ZIP olarak e-postanıza gelir.
  Windows'un yerleşik aracı bu ZIP'i açamaz; 7-Zip gibi bir program kullanın. iPhone'da Dosyalar uygulaması açabilir.
  Sunucu şifreli ZIP oluşturamıyorsa sağlık verisi şifresiz gönderilmez ve aylık yedek gitmez.
- **Yedekten geri yükle** — tam yedek veya aylık yedek ZIP'ini seçin (aylık yedek için yedek şifresi gerekir).
  Geri yükleme şu anki **bütün verilerin yerine** yedektekileri koyar; giriş şifreniz, PIN'iniz ve cihazlarınız korunur.
  Geri yüklemeden önce mevcut veriler otomatik olarak sunucuda bir güvenlik yedeğine alınır.

## 11. Dil, saat dilimi, tema ve güvenlik

- **Üst çubuk** (Bugün, Takvim, Tahliller, Doktor): sağ üstte dil seçici (TR/EN/DE) ve tema düğmeleri (🖥 Sistem · ☀ Açık · 🌙 Koyu); altında **⚙ Ayarlar** düğmesi. Tema anında değişir ve tüm cihazlarınızda geçerli olur.
- **Dil ve bölge** (Ayarlar): Türkçe, English, Deutsch ve saat dilimi. "Gün" hesapları bu saat dilimine göre yapılır.
- **Tema** (Ayarlar): Otomatik (telefonun ayarına göre), Açık, Koyu.
- **Güvenlik** (Ayarlar › Güvenlik): şifre ve PIN değiştirme, hatırlanan cihazlar. Şifreyi değiştirdiğinizde
  bu cihaz dışındaki hatırlanan cihazlar unutulur.
- İnternet yokken uygulama "Çevrimdışısın" sayfasını gösterir; kayıtlar sunucuda olduğu için çevrimdışı kayıt yapılamaz.
