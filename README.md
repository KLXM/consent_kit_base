# consent_kit_base

Gemeinsamer Kern der Einwilligungsverwaltung („Cookie-Hinweis“) für **KLXM Studio** und das AddOn **consent_kit für REDAXO 6**.
Beide Systeme nutzen denselben Kern und sind in den Funktionen gleich; nur die Anbindung an das jeweilige System (Datenbank,
Sprachen, Links, Design, Verwaltung) ist eigene Sache der Hülle.

**Stand: in Entwicklung (2.0.0-beta).** Hervorgegangen aus der Consent-Erweiterung von KLXM Studio, die ihrerseits auf
[FriendsOfREDAXO/consent_kit](https://github.com/FriendsOfREDAXO/consent_kit) (REDAXO 5) aufbaut.

## Was der Kern mitbringt

- **Geprüfte Vorlagen** für gängige Dienste (`presets/*.json`, Format in `presets/FORMAT.md`) mit Quellen und Prüfdatum, CSP-Hosts je Dienst (`presets/_csp.json`).
- **CSP ohne Inline-Code:** Konfiguration als JSON-Datenblock, Code der Dienste als Dateien von der eigenen Domain, fremde Hosts erst nach Einwilligung in der CSP.
- **Barrierefreie Web Component** (`assets/js/consent.js` ≈ 5 KB, Oberfläche `consent-ui.mjs` erst bei Bedarf), Gestaltung über `--ck-*` aus den Design-Tokens der Website.
- **CSP der Website:** `Consent::cspSources()` (Hosts der eingewilligten Dienste) und `Consent::cspMerge($header)` für Projekte mit eigener Richtlinie.
- **2-Klick-Platzhalter** (`<consent-embed>`, nennt Drittland und Datenschutzerklärung des Anbieters), „Hinweis nur, wenn nötig“, Google Consent Mode v2, Global Privacy Control, Protokoll ohne IP-Adresse.
- **JavaScript-API** `window.cmsConsent` (has, accepted, accept, open, withdraw, reset, onChange, embed, allowEmbed), Ereignisse `consentkit:ready`/`consentkit:change`.

## Anbindung (Ports)

Die Hülle meldet beim Start ihre Umsetzungen an:

```php
use Klxm\ConsentKitBase\Ports;

Ports::register($store, $texts, $links, $context, $theme, $sanitizer, $embeds);
```

| Port | Aufgabe |
|---|---|
| `Port\Store` | Dienste, Einstellungen, Revisionen, Protokoll, Schlüssel-Wert-Speicher |
| `Port\Texts` | Sprachen der Website und der Verwaltung (Übersetzungen der festen Texte liefert der Kern) |
| `Port\Links` | Datenschutzerklärung und Impressum, aktuelle Seite |
| `Port\Context` | Domains, Adressen der Routen, Dateien, Rechte (`canManage()`, `canEditCode()` für den Code der Dienste, siehe `CodeGuard`), Schalter |
| `Port\Theme` | Design-Tokens der Website für Farben und Ecken des Hinweises |
| `Port\HtmlSanitizer` | sichere Link-Ziele (Standard: `Basic\Sanitizer`) |
| `Port\EmbedRewriter` | Video-Adressen und `<oembed>` (Standard: `Basic\Embeds`) |
| `Port\Thumbnails` | optional, `Ports::registerThumbnails()`: Ordner, Adressen und Download für Standbilder von YouTube/Vimeo hinter Platzhaltern; Endpunkt `Http::thumbnail()` |

`Testing\MemoryPorts` setzt alle Ports im Speicher um – für Tests und `php bin/selftest`.

## Werkzeuge

| Werkzeug | Kern | Hülle |
|---|---|---|
| **Open Cookie Database** | `Catalog::lookup('_ga_ABC')` (exakt, sonst Platzhalter-Eintrag der OCD, z. B. `_ga_` → `_ga_*`) → Anbieter, Kategorie, Gruppe des Kerns, Zweck, Laufzeit, Datenschutz-URL, passende Vorlage; `Catalog::search()`, `Catalog::meta()`. Mitgeliefert in `data/open-cookie-database.csv` (Apache-2.0, Stand in `data/open-cookie-database.json`). | Knopf „Open Cookie Database laden“: CSV laden (`rex_socket`, HTTP-Client) → `Catalog::store($csv, $datei)` im eigenen Datenordner, beim Start `Catalog::useFile($datei)`. Ohne Hülle: `php bin/catalog-update [--out=…]`. Nie automatisch. |
| **Cookie-Scanner** | `assets/js/consent-scan.mjs` lädt eine Seite der eigenen Website im unsichtbaren iframe und sammelt **Namen** (keine Werte) von Cookies, localStorage, sessionStorage sowie fremde Skript-/iframe-/Verbindungs-Hosts; `Http::scan()` → `Scanner::report()`: Status je Eintrag *bekannt* (beim Dienst dokumentiert, Laufzeit-Abgleich), *zuordenbar* (Vorlage oder Katalog kennt ihn), *unbekannt*; Vorschläge: neue Dienste aus Vorlagen, fehlende Einträge bei vorhandenen Diensten, Einträge inaktiver Dienste. `Scanner::labels()` liefert die Beschriftungen. | Endpunkt (z. B. `POST /consent/scan`) nur in der Verwaltung: JSON-Body dekodieren → `Http::scan($post, $_SERVER, $host)` (prüft Same-Origin und `Context::canManage()`), Antwort senden; Seite mit `<div data-consent-scan="…endpunkt…" data-labels="…">`, Eingabefeld `data-consent-scan-url`, Knopf `data-consent-scan-start`, Ausgabe `data-consent-scan-result`, Modul-Skript laden. Eigene Darstellung über das Ereignis `consentkit:scan` (`preventDefault()`). |
| **Import aus consent_manager** | `Import\ConsentManager::fromArray($rows, [clang_id => 'de', …])` → Dienste im Kern-Format (inaktiv), eigene Texte geänderter Standardgruppen, Domains, Bericht (`imported`, `skipped`, `notes`); `fromJson()` für dessen JSON-Export. Gruppen: `required` → necessary, `statistics`, `marketing`, `external` → media, sonst Vorlage bzw. ähnlicher Name, sonst functional. | Tabellen `rex_consent_manager_cookiegroup`, `_cookie`, `_domain` lesen und übergeben; Ergebnis prüfen lassen, dann `Import\Services::save($r['services'])`, optional `texts` in die Einstellungen. |
| **Import von Exporten** | `Import\Json::fromString($json)` – Exporte von consent_kit für REDAXO 5 und des Kerns (Format `presets/FORMAT.md`) als Dienste, consent_manager-Exporte werden erkannt. Als *Vorlagen* importieren: `Presets::import()`. | Datei-Upload, Bericht anzeigen, `Import\Services::save()`. |

Importierte Dienste starten immer **inaktiv**; vorhandene Schlüssel werden nie überschrieben.

## Rechtlicher Rahmen

> **Keine Rechtsberatung.** consent_kit ist ein Werkzeug. Für die Einrichtung der konkreten Website – welche Dienste, welche
> Texte, welche Gruppen – sind Agentur, Entwickler und Betreiber verantwortlich. **Lassen Sie die Einrichtung von einer
> Rechtsanwältin bzw. einem Rechtsanwalt oder Ihrer bzw. Ihrem Datenschutzbeauftragten prüfen.**

Umgesetzt nach diesen Vorgaben und Empfehlungen (Stand November 2026; Abgleich im Einzelnen:
[consent_kit/docs/rechtliches.md](https://github.com/KLXM/consent_kit/blob/main/docs/rechtliches.md)):

| Quelle | Was daraus umgesetzt ist |
|---|---|
| **§ 25 TDDDG** (früher TTDSG), Art. 5 Abs. 3 ePrivacy-Richtlinie | Kein Zugriff auf das Endgerät vor der Einwilligung: keine Cookies, kein Speicher, kein Dienst-Code vor der Entscheidung; „Notwendig“ nur für unbedingt Erforderliches, mit Warnung bei verdächtigen Diensten in dieser Gruppe |
| **Art. 4 Nr. 11, Art. 7 DSGVO** | Freiwillig, für den bestimmten Fall, informiert, unmissverständlich: keine Vorauswahl, jeder Dienst einzeln wählbar; Widerruf jederzeit und so einfach wie die Einwilligung (Link „Datenschutz-Einstellungen“, sonst schwebende Schaltfläche), Hinweis „Widerruf wirkt für die Zukunft“ |
| **Art. 7 Abs. 1, Art. 5 Abs. 2 DSGVO** (Nachweis) | Protokoll jeder Entscheidung mit Zeit, Domain, Stand und Auswahl; der Stand speichert Dienste, Texte und Darstellung; „Inhalt einmal laden“ wird protokolliert; Nachreichen, wenn das Speichern scheitert |
| **Art. 5 Abs. 1 lit. c, e DSGVO** (Datenminimierung, Speicherbegrenzung) | Keine IP-Adresse, kein User-Agent, keine aufgerufene Seite im Protokoll; standardmäßig keine ID im Cookie; Aufbewahrung einstellbar (Standard 3 Jahre), Löschung per Cronjob |
| **DSK – Orientierungshilfe für Anbieter:innen von digitalen Diensten**, Version 1.2 (11/2024) | „Alle ablehnen“ gleichwertig auf der ersten Ebene (Rn. 79 ff.); erste Ebene nennt Zwecke, Zahl der Anbieter und Drittländer (Rn. 53, 119); keine langlebige Kennung für den Nachweis (Rn. 84); Aufbewahrung auch überholter Texte (Rn. 85); erneute Abfrage bei geänderten Diensten |
| **EDSA – Leitlinien 05/2020 zur Einwilligung**, Leitlinien 03/2022 zu Dark Patterns, Report der Cookie Banner Taskforce (01/2023) | Gleich gestaltete Schaltflächen, kein vorausgewähltes Feld, kein „Weitersurfen = Zustimmung“, Schließen ohne Entscheidung = keine Einwilligung |
| **Art. 44 ff. DSGVO** (Drittländer) | Feld „Verarbeitung außerhalb der EU/des EWR“ je Dienst, Hinweis auf der ersten Ebene |
| **Global Privacy Control** (Art. 21 Abs. 5 DSGVO) | Das Browser-Signal gilt standardmäßig als Ablehnung optionaler Dienste |
| **BFSG / EN 301 549 / WCAG 2.2 AA** | Tastatur, Screenreader, Kontrastprüfung der Farben, Fokus wird nicht verdeckt (SC 2.4.11), keine Bewegung bei „Bewegung reduzieren“ |
| **Google Consent Mode v2** (EU User Consent Policy) | Signale je Dienst, Standard „denied“ vor der Entscheidung |

**Grenzen:** kein IAB TCF und keine Google-zertifizierte CMP – für AdSense, Ad Manager und AdMob ungeeignet. Die
mitgelieferten Vorlagen (Anbieter, Cookies, Drittländer) sind Hinweise zum Stand ihres Prüfdatums und müssen vor dem
Einsatz gegen die aktuellen Angaben der Anbieter geprüft werden.

## Prüfen

```bash
php bin/selftest
php bin/catalog-update   # nur bei Bedarf: aktuelle Open Cookie Database laden
```

## Lizenz

MIT – siehe [LICENSE](LICENSE) und [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md). Die mitgelieferte Open Cookie
Database (`data/`) steht unter Apache-2.0 ([data/LICENSE-open-cookie-database.txt](data/LICENSE-open-cookie-database.txt)).
