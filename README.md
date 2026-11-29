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
- **2-Klick-Platzhalter** (`<consent-embed>`), „Hinweis nur, wenn nötig“, Google Consent Mode v2, Global Privacy Control, Protokoll ohne IP-Adresse.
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
| `Port\Context` | Domains, Adressen der Routen, Dateien, Rechte, Schalter |
| `Port\Theme` | Design-Tokens der Website für Farben und Ecken des Hinweises |
| `Port\HtmlSanitizer` | sichere Link-Ziele (Standard: `Basic\Sanitizer`) |
| `Port\EmbedRewriter` | Video-Adressen und `<oembed>` (Standard: `Basic\Embeds`) |

`Testing\MemoryPorts` setzt alle Ports im Speicher um – für Tests und `php bin/selftest`.

## Prüfen

```bash
php bin/selftest
```

## Lizenz

MIT – siehe [LICENSE](LICENSE) und [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).
