# Changelog

## 2.0.0-beta.8 – 2026-12-19

- **Eigenes Recht für den Code der Dienste** (wie FriendsOfREDAXO/consent_kit 1.17 `consent_kit[code]`): Neue Port-Methode `Context::canEditCode()` – **alle Hüllen müssen sie umsetzen** (Admin oder eigenes Recht; Konsole: `true`). Wer Consent verwalten darf, ändert weiter Namen, Texte, Einträge, Gruppen und die Werte der Platzhalter; HTML, JavaScript, CSP-Hosts, Ereignisse, Varianten, Einbettungs-Hosts und Platzhalter-Definitionen nur mit dem neuen Recht.
- Neue Klasse `CodeGuard`: `lock()` behält beim Speichern ohne Recht den gespeicherten Code, `unsafeParams()` lässt in Platzhalter-Werten nichts zu, was aus einem String oder Attribut ausbricht, `hasCode()` erkennt Code in Diensten und Vorlagen.
- Ohne Recht überspringen `Import\Services::save()` Dienste mit Code; `Presets::import()` und `Presets::deleteOwn()` verweigern eigene Vorlagen.
- Selbsttest: 163 Prüfungen.

## 2.0.0-beta.7 – 2026-12-03

- **Platzhalter mit Vorschaubild wächst wieder mit dem Inhalt:** Statt `overflow: hidden` schneidet `clip-path` das Bild zu. Auf schmalen Bildschirmen waren Titel und dritte Schaltfläche abgeschnitten, weil die Mindesthöhe aus `aspect-ratio` nicht mehr griff (gemeldet und getestet in KLXM Studio).
- **Platzhalter zentriert:** Text, Hinweise und Schaltflächen stehen auf derselben Achse. Standard von `--ck-embed-align` ist jetzt `center`; linksbündig mit `--ck-embed-align: start`. Die Absätze behalten dafür ihren seitlichen Rand (`margin-block` statt `margin`).

## 2.0.0-beta.6 – 2026-12-03

- **Vorschaubilder für YouTube und Vimeo über den eigenen Server** (aus REDAXO 5 `Thumbnail`): Platzhalter ohne eigenes `poster` zeigen das Standbild des Videos. Der Browser fragt nie bei YouTube oder Vimeo an: Der Server holt das Bild einmal (nur JPEG/WebP/PNG bis 2 MB), legt es ab und liefert es danach als Datei aus. Bis dahin zeigt der Platzhalter auf den Endpunkt der Hülle, der nur signierte Adressen annimmt; ein Fehlschlag wird einen Tag gemerkt.
- **Neuer optionaler Port** `Port\Thumbnails` über `Ports::registerThumbnails()` – `Ports::register()` bleibt unverändert, Hüllen ohne den Port verhalten sich wie bisher. Endpunkt: `Http::thumbnail($_GET)`.
- Einstellung `video_poster` (Standard an); `['poster' => '']` schaltet das Vorschaubild für einen Platzhalter ab.
- `Ports::VERSION` stimmt wieder mit der Version überein.
- Selbsttest: 156 Prüfungen.

## 2.0.0-beta.5 – 2026-12-03

Angleich an FriendsOfREDAXO/consent_kit 1.9–1.14 (Oberfläche, keine Änderung an Ports oder Datenmodell):

- **Datenschutzerklärung, Impressum und Widerruf immer sichtbar:** in Hinweis und Einstellungen unter den Schaltflächen (Fußzeile) statt am Ende des scrollenden Bereichs; normale Schriftgröße in Akzentfarbe (`--ck-links-size`, Standard `1em`), mindestens 24 px Trefferhöhe (WCAG 2.5.8). „Einwilligung widerrufen“ steht nach einer Entscheidung in derselben Zeile; Einwilligungs-ID und Hinweis zur Wirkung bleiben im Inhalt.
- **Scroll-Hinweis und Scrollbalken:** Schatten am oberen/unteren Rand, solange es weitergeht; schmaler Scrollbalken in eigener Farbe nur bei Bedarf, auch unter macOS sichtbar (`--ck-scrollbar`, `--ck-dark-scrollbar`, folgt anfangs dem Rahmen; `--ck-scrollbar-size`).
- **Box auf breiten Fenstern in voller Höhe:** Die Halbhöhen-Grenze (WCAG 2.4.11) gilt nur noch unter 60em Breite; auf breiten Fenstern belegt die Box nur eine Ecke, verdeckter Fokus wird wie bisher weggescrollt oder der Hinweis klappt zusammen.
- **Widerruf löscht Cookies mit angehängter Kennung:** Namen ohne `*` treffen beim Löschen auch `name.…`, `name_…`, `name-…` – etwa `_pk_id.3.ab12` (Matomo) oder `_ga_XYZ`. Bisher blieben sie stehen.
- **Platzhalter mit Vorschaubild:** `Consent::embed()`/`embedMarkup()` Option `poster` (eigene Adresse oder `https://`), abgedunkelt hinter Text und Schaltflächen. Gestaltung über `--ck-embed-radius`, `--ck-embed-padding`, `--ck-embed-width`, `--ck-embed-align`, `--ck-embed-buttons`, `--ck-embed-overlay` (0–1), `--ck-embed-blur`, `--ck-embed-facts`. Ein Proxy für Standbilder von YouTube/Vimeo (REDAXO 5: `Thumbnail`) braucht einen neuen Port – noch nicht im Kern, wird abgestimmt.
- Selbsttest: 147 Prüfungen.

