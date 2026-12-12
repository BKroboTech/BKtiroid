# BKtiroid · Installationsanleitung

[Türkçe](INSTALL.md) · [English](INSTALL.en.md) · **Deutsch**

Diese Anleitung installiert BKtiroid auf deinem eigenen Shared Hosting (DirectAdmin, cPanel, Plesk).
SSH, Composer oder Node.js sind **nicht nötig**: Das Release-Paket enthält alles, auch `vendor/`.

---

## 1. Voraussetzungen

| | Mindestens |
|---|---|
| PHP | **8.2** oder neuer |
| PHP-Erweiterungen | `pdo_mysql`, `openssl`, `mbstring`, `json`, `session` (Pflicht) · `curl`, `gmp`, `zip`, `gd` oder `imagick` (empfohlen) |
| Datenbank | MySQL 5.7+ oder MariaDB 10.4+ (`utf8mb4`) |
| HTTPS | Pflicht: Benachrichtigungen und „Zum Home-Bildschirm" funktionieren nur über HTTPS |
| Cron | Eine geplante Aufgabe, die alle 15 Minuten laufen kann |
| Speicher | ~60 MB plus hochgeladene Laborbefunde |

Fehlt eine empfohlene Erweiterung, läuft die Installation trotzdem durch, aber die jeweilige Funktion nicht:
`curl`/`gmp` → Benachrichtigungen, `zip` → Sicherungen, `gd`/`imagick` → Fotobefunde und PDF-Diagramme.
Der erste Schritt des Assistenten zeigt alles grün, orange oder rot an.

