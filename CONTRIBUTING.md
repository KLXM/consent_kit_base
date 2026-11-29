# Dienste (Vorlagen) einreichen

Die Vorlagen in `presets/*.json` sind die **eine gemeinsame Quelle** für alle Fassungen der Cookie-Einwilligung:
KLXM Studio, consent_kit für REDAXO 6 und consent_kit für REDAXO 5 (FriendsOfREDAXO, übernimmt sie per
`tools/presets-update.php`). Neue oder geänderte Dienste bitte **hier** einreichen – nicht in einer der Fassungen.

## So geht's

1. Fork von [KLXM/consent_kit_base](https://github.com/KLXM/consent_kit_base), Vorlage in der passenden Datei
   (`functional`, `statistics`, `marketing`, `media`, `gtm`) anlegen oder ändern. Format: [presets/FORMAT.md](presets/FORMAT.md).
2. **Quellen sind Pflicht:** `sources` mit den offiziellen Seiten des Anbieters (Cookie-Richtlinie, Datenschutzerklärung,
   Entwicklerdoku); `verified` = Datum Ihrer Prüfung. Nur Belegbares eintragen – was sich nicht belegen lässt, weglassen
   oder in `note` als unbelegt kennzeichnen. Die Open Cookie Database (`data/`) nur ersatzweise und mit Hinweis.
3. `items`: alle Cookies, Local-/Session-Storage- und IndexedDB-Einträge mit Laufzeit und Zweck (mindestens `de` und `en`).
   `third_country`: Drittländer laut Datenschutzerklärung. `provider`: Firma und Anschrift für Nutzer in der EU.
4. Code-Felder ohne feste IDs: Platzhalter `{{param}}` mit `params` (Bezeichnung, Muster, Beispiel).
5. Prüfen: `php bin/selftest` (0 Fehler) und JSON gültig.
6. Pull Request mit kurzer Beschreibung (Anlass, Quellen, was geprüft wurde).

## Was nicht hineingehört

- Kundendaten, echte IDs oder Schlüssel in Beispielen (`G-XXXXXXXXXX`, `example.org`).
- Rechtliche Bewertungen („DSGVO-konform“) – die Vorlagen beschreiben, was ein Dienst tut; die Bewertung bleibt beim
  Betreiber der Website und seiner Rechtsberatung.
