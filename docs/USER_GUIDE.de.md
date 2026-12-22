# BKtiroid · Bedienungsanleitung

[Türkçe](USER_GUIDE.md) · [English](USER_GUIDE.en.md) · **Deutsch**

> BKtiroid gibt keinen medizinischen Rat, schlägt nie eine Dosis vor und bewertet keine Laborwerte.
> Entscheidungen über Dosis und Behandlung trifft deine Ärztin oder dein Arzt.

---

## 1. Wie eine App aufs Handy holen

**iPhone / iPad (Safari):**
1. Öffne die Adresse in **Safari** und melde dich an.
2. Tippe unten auf die Teilen-Taste (Quadrat mit Pfeil).
3. Wähle **Zum Home-Bildschirm**, dann **Hinzufügen**.
4. Öffne BKtiroid ab jetzt über das Symbol auf dem Home-Bildschirm. Mitteilungen funktionieren nur in der so geöffneten App (iOS 16.4 oder neuer).

**Android (Chrome):**
1. Öffne die Adresse in Chrome und melde dich an.
2. Wähle im ⋮-Menü **App installieren** oder **Zum Startbildschirm hinzufügen**.
3. Langes Drücken auf das Symbol zeigt die Kurzbefehle Heute / Kalender / Laborwerte / Arzt.

Die erste Anmeldung fragt nach dem Passwort; das Gerät wird gemerkt, danach genügt die 4-stellige PIN.
Gemerkte Geräte stehen unter Einstellungen › Sicherheit; unbekannte Geräte kannst du dort vergessen.

## 2. Medikament, Tabletten und Dosisplan

**Erste Schritte** auf dem Heute-Bildschirm führt dich durch (später: Einstellungen › Mein Medikament):

1. **Medikament wählen** — Euthyrox und Levotiron sind gelistet; sonst **Nicht in der Liste, manuell hinzufügen**
   und Namen und Tablettenstärken eintragen. Eine nicht gelistete Stärke (z. B. 88 µg) lässt sich ebenfalls hinzufügen.
2. **Vorhandene Tabletten markieren** — z. B. 100 und 25 µg. Nur diese erscheinen auf dem Hauptbildschirm.
3. **Tagesdosis eintragen** — die von deinem Arzt festgelegte Dosis, mit Anzahl je Tablette
   (z. B. 125 µg = 1 × 100 + 1 × 25). Auch abwechselnde Dosen an wechselnden Tagen sind möglich.

Ändert sich die Dosis, trage den neuen Plan **mit Startdatum** ein; frühere Tage werden weiter nach der früheren Dosis bewertet,
und die Änderungen erscheinen in der Zeitleiste, im Kalender und im Arztbericht.

## 3. Heute-Bildschirm und Einnahme erfassen

- **Eingenommen** erfasst alle Tabletten des Morgens mit einem Tippen; die Tabletten lassen sich auch einzeln antippen.
- Die Uhrzeit ist standardmäßig „jetzt"; mit **Uhrzeit ändern** anpassen (keine Zeit in der Zukunft).
- Wird dieselbe Tablette doppelt erfasst oder die Zieldosis überschritten, fragt die App **nach**.
- Einen falschen Eintrag sofort mit **Rückgängig** oder später im Kalender löschen.
- Die **Serie** oben zeigt, an wie vielen Tagen in Folge du die Zieldosis genommen hast.
- Mit eingeschaltetem **Frühstückstimer** erscheint nach dem ersten Eintrag die Zeit bis zum Frühstück, mit einer Mitteilung am Ende.

## 4. Erinnerungen und Mitteilungen

Einstellungen › **Erinnerungen und Mitteilungen**:

1. Tippe auf **Mitteilungen hier aktivieren** und erlaube sie. Das geschieht einmal pro Gerät.
2. Wähle Erinnerungszeit, letzte Warnung, Schlummerdauer und Frühstückswartezeit.
3. Teste es mit **Testmitteilung senden**.

Ohne Eintrag an diesem Tag kommt zur Erinnerungszeit eine Mitteilung, und noch einmal zur letzten Warnung.
Mitteilungen verschickt die geplante Aufgabe auf dem Server; sie können einige Minuten später kommen (höchstens ~15 Min.).
Hast du die Berechtigung abgelehnt, schalte sie in den Einstellungen des Handys oder Browsers wieder ein.

## 5. Gesprochene letzte Warnung mit iPhone-Kurzbefehlen

Web-Mitteilungen können stumm bleiben; auf dem iPhone lässt sich für die letzte Warnung eine **Kurzbefehle**-Automation einrichten.
Jeden Tag zur Zeit der letzten Warnung fragt das iPhone bei BKtiroid nach, ob die heutige Einnahme erfasst ist, und spricht sonst eine Warnung.
Dafür erzeugt die App eine persönliche Status-Adresse, die nur meldet, ob die heutige Dosis genommen wurde; sie enthält keine persönlichen Daten.