## 2.0.0-beta.4 – 2026-11-29

- Platzhalter (`<consent-embed>`): unter dem Text Drittland (falls eingetragen) und Link zur Datenschutzerklärung des Anbieters – Information an der Stelle der Einwilligung (DSK OH Rn. 53, 121). Keine neuen Texte nötig.
- Neue Einstellung `reject_days`: eigene Gültigkeit einer reinen Ablehnung (0 = wie `days`), vorbereitet für die Sperrfrist nach Ablehnung im Digital Omnibus (noch kein geltendes Recht). `Consent::rejectDays()`, Konfiguration `rejectDays`.
- `Consent::cspMerge($header)`: fügt die Hosts der eingewilligten Dienste in eine vorhandene Content Security Policy der Website ein.
- Import (JSON): Angaben, die der Export nicht enthält – Drittland, Einbettungs-Hosts, Cookies/Speicher, CSP, Quellen –, kommen aus der gleichnamigen Vorlage (Exporte von REDAXO 5 vor 1.7 kennen kein Drittland). Meldung „#3: …“ ohne Leerzeichen.
- Mitwirken: PR-Vorlage mit Pflichtabschnitten (CI), Prüfung der Vorlagen (`bin/presets-lint`), CODEOWNERS.
- Selbsttest: 145 Prüfungen.

## 2.0.0-beta.3 – 2026-11-29

- `Consent::previewConfig()` für Vorschauen in der Verwaltung (kein Cookie, kein Protokoll, kein Consent Mode, Beispieldienst).

## 2.0.0-beta.2 – 2026-11-29

- Nachreichen: nur bei Netz- und Serverfehlern, nachgereichte Einträge setzen keinen Cookie (aus dem Angleich von REDAXO 5).
- Import: eine Liste von Diensten ohne Hülle `{"services": …}` wird ebenfalls angenommen.

## 2.0.0-beta.1 – 2026-11-29

- Kern aus der Consent-Erweiterung von KLXM Studio herausgelöst: Vorlagen, CSP-Liste, Web Component (JS/CSS), Compiler, Gestaltung, Protokoll, Ereignisse, Selbsttest.
- Anbindung über sieben Ports (`Store`, `Texts`, `Links`, `Context`, `Theme`, `HtmlSanitizer`, `EmbedRewriter`), Konstanten in `Schema`, feste Texte über `I18n` (Website: de, en, es, fr, it, nl; Verwaltung: de, en).
- Werkzeuge: `Catalog` (Open Cookie Database als Datei `data/open-cookie-database.csv`, Apache-2.0; Suche mit Platzhalter-Einträgen, Laufzeit, Gruppe, passende Vorlage; `bin/catalog-update` lädt nur auf Aufruf neu), `Scanner` (`lookup()`, `hosts()`, `report()`) mit Browser-Skript `assets/js/consent-scan.mjs` und Endpunkt `Http::scan()` (Same-Origin, nur mit `Context::canManage()`), `Import\ConsentManager` (Tabellen oder JSON-Export von consent_manager → Dienste, Bericht), `Import\Json` (Exporte von consent_kit für REDAXO 5), `Import\Services::save()`; `Presets::serviceFrom()` für Vorlagen-Daten ohne Registrierung.
- Selbsttest: Katalog, Scanner, Scan-Endpunkt, Importe; `Testing\MemoryPorts::$manage` für Verwaltungs-Endpunkte.
- Standardumsetzungen `Basic\Sanitizer`, `Basic\Embeds` (YouTube/Vimeo, `<oembed>`), `Testing\MemoryPorts` und `bin/selftest`.