> **Bei Hostern mit CloudLinux „PHP Selector"** (Seite „PHP-Version wählen" in DirectAdmin/cPanel) **`nd_pdo_mysql`**
> statt `pdo_mysql` anhaken; beide zusammen gehen nicht („conflicting"). Dasselbe gilt für `mysqli` → `nd_mysqli`.

## 2. Paket herunterladen

Lade `bktiroid-vX.Y.Z.zip` der neuesten Version von der **Releases**-Seite auf GitHub herunter.
Optional mit der `.sha256`-Datei daneben prüfen.

> **Nicht** „Code › Download ZIP" des Repositorys verwenden: Dort fehlt der Ordner `vendor/`.

## 3. Subdomain und Ordner

1. Lege im Hosting-Panel eine Domain oder Subdomain an (z. B. `tiroid.example.com`).
2. Wenn möglich, setze ihr **Document Root** auf den Ordner `public/` des Pakets.
   - **DirectAdmin:** Subdomain-Einstellungen › eigenes Document Root (oder *Domain Setup › Document root*).
   - **cPanel:** Domains › Subdomain › *Document Root*, z. B. `tiroid/public`.
   - **Plesk:** Websites & Domains › *Hosting-Einstellungen* › *Dokumentenstamm*, z. B. `httpdocs/public`.
3. Lässt sich das Document Root nicht ändern, ist das kein Problem: Die `.htaccess` im Paketstamm leitet jede Anfrage
   nach `public/` weiter und sperrt den direkten Zugriff auf Ordner wie `app/`, `config/` und `storage/`.

## 4. Dateien hochladen

1. Entpacke das Paket auf deinem Computer; es enthält einen Ordner `bktiroid-vX.Y.Z/`.
2. Lade den **Inhalt** dieses Ordners (`app/`, `public/`, `config/`, `storage/` …) per FTP oder Dateimanager
   in den Ordner der Domain. Kann der Dateimanager Archive entpacken, ist Hochladen und Entpacken auf dem Server viel schneller.
3. `storage/` und `config/` müssen für PHP **beschreibbar** sein (meist passen die Standardrechte; sonst 755 für Ordner).

## 5. Datenbank

Lege im Panel eine leere MySQL/MariaDB-Datenbank und einen Benutzer mit allen Rechten darauf an.
Notiere Datenbankname, Benutzername und Passwort. Die Tabellen legt der Assistent an.

## 6. SSL (HTTPS)

Aktiviere im Panel ein kostenloses Let's-Encrypt-Zertifikat für die Domain
(DirectAdmin: *SSL Certificates*, cPanel: *SSL/TLS Status* oder *AutoSSL*, Plesk: *SSL/TLS-Zertifikate*).
BKtiroid leitet HTTP-Anfragen selbst auf HTTPS um.

## 7. Einrichtungsassistent

Öffne deine Domain im Browser; beim ersten Aufruf erscheint der Assistent `/install`. Die Sprache lässt sich oben wählen.

1. **Umgebungsprüfung** — rote Zeilen zuerst beheben (meist PHP-Version oder Erweiterung im Panel).
2. **Datenbank** — die Angaben aus Schritt 5. Die Verbindung wird getestet, die Tabellen werden angelegt.
3. **Anwendung** — Adresse der Seite (z. B. `https://tiroid.example.com`, ohne `/` am Ende), Sprache, Zeitzone.
4. **Benutzer** — Name (optional), E-Mail, Passwort (mindestens 10 Zeichen) und 4-stellige PIN.
   Neue Geräte fragen nach dem Passwort, spätere Aufrufe nach der PIN.
5. **E-Mail** — PHP `mail()` oder SMTP, mit Test-E-Mail. Überspringbar; für die monatliche Sicherung nötig.
6. **Benachrichtigungsschlüssel** — VAPID-Schlüssel werden automatisch erzeugt.
7. **Cron** — zeigt deine Cron-Zeile und die Web-Cron-Adresse; siehe nächster Abschnitt.
8. **Fertig** — die Einstellungen landen in `config/config.php`, der Assistent sperrt sich (`config/install.lock`).

> `config/config.php` enthält den Anwendungsschlüssel, das Datenbankpasswort und die Benachrichtigungsschlüssel.
> Niemals weitergeben und **niemals löschen**: Ohne den Schlüssel funktionieren das gespeicherte Sicherungspasswort und gemerkte Geräte nicht mehr.

## 8. Cron (geplante Aufgabe)

Erinnerungen, die Frühstücks-Benachrichtigung, Labor-/Terminerinnerungen und die monatliche Sicherung laufen über Cron.
Füge die Zeile aus Schritt 7 so hinzu, dass sie **alle 15 Minuten** läuft:

```
*/15 * * * * php /home/BENUTZER/domains/tiroid.example.com/cron/run.php >/dev/null 2>&1
```

Der Ordnerpfad hängt vom Hoster ab; nimm die Zeile, die der Assistent zeigt. Manche Hoster brauchen statt `php`
den vollen Pfad (z. B. `/usr/local/bin/php`); die Cron-Seite des Panels nennt ihn meist.

- **DirectAdmin:** *Advanced Features › Cron Jobs* › Minute `*/15`, sonst `*`, dazu der Befehlsteil der Zeile.
- **cPanel:** *Erweitert › Cron-Jobs* › „Einmal alle fünfzehn Minuten" › Befehl.
- **Plesk:** *Websites & Domains › Geplante Aufgaben* › *PHP-Skript ausführen* › Skript `cron/run.php`, „Cron-Stil" `*/15 * * * *`.

Kann dein Hoster nur eine URL aufrufen (oder nutzt du einen externen Cron-Dienst), rufe die
**Web-Cron-Adresse** des Assistenten (`https://…/cron/run?token=…`) alle 15 Minuten auf. Halte diese Adresse geheim.

Zur Kontrolle: Kommt die Erinnerung nach der eingestellten Zeit an? Führst du den Cron-Befehl von Hand aus
(z. B. „Jetzt ausführen" im Panel), beginnt die Ausgabe mit `ok sent=…`.
Die Schaltfläche „Testmitteilung senden" (Einstellungen › Erinnerungen und Mitteilungen) zeigt unabhängig von Cron, ob das Gerät Benachrichtigungen empfängt.

**Tipp — Cron in den ersten Tagen prüfen.** Schreibe die Ausgabe statt nach `/dev/null` in eine Datei:

```
*/15 * * * * /usr/local/bin/php /home/BENUTZER/domains/tiroid.example.com/cron/run.php >> /home/BENUTZER/domains/tiroid.example.com/storage/logs/cron.log 2>&1
```

Nach 15–20 Minuten sollte `storage/logs/cron.log` Zeilen wie `ok sent=0 delivered=0 links_purged=0 backups=0` enthalten.
Läuft es einige Tage problemlos, das Ende wieder auf `>/dev/null 2>&1` ändern und `cron.log` löschen.

## 9. Erste Schritte

Öffne nach der Installation die Adresse auf dem Handy, melde dich an und folge „Erste Schritte" auf dem Heute-Bildschirm:
Medikament wählen, vorhandene Tabletten markieren, Tagesdosis eintragen. Für Home-Bildschirm und Benachrichtigungen siehe die
[Bedienungsanleitung](USER_GUIDE.de.md).

## 10. Aktualisieren

1. Sicherung herunterladen: Einstellungen › Datensicherung › **Vollständige Sicherung laden**.
2. Neues Release herunterladen und entpacken.
3. Dateien über die vorhandenen hochladen. **Nicht anfassen:**
   `config/config.php`, `config/install.lock` und den Inhalt von `storage/`.
4. Seite öffnen. Datenbankänderungen werden beim ersten Aufruf automatisch angewendet; vorher wird eine
   Sicherheitskopie in `storage/backups/` geschrieben.

Wer aus der eigenen GitHub-Kopie veröffentlicht: `.github/workflows/deploy.yml` lädt nach denselben Regeln per FTP hoch
(Repository-Secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_SERVER_DIR`).

## 11. Fehlerbehebung

| Symptom | Mögliche Ursache und Lösung |
|---|---|
| Leere Seite / Fehler 500 | PHP ist älter als 8.2. PHP im Panel aktualisieren. Details: `storage/logs/` |
| „404" oder kein CSS | `mod_rewrite` ist aus oder `.htaccess` wurde nicht hochgeladen (versteckte Datei). Versteckte Dateien im FTP-Programm anzeigen. |
| `/install` oder eine Seite zeigt „403 Forbidden" | Die Firewall des Hosters (ModSecurity/Imunify) blockiert evtl. bestimmte Adressen. Deshalb nutzt der Assistent für seine Schritte `/setup/1` … Zeigt eine andere Seite 403, frage beim Hoster nach der blockierenden Regel für diese Domain. |
| Der Assistent erscheint immer wieder | `config/` ist nicht beschreibbar; `config.php` und `install.lock` konnten nicht geschrieben werden. |
| Keine Benachrichtigungen | Cron läuft nicht, `curl`/`gmp` fehlt, oder auf dem iPhone wurde die App nicht zum Home-Bildschirm hinzugefügt (iOS 16.4+ nötig). |
| Benachrichtigungen kommen spät | Cron läuft alle 15 Minuten; ein paar Minuten Verzögerung sind normal. |
| Keine monatliche Sicherung | Keine E-Mail-Einstellungen, kein Sicherungspasswort, oder der Server kann keine verschlüsselten (AES-)ZIPs erzeugen. Siehe Hinweis unter Einstellungen › Datensicherung. |
| `pdo_mysql` in der Umgebungsprüfung rot | Im CloudLinux-PHP-Selector `nd_pdo_mysql` statt `pdo_mysql` anhaken (siehe Abschnitt 1). |
| Kein `cron.log` / Cron läuft nicht | Im Cron-Befehl den vollen PHP-Pfad verwenden (z. B. `/usr/local/bin/php`) und den Ordnerpfad aus Schritt 7 des Assistenten kopieren. |
| PIN vergessen | Auf dem PIN-Bildschirm „PIN vergessen · mit Passwort anmelden" nutzen, dann unter Einstellungen › Sicherheit eine neue PIN setzen. |
| Passwort vergessen | v1.0 hat keine Passwort-Zurücksetzung. Bewahre das Passwort in einem Passwortmanager auf. Zum Ändern ist ebenfalls das aktuelle Passwort nötig; für Hilfe ein Issue im Repository eröffnen. |

Fehlerprotokolle liegen in `storage/logs/app-YYYY-MM-DD.log`; E-Mail-Adressen und Datenbankwerte werden vor dem Schreiben maskiert.
Achte trotzdem darauf, beim Melden eines Problems keine persönlichen Daten weiterzugeben.

## 12. Hilfe und Kontakt

- **Fehlermeldungen und Vorschläge:** die Seite [Issues](https://github.com/BKroboTech/BKtiroid/issues) auf GitHub.
- **Sicherheitslücken:** kein öffentliches Issue eröffnen; an die Adresse in [SECURITY.md](../SECURITY.md) schreiben.
- **Andere Fragen:** [info@bahadirkondur.com](mailto:info@bahadirkondur.com)

Schicke in keiner Nachricht Gesundheitsdaten, Passwörter, den Inhalt von `config/config.php` oder deine Cron-/Status-Adressen.