Die Einrichtung dauert etwa 5 Minuten. Die Namen der Aktionen können je nach iOS-Version leicht abweichen.

**Status-Adresse holen**

1. BKtiroid › Einstellungen › Erinnerungen und Mitteilungen › **Status-Adresse erstellen** › **Kopieren**.
   Sie wird nur einmal gezeigt; geht sie verloren, mit **Neu erstellen** eine neue holen.

**Automation anlegen** (App Kurzbefehle)

2. Tab **Automation** › **+** › **Tageszeit**. Zeit: deine letzte Warnung · **Täglich** · **Sofort ausführen** · **Bei Ausführung mitteilen** aus.
   **Weiter** › **Neue leere Automation**.
3. Über das Suchfeld unten **Inhalte von URL abrufen** hinzufügen. Auf das blaue **URL** tippen und die Status-Adresse einfügen.
4. **Wörterbuchwert abrufen** hinzufügen. Auf das blaue **Schlüssel** tippen und `taken` eingeben.
5. **Wenn** hinzufügen. In der Bedingung auf den orangefarbenen **Wörterbuchwert** tippen › **Typ** › **Boolesch**.
   Bedingung auf **ist** und Wert auf **Nein** (Falsch) setzen. Weitere Bedingungen sind nicht nötig.
6. **Lautstärke festlegen** (z. B. 100 %) und **Text sprechen** hinzufügen. Neue Aktionen landen ganz unten:
   beide gedrückt halten und zwischen **Wenn** und **Sonst** ziehen (sie erscheinen eingerückt).
7. Auf die orangefarbene Variable tippen, die „Text sprechen" automatisch eingesetzt hat, und sie entfernen (**Variable löschen**).
   Stattdessen normalen Text schreiben, z. B. `Du hast dein Medikament noch nicht genommen! ... Du hast dein Medikament noch nicht genommen!`

Ergebnis:

```
Inhalte von URL abrufen   (https://…/api/shortcut/status?t=…)
Wörterbuchwert abrufen    taken
Wenn  Wörterbuchwert  ist  Nein
      Lautstärke festlegen   100 %
      Text sprechen          Du hast dein Medikament noch nicht genommen! …
Sonst
Ende Wenn
```

**Testen** mit **▶** unten. Ist heute keine Einnahme erfasst, spricht das iPhone; sonst bleibt es still.
Fragt iOS nach der Erlaubnis zu verbinden, **Immer erlauben** wählen.

**Tipps**

- Bei den orangefarbenen Variablen nicht **Umbenennen** verwenden; das ändert nur den Namen, nicht den Wert.
- Kein oder sehr leiser Ton: **Lautstärke festlegen** prüfen; ist das iPhone mit Bluetooth-Kopfhörern, einer Uhr oder dem Auto verbunden, geht der Ton dorthin.
- **Text sprechen** nutzt die Medienlautstärke und ist daher meist auch im Stummmodus und bei aktivem Fokus / Nicht stören zu hören.
  Probiere es einmal mit **▶** im Stummmodus aus.
- Ist das iPhone aus oder offline, gibt es keine Warnung.
- Gerät die Adresse in falsche Hände, mache sie mit **Neu erstellen** ungültig und aktualisiere sie in Kurzbefehle.

## 6. Kalender und Verlauf

Der **Kalender** färbt jeden Tag: volle Dosis, andere Dosis, ausgelassen, noch nicht eingenommen oder nicht erfasst (Tage vor Planbeginn).
Tippe auf einen Tag, um seine Einträge zu sehen, einen vergessenen Tag nachzutragen oder ihn zu korrigieren.
Die Monatsübersicht zeigt die Regelmäßigkeit in Prozent und verpasste Tage.

## 7. Packung und Nachschub

Einstellungen › **Packung und Nachschub**:

- **Tabletten in der Packung** — zähle einmal die verbliebenen Tabletten je Stärke und lege eine Warngrenze fest.
  Danach wird jede Einnahme vom Bestand abgezogen; erreicht er die Grenze, erscheint auf dem Heute-Bildschirm ein Hinweis.
- **Nachschub hinzufügen** — gekaufte Packungen (Anzahl, Datum, optional Apotheke und Preis) eintragen; sie werden zum Bestand addiert.
- **Verordnung** — Start- und Enddatum eintragen; die gewählte Anzahl Tage vor dem Ende erscheint ein Hinweis zum Erneuern.

## 8. Laborwerte und Befunde

Im Reiter **Laborwerte**:

