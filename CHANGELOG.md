# Changelog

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
