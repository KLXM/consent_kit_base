# AGENTS.md – Regeln für Beiträge (Menschen und KI)

**klxm/consent_kit_base** ist der gemeinsame Kern der Cookie-Einwilligung für **KLXM Studio**, **REDAXO 6**
(klxm/consent_kit) und – geplant – **REDAXO 5** (FriendsOfREDAXO/consent_kit, Kern mitgeliefert, siehe docs/redaxo5.md).
Alle Hüllen sind in den Funktionen gleich; was für alle gilt, gehört hierher.

## Aufbau

- `src/Port/` + `src/Ports.php` – sieben Schnittstellen zur Hülle (Store, Texts, Links, Context, Theme, HtmlSanitizer,
  EmbedRewriter). **Änderungen an Ports betreffen alle Hüllen** – vorher abstimmen (Studio-Chat), neue Methoden ankündigen.
- `src/Consent.php` (Ausgabe, Konfiguration, Texte, Platzhalter, Übersicht), `Compiler.php` (Dienste → Auslieferung, CSP,
  Fingerabdruck, Stand), `Http.php` (Endpunkte ohne Request-Objekt), `Config.php` (Code-Konfiguration, Haken), `Log.php`,
  `Design.php`, `Presets.php`, `Schema.php` (Konstanten, Einstellungen), `I18n.php` (feste Texte, lang/site, lang/admin).
- `presets/*.json` – Vorlagen mit Quellen (`sources`, `verified`), Format in `presets/FORMAT.md`.
- `assets/js/consent.js` (klein, immer) + `consent-ui.mjs` (Oberfläche, bei Bedarf), `assets/css/consent.css`.
- `src/SelfTest.php` + `bin/selftest` (mit `Testing\MemoryPorts`, ohne Host).

## Regeln

- **PHP ≥ 8.4**, keine 8.5-only-Syntax (REDAXO 5 soll den Kern nutzen können). Kein Framework, keine Abhängigkeiten.
- Kommentare und Commits englisch; Texte für Nutzer als deutscher Quelltext über `I18n` mit Übersetzungen (de, en, es, fr, it, nl).
- CSP: kein Inline-Code, keine `style`-Attribute; der Kern setzt keine CSP-Header (macht der Host).
- **Rechtliches:** Verhalten nach DSK OH Digitale Dienste, EDSA, TDDDG/DSGVO, WCAG 2.2 – Änderungen mit Quelle begründen,
  Prüfliste in klxm/consent_kit `docs/rechtliches.md`. Nie Rechtsberatung versprechen.
- **Vorlagen:** nur belegbare Angaben mit Quelle; nicht Belegbares behält sein altes `verified`-Datum.
- Datenmodell bleibt kompatibel zu bestehenden Installationen (Studio-Tabellen, Cookie-Format, Fingerabdruck) – Brüche nur mit Migration.

## Prüfen vor dem Commit

- `php bin/selftest` – 0 Fehler; neue Funktion = neue Prüfung.
- `node --check assets/js/consent.js`; `consent-ui.mjs` im Browser einer Hülle testen (Box/Leiste/Dialog, Tastatur).
- Hüllen informieren: Studio (tools/base-update.php), REDAXO 6 (`composer update`, `migrate`).