1. **Laborwert hinzufügen › Manuelle Eingabe**: Datum, Labor und ein oder mehrere Werte (TSH, fT4, fT3, Tg, Anti-Tg,
   Kalzium, PTH, Vitamin D …). Einheit wählen; Referenz unten/oben vom Laborbefund übernehmen.
   Ergebnisse wie `<0,2` werden mit vorangestelltem `<` oder `>` eingegeben.
2. **Befund anhängen**: PDF oder Foto (bis 10 MB). Befunde werden nur auf deinem Server gespeichert.
3. Jeder Test hat ein **Diagramm**: Das helle Band ist der zuletzt eingetragene Referenzbereich, der Streifen darunter zeigt die Dosis im Zeitraum.
   In unterschiedlichen Einheiten erfasste Werte werden im Diagramm in eine Einheit umgerechnet.

„Außerhalb" bezieht sich nur auf den **von dir eingetragenen** Referenzbereich; die App bewertet keine Werte.
Das Gewicht wird auf demselben Bildschirm erfasst. Erinnerungen an Labor- und Arzttermine stehen unter Einstellungen › Labor- und Arzttermine.

## 9. Arztseite, PDF und Freigabelink

Der Reiter **Arzt** ist eine einseitige Übersicht für die Kontrolle: aktuelle Dosis, Dosisänderungen,
Regelmäßigkeit, letzte Laborwerte und Gewichtsverlauf.

- **PDF-Bericht erstellen** — Zeitraum (bis 366 Tage) und Berichtssprache wählen, dann das PDF herunterladen.
  Auf dem iPhone das geöffnete PDF über das Teilen-Menü per WhatsApp oder E-Mail senden.
- **Mit dem Arzt teilen** — erzeugt einen befristeten, schreibgeschützten Link. Er braucht keine PIN, öffnet nur die Arztansicht
  und gibt keinen Zugriff auf den Rest der App. Er wird nur einmal gezeigt; du siehst, wie oft er geöffnet wurde,
  und kannst ihn jederzeit mit **Widerrufen** schließen. Ein abgelaufener Link funktioniert von selbst nicht mehr.

## 10. Datensicherung, Wiederherstellung und Excel

Einstellungen › **Datensicherung**:

- **Vollständige Sicherung laden** — alle Daten und Befunde als eine ZIP-Datei. Diese Datei ist **nicht verschlüsselt**
  und enthält Gesundheitsdaten; bewahre sie sicher auf.
- **Nach Excel exportieren (CSV)** — Einnahmen, Laborwerte, Gewicht und Nachschub als einzelne CSV-Dateien.
  Nur zum Ansehen; nicht wiederherstellbar.
- **Monatliches E-Mail-Backup** — zuerst ein **Sicherungspasswort festlegen** (anders als das Anmeldepasswort; aufschreiben).
  Am 1. jedes Monats kommen der PDF-Bericht des Vormonats und eine vollständige Sicherung als AES-256-verschlüsseltes ZIP per E-Mail.
  Das eingebaute Windows-Werkzeug kann es nicht öffnen; nimm ein Programm wie 7-Zip. Die Dateien-App auf dem iPhone kann es öffnen.
  Kann der Server keine verschlüsselten ZIPs erzeugen, werden Gesundheitsdaten nie unverschlüsselt verschickt und es geht kein Monats-Backup raus.
- **Aus Sicherung wiederherstellen** — ein vollständiges oder monatliches Backup-ZIP wählen (das monatliche braucht das Sicherungspasswort).
  Die Wiederherstellung setzt die Daten der Sicherung **an die Stelle aller aktuellen Daten**; Passwort, PIN und Geräte bleiben erhalten.
  Vorher werden die aktuellen Daten automatisch in eine Sicherheitskopie auf dem Server geschrieben.

## 11. Sprache, Zeitzone, Darstellung und Sicherheit

- **Obere Leiste** (Heute, Kalender, Laborwerte, Arzt): oben rechts Sprachauswahl (TR/EN/DE) und Design-Schaltflächen (🖥 System · ☀ Hell · 🌙 Dunkel), darunter die Schaltfläche **⚙ Einstellungen**. Das Design wechselt sofort und gilt auf allen deinen Geräten.
- **Sprache und Region** (Einstellungen): Türkçe, English, Deutsch und die Zeitzone. „Tage" werden in dieser Zeitzone gezählt.
- **Darstellung** (Einstellungen): Automatisch (wie das Handy), Hell, Dunkel.
- **Sicherheit** (Einstellungen › Sicherheit): Passwort und PIN ändern, gemerkte Geräte. Eine Passwortänderung vergisst
  alle gemerkten Geräte außer diesem.
- Ohne Internet zeigt die App die Seite „Du bist offline"; da die Einträge auf dem Server liegen, lässt sich offline nichts erfassen.
